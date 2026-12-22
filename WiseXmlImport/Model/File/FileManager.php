<?php

namespace CreationLabs\WiseXmlImport\Model\File;

use CreationLabs\WiseXmlImport\Model\Import\PerformanceTracker;
use CreationLabs\WiseXmlImport\Model\Product\ProductManager;
use Magento\Framework\Filesystem\DirectoryList;
use Psr\Log\LoggerInterface;
use RuntimeException;

class FileManager {
    public function __construct(
        private readonly PerformanceTracker $performanceTracker,
        private readonly ProductManager $productManager,
        private readonly DirectoryList $directoryList,
        private readonly LoggerInterface $importLogger,
    )
    {}

    public function splitCsvFileBySkuExistence(string $filePath, int $linesPerBatch = 2000): array
    {
        $this->performanceTracker->trackProcess('start', 'splitCsvFileBySkuExistence');

        if (!file_exists($filePath)) {
            throw new RuntimeException('CSV file does not exist.');
        }

        $file = fopen($filePath, 'r');
        if (!$file) {
            throw new RuntimeException('Unable to open CSV file.');
        }

        $header = fgetcsv($file, null, ',', '"', '\\');
        $skuIndex = array_search('sku', array_map('strtolower', $header));
        $stockIndex = array_search('qty', array_map('strtolower', $header), true);
        if ($skuIndex === false) {
            throw new RuntimeException('SKU column not found.');
        }
        $supplierIndex = array_search('supplier', array_map('strtolower', $header), true);
        if ($supplierIndex === false) {
            throw new RuntimeException('Supplier column not found.');
        }

        $batchCounters = ['create' => 0, 'update' => 0];
        $lineCounters  = ['create' => 0, 'update' => 0];
        $batchFiles    = ['create' => null, 'update' => null];
        $outputFiles   = ['create' => [], 'update' => []];

        $allSkusAndSuppliersThatIsUnique = [];
        $allSkusAndSuppliersInDatabase = $this->productManager->getAllSkusAndSuppliersInDatabase();

        while (!feof($file)) {
            $line = fgetcsv($file, null, ',', '"', '\\');
            if (!$line || count($line) !== count($header)) {
                continue;
            }

            $sku = trim($line[$skuIndex]);
            $stock = trim($line[$stockIndex]);
            $supplier = trim($line[$supplierIndex]);
            $type = $this->productManager->productExists($sku) ? 'update' : 'create';

            if($type === 'create' && $stock === '0') {
                // Skip lines with empty stock for creation
                continue;
            }

            $duplicate = $this->checkIfThisProductIsDuplicate($sku, $supplier, $type, $allSkusAndSuppliersInDatabase, $allSkusAndSuppliersThatIsUnique);
            if ($duplicate){
                continue;
            }

            if ($lineCounters[$type] % $linesPerBatch === 0) {
                if ($batchFiles[$type]) {
                    fclose($batchFiles[$type]);
                }

                $batchCounters[$type]++;
                $originalFileName = pathinfo(basename($filePath), PATHINFO_FILENAME);

                $varPath   = rtrim($this->directoryList->getPath('var'), DIRECTORY_SEPARATOR);
                $dirPath   = $varPath . "/wisexml/{$type}";
                $batchPath = $dirPath . "/{$originalFileName}_part_{$batchCounters[$type]}.csv";

                if (!is_dir($dirPath)) {
                    @mkdir($dirPath, 0775, true);
                }

                $batchFiles[$type] = fopen($batchPath, 'w');
                if (!$batchFiles[$type]) {
                    throw new RuntimeException("Unable to create batch file: $batchPath");
                }

                fputcsv($batchFiles[$type], $header, ',', '"', '\\');
                $outputFiles[$type][] = $batchPath;
            }

            fputcsv($batchFiles[$type], $line, ',', '"', '\\');
            $lineCounters[$type]++;

            $allSkusAndSuppliersThatIsUnique[$sku][] = $supplier;
        }

        // Close all files
        foreach ($batchFiles as $fileHandle) {
            if ($fileHandle) {
                fclose($fileHandle);
            }
        }

        fclose($file);
        gc_collect_cycles();

        $this->performanceTracker->trackProcess('end', 'splitCsvFileBySkuExistence');

        return $outputFiles;
    }

    public function deleteOldFiles(): void
    {
        $this->performanceTracker->trackProcess('start', 'deleteOldFiles');

        $basePath = $this->directoryList->getPath('var') . DIRECTORY_SEPARATOR . 'wisexml';
        $dirs = [
            $basePath,
            $basePath . DIRECTORY_SEPARATOR . 'create',
            $basePath . DIRECTORY_SEPARATOR . 'update',
        ];

        $now = (int) date('YmdHi');

        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }

            foreach (scandir($dir) as $file) {
                if (in_array($file, ['.', '..'], true)) {
                    continue;
                }

                $fullPath = $dir . DIRECTORY_SEPARATOR . $file;

                if (!is_file($fullPath)) {
                    continue;
                }

                $fileName = pathinfo($file, PATHINFO_FILENAME);

                if (str_contains($fileName, 'import_') && str_contains($fileName, '_part_')) {
                    unlink($fullPath);
                    continue;
                }

                if (str_contains($fileName, 'import_') && preg_match('/_(\d{12})$/', $fileName, $matches)) {
                    $timestamp = (int) $matches[1];
                    if ($now - $timestamp > 2880) { // older than 2 days (in minutes)
                        unlink($fullPath);
                    }
                }
            }
        }

        $this->performanceTracker->trackProcess('end', 'deleteOldFiles');
    }

    /**
     * @param        $allSkusAndSuppliersInDatabase
     * @param string $incomingSku
     * @param string $incomingSupplier
     * @param string $type
     * @param array  $allSkusAndSuppliersThatIsUnique
     *
     * @return bool
     */
    public function checkIfThisProductIsDuplicate(
        string $incomingSku,
        string $incomingSupplier,
        string $type,
        array $allSkusAndSuppliersInDatabase,
        array $allSkusAndSuppliersThatIsUnique
    ): bool {
        $duplicate = false;
        $supplierOfSkuInDb = $allSkusAndSuppliersInDatabase[$incomingSku] ?? null;
        $skuAndSupplierTandemExist = $supplierOfSkuInDb === $incomingSupplier;

        if ($skuAndSupplierTandemExist === false) {
            if ($type === 'create' && !empty($allSkusAndSuppliersThatIsUnique[$incomingSku])) {
                // sku in db does not exist but in file it is duplicated with different supplier, that already been processed
                $existingSupplier = is_array($allSkusAndSuppliersThatIsUnique[$incomingSku]) ? $allSkusAndSuppliersThatIsUnique[$incomingSku][0] : $allSkusAndSuppliersThatIsUnique[$incomingSku];
                $this->importLogger->info(
                    "Skipping creation of SKU '$incomingSku' with supplier '$incomingSupplier', because SKU already exists in file with supplier $existingSupplier"
                );
                $duplicate = true;
            }

            if ($type === 'update') {
                // this SKU-SUPPLIER tandem does not exist in db
                // sku exists but supplier is different, so this is new product, that would override first one if not skipped
                $this->importLogger->info(
                    "Skipping update of SKU '$incomingSku' with supplier '$incomingSupplier', because SKU already exists in shop with supplier $supplierOfSkuInDb"
                );
                $duplicate = true;
            }
        }

        return $duplicate;
    }
}