<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXml\Api\FlagManagerInterface;
use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use CreationLabs\WiseXmlImport\Api\ImportInterface;
use CreationLabs\WiseXmlImport\Api\ProductDisableInterface;
use CreationLabs\WiseXmlImport\Api\TaskManagerInterface;
use CreationLabs\WiseXmlImport\Api\TaskRepositoryInterface;
use CreationLabs\WiseXmlImport\Model\Image\ImageManager;
use CreationLabs\WiseXmlImport\Model\Import\Cleaner;
use CreationLabs\WiseXmlImport\Model\Import\FailedProductsRegistry;
use CreationLabs\WiseXmlImport\Model\Import\ImportAttributeManager;
use CreationLabs\WiseXmlImport\Model\Import\ImportCategoryManager;
use CreationLabs\WiseXmlImport\Model\Import\ImportHelper;
use CreationLabs\WiseXmlImport\Model\Import\PerformanceTracker;
use Exception;
use Magento\CatalogImportExport\Model\Import\Product\Proxy as ProductImportProxy;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem\DirectoryList;
use Magento\ImportExport\Model\Import as ProductImport;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;
use CreationLabs\WiseXmlImport\Model\Product\ProductPreparerFactory;
use CreationLabs\WiseXmlImport\Model\File\FileManager;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;
use Throwable;

class Import extends DataObject implements ImportInterface
{
    public const IMPORT_GROUP_CREATE = 'create';
    public const IMPORT_GROUP_UPDATE = 'update';

    public string $sourceFile;
    private ?OutputInterface $output = null;
    private int $processedItemCount = 0;
    private int $importedItemCount = 0;
    private int $disabledItemCount = 0;
    private int $skippedProductSkusCount = 0;
    private array $failedAttributes = [];
    private array $failedCategories = [];
    private array $skusForStockEnablingInAllViews = [];
    private string $currentImportGroup = self::IMPORT_GROUP_CREATE;
    private int $iterationNumber = 0;


    public function __construct(
        private TaskInterface $task,
        private readonly TaskRepositoryInterface $taskRepository,
        private readonly TaskManagerInterface $taskManager,
        private readonly ProfileInterface $profile,
        private readonly ConfigInterface $config,
        private readonly DirectoryList $directoryList,
        private readonly FileManager $fileManager,
        private readonly FlagManagerInterface $flagManager,
        private readonly Api $api,
        private readonly ProductImportProxy $productImportProxy,
        private readonly LoggerInterface $logger,
        private readonly ProductDisableInterface $disabler,
        private readonly ImageManager $imageManager,
        private readonly ImportAttributeManager $importAttributeManager,
        private readonly ImportCategoryManager $importCategoryManager,
        private readonly ImportHelper $importHelper,
        private readonly PerformanceTracker $performanceTracker,
        private readonly QueueCleaner $queueCleaner,
        private readonly Cleaner $cleaner,
        private readonly ProductPreparerFactory $productPreparerFactory,
        private readonly FailedProductsRegistry $failedProductsRegistry,
    ) {
        $this->flagManager->setFlagFileName(self::FLAG_FILE);
        $this->productPreparer = $this->productPreparerFactory->create([
            'profile' => $profile
        ]);
        $this->imageManager->setProfile($this->profile);
        parent::__construct();
    }

    /**
     * @param OutputInterface|null $output
     * @return ImportInterface
     * @author CreationLabs
     */
    public function setOutput(?OutputInterface $output): ImportInterface
    {
        $this->output = $output;

        return $this;
    }

    /**
     * Run importer
     *
     * @return void;
     * @author CreationLabs
     */
    public function run(): void
    {
        $this->runImportAction();
//        $this->runFixingAction();
    }

    private function runImportAction(): void
    {
        $this->performanceTracker->trackProcess('start', 'Import performance');
        $this->cleaner->cleanOldFiles();
        $this->importHelper->setOutput($this->output);
        ini_set('memory_limit', self::MEMORY_LIMIT);

        $this->cleanQueueMessagesForImages('old');
        $this->flagManager->createFlag();

        $this->logImportConfiguration();

        $this->logAndUpdateTask('Running import.');
        $this->disabler->setOutput($this->output);

        $fileLineCount = $this->importHelper->getFileLineCount($this->profile->getImportAttributesArray());

        try {
            //because of big files - many products to get better performance - file must be split into smaller chunks
            $splitFileList = $this->downloadImportFileInBatches($fileLineCount);

            if ($this->profile->getImportMode() !== self::MODE_UPDATE_STOCK_PRICE){
                $this->collectAttributesAndCategoriesThatFailedToBeCreated();
            }

            $this->performanceTracker->trackProcess('start', 'iteratingProductFiles');

            foreach ($splitFileList as $key => $splitFile) {
                $process = new Process([
                    'php',
                    'bin/magento',
                    'wise:import:chunk',
                    '--profileId=' . $this->profile->getId(),
                    '--taskId=' . $this->task->getId(),
                    '--file=' . $splitFile,
                    '--iterationNo=' . $key,
                    '--totalIterationsCount=' . count($splitFileList)
                ], BP); // BP is base path constant

                $process->setTimeout(1200); // 20 minutes timeout
                try {
                    $process->mustRun(function ($type, $buffer) {
                        echo $buffer; // stream live output
                    });
                } catch (ProcessFailedException $e) {
                    $this->logAndUpdateTask("Failed processing iterationNo : " . ($key+1) . '. For more info see logs.');
                    $this->logger->error("Process for chunk {$key} failed: " . $e->getMessage());
                } catch (Throwable $e) {
                    $this->logAndUpdateTask("Failed processing iterationNo : " . ($key+1) . '. For more info see logs.');
                    $this->logger->error("Process for chunk {$key} failed: " . $e->getMessage());
                } finally {
                    if ($process->isRunning()) {
                        $this->logger->error("Process for chunk {$key} is still running unexpectedly, it will be stopped by force.");
                        $process->stop(5); // hard kill after 5 seconds
                    }
                }
            }
            $this->performanceTracker->trackProcess('end', 'iteratingProductFiles');

            $this->disabledItemCount += $this->disabler->disableOldProductsIfNeeded();

            $this->logAndUpdateTask('Product import process finished' . $this->getFailedProductsSummary(), true);

            $this->task = $this->taskRepository->get((int)$this->task->getId());
            $this->importHelper->outputAll(print_r([
                'All processed items' => $this->task->getProcessedAmount(),
                'All imported items' => $this->task->getImportedAmount(),
                'All disabled items' => $this->task->getDisabledAmount(),
                'All skipped items' => $this->task->getSkippedAmount(),
                'Stuck item count' => $this->task->getProcessedAmount() - $this->task->getImportedAmount() - $this->task->getSkippedAmount(),
            ], true));

            $this->cleanQueueMessagesForImages('failure');
        } catch (Throwable $e) {
            // Throwable, not Exception: a PHP Error (TypeError etc.) must also finish the task, otherwise it stays "running"
            $this->output?->writeln('<error>' . $e->getMessage() . '</error>');
            $this->logger->error($e->getMessage());
            $this->updateTask($e->getMessage(), true, TaskManagerInterface::UPDATE_TASK_MESSAGE_MODE_APPEND);

            return;
        }
        $this->performanceTracker->trackProcess('end', 'Import performance');
    }

    /**
     * Products the file chunks did not import (written by ImportRunner), for the final task message.
     */
    private function getFailedProductsSummary(): string
    {
        try {
            return $this->failedProductsRegistry->getSummary((int) $this->task->getId());
        } catch (Throwable $e) {
            $this->logger->error('Could not read the list of failed products: ' . $e->getMessage());

            return '';
        }
    }

    private function runFixingAction(): void
    {
//        $this->resetImageRolesInDifferentStoreViews();
        $this->importCategoryManager->fixCategoriesAfterDuplicatesRemoval();
    }
    /**
     * @throws FileSystemException
     */
    private function setSourceFilePath(): void
    {
        $varPath = $this->directoryList->getPath('var');
        $wiseExporterId = $this->profile->getExporterId();
        $filename = sprintf('import_%s.csv', $wiseExporterId);

        $this->sourceFile = $varPath . DIRECTORY_SEPARATOR . 'wisexml' . DIRECTORY_SEPARATOR . $filename;
    }

    /**
     * @throws FileSystemException
     */
    private function downloadImportFile(?string $nameOfExistingFile = null): void
    {
        $this->performanceTracker->trackProcess('start', 'downloadImportFile');
        $pathOfExistingFile = $this->directoryList->getPath('var') .  '/wisexml/' . $nameOfExistingFile;

        if ($nameOfExistingFile !== null && file_exists($pathOfExistingFile)) {
            $this->sourceFile = $pathOfExistingFile; //for testing without downloading big file
        }else{
            $this->setSourceFilePath();
            $this->api->setSourceFile($this->sourceFile);

            $exporterCallUrl = $this->config->getExporterCallUrl(
                $this->config->getApiAccessToken(),
                $this->profile->getExporterId()
            );

            if (!$this->api->downloadImportFileFromApi($exporterCallUrl)) {
                throw new RuntimeException((string) __('Could not download source file.'));
            }

            $dateString = date('YmdHi');
            $newFilename = str_replace('.csv', '_task_'.$this->task->getTaskId().'_'.$dateString.'.csv', $this->sourceFile);
            rename($this->sourceFile, $newFilename);
            $this->sourceFile = $newFilename;
        }
        $this->performanceTracker->trackProcess('end', 'downloadImportFile');
    }

    /**
     * @throws FileSystemException
     */
    private function downloadImportFileInBatches($batchSize = 500): array
    {
        $this->updateTask('Downloading import file ...');
        $this->fileManager->deleteOldFiles();
        $this->downloadImportFile(self::FILE_TO_IMPORT);
        $this->updateTask('Preparing import files ...');
        $splitFileList = $this->fileManager->splitCsvFileBySkuExistence($this->sourceFile, $batchSize);
        $preparedFileList = $this->productPreparer->prepareSourceFilesList($splitFileList, self::CREATE_IMPORT_MODES);
        $this->updateTask('Import files ready for processing.');
        return $preparedFileList;
    }

    /**
     * @return void
     */
    public function logImportConfiguration(): void
    {
        $fileLineCount = $this->importHelper->getFileLineCount($this->profile->getImportAttributesArray());

        $configuration = [
            'Import profile ID' => $this->profile->getId(),
            'Wise2Sync export ID' => $this->profile->getExporterId(),
            'Import Mode' => self::IMPORT_MODES_TITLES[$this->profile->getImportMode()],
            'Update attributes' => ($this->profile->getImportMode() === self::MODE_CREATE_AND_UPDATE_ALL) ?
                'All' : implode(', ', $this->productPreparer->getAttributesToUpdate([], true)),
            'File Line Count' => $fileLineCount.' lines per file (when splitting initial file)',
            'Import batch size' => self::BATCH_SIZE.' items per batch',
            'Disable old products' => $this->config->isDisableOldProducts() ?
                "Yes (older than {$this->config->getProductDisableTimeValue()} {$this->config->getProductDisableTimeScale()})" :
                'No',
            'Memory limit set for import' => ini_get('memory_limit'),
        ];

        $this->importHelper->outputAll(print_r($configuration, true));
    }

    /**
     * Method to fix, when images roles are not set correctly in different store views
     * this will remove all overrides in all store views (of main product image), and product will use default images
     * @return void
     */
    public function resetImageRolesInDifferentStoreViews(): void
    {
        $this->logAndUpdateTask('Running B2B Sports Wholesale.net images role re-setting.');
        $this->importHelper->outputAll('Re-setting image roles to imported images');
        $this->imageManager->resetAllRolesToImportedImages();
        $this->importHelper->outputAll('Re-setting image roles to imported images - finished');
        $this->logAndUpdateTask('B2B Sports Wholesale.net images role re-setting finished', true);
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
            $this->taskManager->update(
                $this->task,
                $statusMessage,
                $messageMode,
                $finish,
                $this->processedItemCount,
                $this->importedItemCount,
                $this->disabledItemCount
            );
        } catch (LocalizedException $e) {
            $this->output?->writeln('<error>' . $e->getMessage() . '</error>');
            $this->logger->error($e->getMessage());
        }
    }

    public function logAndUpdateTask(string $message, bool $taskFinished = false): void
    {
        $this->importHelper->outputAll($message);
        $this->updateTask($message, $taskFinished);
    }

    /**
     * @return void
     * @throws \JsonException
     */
    public function collectAttributesAndCategoriesThatFailedToBeCreated(): void
    {
        $this->updateTask('Checking and creating attribute and categories values');

        $this->failedAttributes = $this->importAttributeManager->prepareImportAttributes($this->sourceFile);
        $this->failedCategories = $this->importCategoryManager->prepareImportCategories($this->sourceFile);
        $this->saveFailedAttributesToTmpFile($this->failedAttributes, $this->failedCategories);

        $this->updateTask('Attributes and categories were prepared and imported. Starting product import ...');
    }

    public function cleanQueueMessagesForImages(string $type): void
    {
        $this->performanceTracker->trackProcess('start', "cleanQueueMessagesForImages-{$type}");
        try {
            $baseMessage = 'Successfully deleted %d rows from queue_message table with topic_name "wisexmlimport.downloadimages"';

            if ($type === 'failure') {
                $deleted = $this->queueCleaner->cleanFailedDownloadImageMessages(10000000);
                $this->importHelper->outputAll(sprintf($baseMessage . ' and status = failure (4).', $deleted));
            } elseif ($type === 'old') {
                $imageQueueWaitingPeriod = ($this->config->getImageQueueWaitingPeriod() ?? 3) * -1;
                $olderThan = (new \DateTime())->modify("$imageQueueWaitingPeriod days")->format('Y-m-d H:i:s');
//                $olderThan = date('Y-m-d H:i:s'); // now (for testing reason, to clean all messages)
                $deleted = $this->queueCleaner->cleanOldDownloadImageMessages(5000000, $olderThan);
                $this->importHelper->outputAll(sprintf($baseMessage . ' created before %s.', $deleted, $olderThan));
            } else {
                $this->importHelper->outputAll("Unknown type '$type'. Allowed types: failure, old.");
            }

        } catch (Throwable $e) {
            $basicMessage = "FAILED to delete rows from queue_message table with topic_name 'wisexmlimport.downloadimages'. Deletion type: [$type].";
            $this->importHelper->outputAll($basicMessage, 'error', $e->getMessage());
        }
        $this->performanceTracker->trackProcess('end', "cleanQueueMessagesForImages-{$type}");
    }

    /**
     * @throws \JsonException
     */
    private function saveFailedAttributesToTmpFile(array $failedAttributes, array $failedCategories): void
    {
        $varPath  = rtrim($this->directoryList->getPath('var'), DIRECTORY_SEPARATOR);
        $dirPath  = $varPath . "/log/WiseXml/Import/Attributes";
        $filePath = $dirPath . "/uncreatable_attributes_and_categories_task_{$this->task->getId()}.json";

        if (!is_dir($dirPath)) {
            if (!mkdir($dirPath, 0775, true) && !is_dir($dirPath)) {
                throw new \RuntimeException(sprintf('Cannot create directory: %s', $dirPath));
            }
        }

        $data = [
            'failed_attributes' => $failedAttributes,
            'failed_categories' => $failedCategories,
        ];

        file_put_contents(
            $filePath,
            json_encode($data, JSON_THROW_ON_ERROR),
            LOCK_EX
        );
    }
}
