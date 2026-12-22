<?php

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use CreationLabs\WiseXmlImport\Api\ImportInterface;
use CreationLabs\WiseXmlImport\Api\ProductDisableInterface;
use CreationLabs\WiseXmlImport\Api\ProfileRepositoryInterface;
use CreationLabs\WiseXmlImport\Api\TaskManagerInterface;
use CreationLabs\WiseXmlImport\Api\TaskRepositoryInterface;
use CreationLabs\WiseXmlImport\Exception\ImageDownloadException;
use CreationLabs\WiseXmlImport\Model\Image\ImageManager;
use CreationLabs\WiseXmlImport\Model\Import\FailedProductsRegistry;
use CreationLabs\WiseXmlImport\Model\Import\ImportHelper;
use CreationLabs\WiseXmlImport\Model\Import\PerformanceTracker;
use CreationLabs\WiseXmlImport\Model\Import\SkipErrorsMode;
use CreationLabs\WiseXmlImport\Model\Product\ProductEnabler;
use CreationLabs\WiseXmlImport\Model\Product\ProductPreparer;
use CreationLabs\WiseXmlImport\Model\Product\ProductPreparerFactory;
use Exception;
use Generator;
use Magento\CatalogImportExport\Model\Import\Product\Proxy as ProductImportProxy;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filesystem\DirectoryList;
use Magento\ImportExport\Model\Import as ProductImport;
use Magento\ImportExport\Model\Import\ErrorProcessing\ProcessingError;
use Magento\ImportExport\Model\ResourceModel\Import\Data as ImportData;
use Magento\InventoryImportExport\Model\Import\Sources;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

class ImportRunner {
    public const IMPORT_GROUP_CREATE = 'create';
    public const IMPORT_GROUP_UPDATE = 'update';
    public const IMPORT_CHANNEL_CATALOG = 'catalog_product';
    public const IMPORT_CHANNEL_STOCKS = 'stock_sources';
    private mixed $iterationNumber;
    private mixed $sourceFile;
    private string $currentImportGroup;
    private OutputInterface $output;
    private ProductPreparer $productPreparer;
    private int $importedItemCount = 0;
    private int $processedItemCount = 0;
    private int $disabledItemCount = 0;
    private int $skippedProductSkusCount = 0;
    private array $skusForStockEnablingInAllViews = [];

    /** Row number in the current product bunches => SKU (to name the rows Magento rejected) */
    private array $currentFileRowSkus = [];

    /** SKU => reason, for products of this file that were not imported */
    private array $failedProducts = [];

    public function __construct(
        private TaskInterface $task,
        private ProfileInterface $profile,
        private readonly ProfileRepositoryInterface $profileRepository,
        private readonly TaskRepositoryInterface $taskRepository,
        private readonly ImportHelper $importHelper,
        private readonly LoggerInterface $importLogger,
        private readonly PerformanceTracker $performanceTracker,
        private readonly ImageManager $imageManager,
        private readonly Api $api,
        private readonly ProductDisableInterface $disabler,
        private readonly ProductPreparerFactory $productPreparerFactory,
        private readonly TaskManagerInterface $taskManager,
        private readonly ProductImportProxy $productImportProxy,
        private readonly ResourceConnection $resourceConnection,
        private readonly ProcessHelper $processHelper,
        private readonly Sources $sourceImport,
        private readonly ImportData $importData,
        private readonly ProductEnabler $productEnabler,
        private readonly DirectoryList $directoryList,
        private readonly SkipErrorsMode $skipErrorsMode,
        private readonly FailedProductsRegistry $failedProductsRegistry,
    ) {
        $this->productPreparer = $this->productPreparerFactory->create([
            'profile' => $profile
        ]);
        $this->imageManager->setProfile($this->profile);
    }

    /**
     * @throws \JsonException
     * @throws Exception
     */
    public function runSingleFile(mixed $file, int $iterationNo, int $totalIterationsCount, OutputInterface $output): void
    {
        $this->importLogger->info("Starting import PROCESS for file: {$file}, iteration {$iterationNo}/{$totalIterationsCount}");
        $this->output = $output;
        $this->iterationNumber = $iterationNo;

        $this->performanceTracker->trackProcess('start', "Iteration no.{$iterationNo} performance");
        $this->setParametersForImport();
        $this->sourceFile = $file;
        $this->importHelper->outputAll('Processing file ' . $this->sourceFile);

        $this->currentImportGroup = $this->importHelper->getCurrentImportGroup($this->sourceFile);

        $this->extractAttributesAndCategoriesFailuresFromFile();

        try {
            $this->initiateProductImport();
        } catch (Throwable $e) {
            $this->logErrorAboutImportStep($e, '1');
            $this->saveFailedProducts();
            return;
        }
        $this->saveFailedProducts();

        try {
            $this->initiateStocksImport();
        } catch (Throwable $e) {
            $this->logErrorAboutImportStep($e, '2');
            return;
        }

        $this->disabledItemCount += $this->disabler->disableImmediately($this->productPreparer->getSkusForImmediateDisabling());
        $this->cleanMediaImportDirectory();
        $this->deleteSplitFile($this->sourceFile);
        $this->logAndUpdateTask('Import iteration ' . ($iterationNo + 1) . ' out of ' . $totalIterationsCount . ' finished');

        $this->performanceTracker->trackProcess('end', "Iteration no.{$iterationNo} performance");
    }

    /**
     * @throws Exception
     * @author CreationLabs
     */
    private function initiateProductImport(): void
    {
        $this->performanceTracker->trackProcess('start', "IT-{$this->iterationNumber} initiateProductImport [{$this->currentImportGroup}-group]}]");
        $this->importHelper->outputAll('Preparing products for import');

        try {
            $this->fillImportExportDataTableForImport(self::IMPORT_CHANNEL_CATALOG);
            $this->doActualImport(self::IMPORT_CHANNEL_CATALOG);
            $this->imageManager->sendStoredImagesToQueue();

            $this->importedItemCount = $this->productImportProxy->getCreatedItemsCount() + $this->productImportProxy->getUpdatedItemsCount();
            $this->skippedProductSkusCount += $this->productPreparer->getSkippedProductSkusCount();

            $this->importHelper->outputAll(print_r([
                'Created products count' => $this->productImportProxy->getCreatedItemsCount(),
                'Updated products count' => $this->productImportProxy->getUpdatedItemsCount(),
                'Skipped products count' => $this->skippedProductSkusCount,
                'Disabled products count' => $this->disabledItemCount,
            ], true));

            $this->getImportErrorMessages(self::IMPORT_CHANNEL_CATALOG);

        } catch (Throwable $e) {
            $this->importLogger->error($e->getMessage());
            $this->importLogger->debug($e->getTraceAsString());
            throw new RuntimeException($e->getMessage(), $e->getCode(), $e);
        }

        $this->importHelper->outputAll('Finished importing products');
        $this->performanceTracker->trackProcess('end', "IT-{$this->iterationNumber} initiateProductImport [{$this->currentImportGroup}-group]}]");
    }

    private function initiateStocksImport(): void
    {
        $this->performanceTracker->trackProcess('start', "IT-{$this->iterationNumber} initiateStocksImport [{$this->currentImportGroup}-group]}]");
        $this->importHelper->outputAll('Preparing stocks for import');

        try {
            $this->skusForStockEnablingInAllViews = [];
            $this->fillImportExportDataTableForImport(self::IMPORT_CHANNEL_STOCKS);
            $this->doActualImport(self::IMPORT_CHANNEL_STOCKS);
            $this->productEnabler->enableEverywhere($this->skusForStockEnablingInAllViews);
            $this->getImportErrorMessages(self::IMPORT_CHANNEL_STOCKS);
        } catch (Throwable $e) {
            $this->importLogger->error($e->getMessage());
            $this->importLogger->debug($e->getTraceAsString());
            throw new RuntimeException($e->getMessage(), $e->getCode(), $e);
        }

        $this->importHelper->outputAll('Finished importing stocks');
        $this->performanceTracker->trackProcess('end', "IT-{$this->iterationNumber} initiateStocksImport [{$this->currentImportGroup}-group]}]");
    }

    /**
     * @throws NoSuchEntityException
     */
    private function fillImportExportDataTableForImport(string $importChannel): void
    {
        $this->importHelper->outputAll("Filling importexport_importdata table for {$this->currentImportGroup}-group [start]");
        $this->hardCleanBunches();

        $this->importHelper->outputAll('Creating new bunches for products');

        foreach ($this->createBunch($importChannel) as $bunch) {
            if (!empty($bunch)) {
                $this->saveBunch($bunch, $importChannel);
            }
        }

        $this->importHelper->outputAll("Filling importexport_importdata table for {$this->currentImportGroup}-group [end]");
    }

    /**
     * @param mixed $splitFile
     *
     * @return void
     */
    public function deleteSplitFile(string $splitFile): void
    {
        $this->importHelper->outputAll("Split file $splitFile processed and will be deleted");
        unlink($splitFile);
    }

    /**
     * Cleans up the `pub/media/import` directory based on image import configuration.
     *
     * Behavior:
     * - If `isDownloadImagesWhileImporting` is enabled:
     *   Deletes **all** files in `pub/media/import`, assuming all needed images are already attached to products.
     *
     * - If disabled (images will be downloaded asynchronously via consumer):
     *   Only clears images related to SKUs in the current import, to avoid deleting images not yet attached to products.
     *
     * This ensures safe cleanup without breaking image references for delayed/async image processing.
     *
     * @return void
     */
    private function cleanMediaImportDirectory(): void
    {
        $this->performanceTracker->trackProcess('start', "IT-{$this->iterationNumber} cleanMediaImportDirectory");

        $this->importHelper->outputAll('Cleaning pub/media/import directory - [start]');

        $skus = [];
        foreach ($this->api->getRow($this->sourceFile) as $productData) {
            $skus[] = $productData['sku'];
        }
        $this->imageManager->clearTemporaryImageFolder($skus);

        $this->importHelper->outputAll('Cleaning pub/media/import directory - [end]');

        $this->performanceTracker->trackProcess('end', "IT-{$this->iterationNumber} cleanMediaImportDirectory");
    }

    public function logAndUpdateTask(string $message, bool $taskFinished = false): void
    {
        $this->importHelper->outputAll($message);
        $this->updateTask($message, $taskFinished);
    }

    /**
     * @param string|null $statusMessage
     * @param string $messageMode
     * @param bool $finish
     *
     * @author CreationLabs
     */
    private function updateTask(
        ?string $statusMessage = null,
        bool $finish = false,
        string $messageMode = TaskManagerInterface::UPDATE_TASK_MESSAGE_MODE_SET
    ): void {
        try {

            $processed = $this->task->getProcessedAmount() + ($this->processedItemCount ?? 0);
            $imported = $this->task->getImportedAmount() + ($this->importedItemCount ?? 0);
            $disabled = $this->task->getDisabledAmount() + ($this->disabledItemCount ?? 0);

            $this->taskManager->update(
                $this->task,
                $statusMessage,
                $messageMode,
                $finish,
                $processed,
                $imported,
                $disabled
            );
        } catch (LocalizedException $e) {
            $this->output?->writeln('<error>' . $e->getMessage() . '</error>');
            $this->importLogger->error($e->getMessage());
        }
    }


    /**
     * @param Throwable|Exception $e
     * @param                     $stepNumber
     *
     * @return void
     */
    public function logErrorAboutImportStep(Throwable|Exception $e, $stepNumber): void
    {
        $basicMessage = "$stepNumber - error. Please check logs.";
        $errorMessage = $e->getMessage() . ' in file ' . $e->getTraceAsString();
        $this->importHelper->outputAll($basicMessage, 'error', $errorMessage);
        $this->updateTask($basicMessage, false, TaskManagerInterface::UPDATE_TASK_MESSAGE_MODE_APPEND);
    }

    public function getImportErrorMessages(string $importChannel = self::IMPORT_CHANNEL_CATALOG): void
    {
        try {
            $errorAggregator = $this->productImportProxy->getErrorAggregator();
            $errorCount = $errorAggregator->getErrorsCount();

            if ($errorCount > 0) {
                $this->importHelper->outputAll(print_r(["Failed to import count [{$this->currentImportGroup}-group]" => $errorCount], true));

                $errors = $errorAggregator->getAllErrors();
                foreach ($errors as $key => $error) {
                    $sku = $importChannel === self::IMPORT_CHANNEL_CATALOG && $error->getRowNumber() !== null
                        ? ($this->currentFileRowSkus[$error->getRowNumber()] ?? null)
                        : null;

                    $this->importHelper->outputAll(print_r([
                        'sku' => $sku,
                        'message' => $error->getErrorMessage(),
                        'rowNumber' => $error->getRowNumber(),
                        'columnName' => $error->getColumnName(),
                        'errorCode' => $error->getErrorCode(),
                        'errorLevel' => $error->getErrorLevel(),
                    ], true), 'comment');

                    // Only critical errors reject the row; a not-critical one (e.g. an image) still imports the product
                    if ($sku !== null && $sku !== '' && $error->getErrorLevel() === ProcessingError::ERROR_LEVEL_CRITICAL) {
                        $this->registerFailedProduct(
                            (string) $sku,
                            (string) $error->getErrorMessage() . ($error->getColumnName() ? ' (' . $error->getColumnName() . ')' : '')
                        );
                    }
                }
            }
//-------------------------------------------------------------------------------
            // ✅ FULL RESET TO ENSURE NEXT BATCH PROCESSES SUCCESSFULLY
            $errorAggregator->clear(); // Clears errors
//-------------------------------------------------------------------------------

        } catch (Throwable $e) {
            $this->importHelper->outputAll('Error retrieving import errors.', 'error', $e->getMessage());
        }
    }

    /**
     * Remembers a product that was not imported, so it is left out of the stock import and listed in the task message.
     */
    private function registerFailedProduct(string $sku, string $reason): void
    {
        if ($sku === '' || isset($this->failedProducts[$sku])) {
            return;
        }

        $this->failedProducts[$sku] = $reason;
        $this->importLogger->warning(sprintf('Product %s was not imported: %s', $sku, $reason));
    }

    /**
     * Saves this file's failed products (incl. the ones ProductPreparer skipped) for the task message.
     */
    private function saveFailedProducts(): void
    {
        foreach ($this->productPreparer->getSkippedProductReasons() as $sku => $reason) {
            $this->registerFailedProduct((string) $sku, $reason);
        }

        try {
            $this->failedProductsRegistry->add((int) $this->task->getId(), $this->failedProducts);
        } catch (Throwable $e) {
            $this->importHelper->outputAll('Could not save the list of failed products.', 'error', $e->getMessage());
        }
    }

    private function hardCleanBunches(): void
    {
        $connection = $this->resourceConnection->getConnection();
        $query = "SELECT COUNT(*) FROM importexport_importdata;";

        $this->importData->cleanBunches();

        $afterCount = (int) $connection->fetchOne($query);
        if ($afterCount > 0) {
            $connection->delete('importexport_importdata', ['is_processed = ?' => 0]);
            $this->importHelper->outputAll("Forcefully removed $afterCount leftover entries.", 'warning');
        } else {
            $this->importHelper->outputAll("All import bunches successfully cleaned.", 'info');
        }
        $connection->closeConnection();
    }

    private function createBunch(string $importChannel): Generator
    {
        try {
            $productsCount = $this->getProductsCountInFile();
            $progressBar = $this->processHelper->createProgressBar($productsCount);
            $this->importHelper->outputAll($productsCount.' products found in CSV');
            $bunch = [];
            $iteration = 0;
            if ($importChannel === self::IMPORT_CHANNEL_CATALOG) {
                $this->currentFileRowSkus = [];
            }

            foreach ($this->api->getRow($this->sourceFile) as $incomingProductData) {
                $progressBar?->advance();
                $preparedProductData = [];

                if ($importChannel === self::IMPORT_CHANNEL_CATALOG) {
                    try {
                        $this->processedItemCount++;
                        $preparedProductData = $this->productPreparer->prepareProductData($incomingProductData, $this->currentImportGroup);
                    } catch (Throwable $e) {
                        $this->importHelper->outputAll($e->getMessage(), 'error');
                        $this->importHelper->outputAll('Failed incoming product at :'.self::IMPORT_CHANNEL_CATALOG);
                        $this->importHelper->outputAll(print_r($incomingProductData, true));
                    }
                }

                if ($importChannel === self::IMPORT_CHANNEL_STOCKS) {
                    // Magento rejected this product row, so it does not exist: no stock row for it
                    if (isset($this->failedProducts[$incomingProductData[ImportInterface::SKU_FIELD] ?? ''])) {
                        continue;
                    }

                    try {
                        $preparedProductData = $this->productPreparer->prepareStockData($incomingProductData);
                        if ($preparedProductData !== null) {
                            $this->skusForStockEnablingInAllViews[] = $preparedProductData[ImportInterface::SKU_FIELD];
                        }
                    } catch (Throwable $e) {
                        $this->importHelper->outputAll($e->getMessage(), 'error');
                        $this->importHelper->outputAll('Failed incoming product at :'.self::IMPORT_CHANNEL_STOCKS);
                        $this->importHelper->outputAll(print_r($incomingProductData, true));
                    }
                }

                if (empty($preparedProductData)) {
                    continue;
                }

                // New products without a main image are skipped only when the profile says so
                // ("Skip products without images"); ProductPreparer already applies that setting.
                if (
                    $importChannel === self::IMPORT_CHANNEL_CATALOG
                    && $this->currentImportGroup === self::IMPORT_GROUP_CREATE
                    && !isset($preparedProductData['image'])
                    && $this->profile->getIsSkipWithoutImages()
                ) {
                    $this->registerFailedProduct(
                        (string) ($preparedProductData[ImportInterface::SKU_FIELD] ?? ''),
                        'no main image ("Skip products without images" is on)'
                    );
                    continue;
                }

                if ($importChannel === self::IMPORT_CHANNEL_CATALOG) {
                    $this->currentFileRowSkus[$iteration] = $preparedProductData[ImportInterface::SKU_FIELD]
                        ?? $incomingProductData[ImportInterface::SKU_FIELD] ?? '';
                }
                $bunch[$iteration] = $preparedProductData;
                $iteration++;

                if ($iteration % ImportInterface::BATCH_SIZE === 0) {
                    yield $bunch;
                    $bunch = [];
                }
            }
            $progressBar?->finish();
            if (count($bunch) > 0) {
                yield $bunch;
            }
        } catch (Throwable $e) {
            $this->importHelper->outputAll('CreateBunch method failed: ' . $e->getMessage(), 'error');
        }
    }

    public function getProductsCountInFile(): int
    {
        $fileLines = file($this->sourceFile);
        return count($fileLines) - 1;
    }

    private function saveBunch(array $bunch, string $importChannel): void
    {
        try {
            $this->saveProductsBunch($bunch, $importChannel);
        } catch (Throwable $e) {
            $basicMessage = 'Error while saving bunch to importexport_importdata table [action: '.$this->currentImportGroup.'].';
            $this->importHelper->outputAll($basicMessage, 'error', $e->getMessage());
        }
    }

    private function saveProductsBunch(array $productsBunch, string $importChannel): void
    {
        if ($importChannel === self::IMPORT_CHANNEL_CATALOG){
            $behavior = match ($this->currentImportGroup) {
                self::IMPORT_GROUP_CREATE => ProductImport::BEHAVIOR_ADD_UPDATE,
                self::IMPORT_GROUP_UPDATE => ProductImport::BEHAVIOR_APPEND,
                default => null,
            };

            if (!$behavior) {
                return;
            }

            $this->saveBunchAndValidate(
                $this->productImportProxy->getEntityTypeCode(),
                $behavior,
                $productsBunch
            );
        }

        if ($importChannel === self::IMPORT_CHANNEL_STOCKS){
            $this->saveBunchAndValidate(
                $this->sourceImport->getEntityTypeCode(),
                ProductImport::BEHAVIOR_ADD_UPDATE,
                $productsBunch
            );
        }
    }

    private function saveBunchAndValidate(string $entityCode, string $behavior, array $data): void
    {
        if (empty($data)) {
            return;
        }

        try {
            $this->importData->saveBunch($entityCode, $behavior, $data);
//            $this->validateImportData($entityCode, true); // dar netrinu, bet lokaliai tarsi nebereikia...
//            $this->validateImportData($entityCode, false);
        } catch (Throwable $e) {
            $this->importHelper->outputAll('Error while saving bunch to importexport_importdata table.', 'error', $e->getMessage());
        }
    }

    private function doActualImport(string $importChannel): void
    {
        $this->importHelper->outputAll('Importing products');

        switch ($importChannel){
            case self::IMPORT_CHANNEL_CATALOG:
                // A faulty product row is skipped on its own instead of stopping the import of all following rows
                $this->runImportWithRetry(function () {
                    $this->skipErrorsMode->enable();
                    try {
                        $this->productImportProxy->importData();
                    } finally {
                        $this->skipErrorsMode->disable();
                    }
                }, $importChannel);
                break;
            case self::IMPORT_CHANNEL_STOCKS:
                $this->runImportWithRetry(fn() => $this->sourceImport->importData(), $importChannel);
                break;
        }

        $this->importHelper->outputAll('Finished importing products');
        $this->hardCleanBunches();
    }

    private function runImportWithRetry(callable $importFn, string $label): void
    {
        $this->importHelper->outputAll("Running import for {$this->currentImportGroup}-group ($label) with retry logic...");

        $maxRetries = 3;
        $retryDelayInSeconds = 2;
        $attempt = 0;

        while ($attempt < $maxRetries) {
            try {
                $attempt++;
                $importFn();
                break;
            } catch (Throwable $e) {
                $message = $e->getMessage();

                if (stripos($message, 'Deadlock') !== false && $attempt < $maxRetries) {
                    $this->importHelper->outputAll("Deadlock detected on attempt $attempt — retrying in {$retryDelayInSeconds}s...", 'warning');
                    sleep($retryDelayInSeconds);
                    continue;
                }

                $this->getImportErrorMessages($label);
                $errorMessage = 'Error : ' . $message . ' | Exception Trace: ' . $e->getTraceAsString();
                $this->importHelper->outputAll("Error importing {$this->currentImportGroup}-group ($label)", 'error', $errorMessage);
                throw new \RuntimeException("Error importing {$this->currentImportGroup}-group ($label): $errorMessage");
            }
        }
        gc_collect_cycles();
    }

    /**
     * @throws \JsonException
     */
    private function extractAttributesAndCategoriesFailuresFromFile(): void
    {
        $varPath   = rtrim($this->directoryList->getPath('var'), DIRECTORY_SEPARATOR);
        $filePath   = $varPath . "/log/WiseXml/Import/Attributes/uncreatable_attributes_and_categories_task_{$this->task->getId()}.json";
        if (!file_exists($filePath)) {
            return;
        }

        $jsonContent = file_get_contents($filePath);
        if ($jsonContent === false) {
            return;
        }
        $data = json_decode($jsonContent, true, 512, JSON_THROW_ON_ERROR);
        if ($data === null) {
            return;
        }

        $this->productPreparer->setAttributeImportFailures($data['failed_attributes'] ?? []);
        $this->productPreparer->setCategoryImportFailures($data['failed_categories'] ?? []);
    }

    private function setParametersForImport(): void
    {
        $this->importHelper->outputAll('Setting parameters for import');
        $this->productImportProxy->setParameters([
            ProductImport::FIELDS_ENCLOSURE => false,
            ProductImport::FIELD_FIELD_MULTIPLE_VALUE_SEPARATOR => ',',
            ProductImport::FIELD_EMPTY_ATTRIBUTE_VALUE_CONSTANT => '__EMPTY__VALUE__',
        ]);
    }

    /**
     * @throws NoSuchEntityException
     */
    public function loadProfileById(int $profileId): void
    {
        $this->profile = $this->profileRepository->get($profileId);
        $this->imageManager->setProfile($this->profile);
        $this->productPreparer = $this->productPreparerFactory->create([
            'profile' => $this->profile
        ]);
    }

    /**
     * @throws LocalizedException
     */
    public function loadTaskById(int $taskId): void
    {
        $this->task = $this->taskRepository->get($taskId);
    }
}