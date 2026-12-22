<?php

declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model\Export;

use CreationLabs\WiseXMLExport\Api\ExportTypeInterface;
use CreationLabs\WiseXMLExport\Logger\Logger;
use Magento\Framework\DataObject;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem;
use RuntimeException;

/**
 * Class Json
 *
 * @package CreationLabs\WiseXMLExport\Model\Export\Processor
 */
class Json extends DataObject implements ExportTypeInterface
{
    private Logger $logger;

    private array $productData;

    private Filesystem $fileSystem;

    private string $fileName = 'export.json';

    private DirectoryList $directoryList;

    /**
     * Json constructor.
     *
     * @param Logger $logger
     * @param Filesystem $filesystem
     * @param DirectoryList $directoryList
     */
    public function __construct(
        Logger $logger,
        Filesystem $filesystem,
        DirectoryList $directoryList
    ) {
        parent::__construct();

        $this->logger = $logger;
        $this->fileSystem = $filesystem;
        $this->directoryList = $directoryList;
    }

    /**
     * Execute export type processor
     *
     * @param string|null $hash
     *
     * @return void;
     * @throws FileSystemException
     * @author CreationLabs
     */
    public function export(?string $hash = null): void
    {
        $exportFullPath = $this->getFullFilePath($hash);

        $this->logger->info('Exporting Json format');
        $this->logger->info($exportFullPath);

        $fp = fopen($exportFullPath, 'wb');
        fwrite($fp, json_encode(['items' => $this->productData], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        fclose($fp);
    }

    /**
     * @throws FileSystemException
     */
    public function removeFile(?string $hash = null): void
    {
        $exportFullPath = $this->getFullFilePath($hash);
        if (file_exists($exportFullPath)) {
            unlink($exportFullPath);
            $this->logger->info('Old export file removed: ' . $exportFullPath);
        }
    }

    /**
     * @param array $productData
     *
     * @return void
     * @author CreationLabs
     */
    public function setProductData(array $productData): void
    {
        $this->productData = $productData;
    }

    /**
     * Returns full path of export file
     *
     * @param string $hash
     *
     * @return string
     * @throws FileSystemException
     * @author CreationLabs
     */
    public function getFullFilePath(string $hash): string
    {
        if ($hash) {
            $this->fileName = 'export_' . $hash . '.json';
        }

        $this->createVarDir('wisexml');

        return $this->fileSystem
            ->getDirectoryRead(DirectoryList::VAR_DIR)
            ->getAbsolutePath() . 'wisexml' . DIRECTORY_SEPARATOR . $this->fileName;
    }

    /**
     * @param string $dirName
     *
     * @deprecated This method should be somewhere else
     * @throws FileSystemException
     * @author CreationLabs
     */
    private function createVarDir(string $dirName): void
    {
        if (
            !file_exists($this->directoryList->getPath('var') . DIRECTORY_SEPARATOR . $dirName)
            && !mkdir(
                $concurrentDirectory = $this->directoryList->getPath('var') . DIRECTORY_SEPARATOR . $dirName,
                0777,
                true
            )
            && !is_dir($concurrentDirectory)
        ) {
            throw new RuntimeException(sprintf('Directory "%s" was not created', $concurrentDirectory));
        }
    }

    /**
     * Appends a batch of product data to the JSON export file without overwriting previous batches.
     *
     * @param array $batchData
     * @param string|null $hash
     * @return void
     * @throws FileSystemException
     * @author CreationLabs
     */
    public function appendBatch(array $batchData, ?string $hash = null): void
    {
        $exportFullPath = $this->getFullFilePath($hash);

        // Ensure the file exists — create header if not
        if (!file_exists($exportFullPath)) {
            $this->createVarDir('wisexml');
            file_put_contents($exportFullPath, '{"items":[');
        }

        // Read the last character to see if we need a comma
        $file = fopen($exportFullPath, 'rb');
        fseek($file, -1, SEEK_END);
        $lastChar = fgetc($file);
        fclose($file);

        $needsComma = $lastChar !== '[';

        // Open for append
        $fp = fopen($exportFullPath, 'ab');
        if ($needsComma) {
            fwrite($fp, ',');
        }

        // Write each item
        $count = count($batchData);
        foreach ($batchData as $i => $item) {
            fwrite($fp, json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            if ($i < $count - 1) {
                fwrite($fp, ',');
            }
        }

        fflush($fp);
        fclose($fp);
    }

    /**
     * Closes the JSON array at the end of the export.
     *
     * @param string|null $hash
     * @return void
     * @throws FileSystemException
     */
    public function finalizeExport(?string $hash = null): void
    {
        $exportFullPath = $this->getFullFilePath($hash);

        if (file_exists($exportFullPath)) {
            // Close JSON array and object properly
            file_put_contents($exportFullPath, ']}' . PHP_EOL, FILE_APPEND);
            $this->logger->info('✅ JSON export closed cleanly: ' . $exportFullPath);
        }
    }


}
