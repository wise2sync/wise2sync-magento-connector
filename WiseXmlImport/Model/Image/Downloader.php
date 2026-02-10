<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Image;

use CreationLabs\WiseXml\Api\FlagManagerInterface;
use CreationLabs\WiseXmlImport\Api\ImageDownloaderInterface;
use CreationLabs\WiseXmlImport\Exception\NoImageFromApi;
use CreationLabs\WiseXmlImport\Api\ApiInterface;
use CreationLabs\WiseXmlImport\Model\Config;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Image\CollectionFactory;
use Exception;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filesystem\DirectoryList;
use Psr\Log\LoggerInterface;
use SplFileObject;
use Symfony\Component\Console\Helper\ProgressBarFactory;

class Downloader extends DataObject implements ImageDownloaderInterface
{
    public function __construct(
        private readonly FlagManagerInterface $flagManager,
        private readonly Config $config,
        private readonly ApiInterface $api,
        private readonly DirectoryList $directoryList,
        private readonly CollectionFactory $imageCollectionFactory,
        private readonly LoggerInterface $imageDownloadLogger,
        private readonly ProgressBarFactory $progressBarFactory,
        private readonly ImageManager $imageManager
    ) {
        $this->flagManager->setFlagFileName(self::FLAG_FILE);

        parent::__construct();
    }

    /**
     * Run image downloader
     *
     * @param int $exporterId
     * @return void
     * @throws NoSuchEntityException
     * @author CreationLabs
     */
    public function run(int $exporterId): void
    {
        $output = $this->getOutput();

        if ($this->flagManager->isFlagged()) {
            $this->imageDownloadLogger->error('Flag in place');
        } else {
            $this->flagManager->createFlag();

            $dataFileName = sprintf('import_%s_images.csv', $exporterId);

            try {
                $sourceFile = $this->directoryList->getPath('var') . DIRECTORY_SEPARATOR . 'wisexml' .
                    DIRECTORY_SEPARATOR . $dataFileName;

                $this->api->setSourceFile($sourceFile);

                $url = $this->config->getExporterCallUrl($this->config->getApiAccessToken(), $exporterId);

                if (!$this->api->downloadImageFromApi($url)) {
                    $this->imageDownloadLogger->error('Could not download source file.');
                    $this->flagManager->removeFlag();

                    return;
                }
            } catch (FileSystemException|Exception $e) {
                $this->imageDownloadLogger->error($e->getMessage());
                $this->flagManager->removeFlag();

                return;
            }

            $progressBar = null;

            if ($output) {
                $file = new SplFileObject($sourceFile, 'r');
                $file->seek(PHP_INT_MAX);

                $progressBar = $this->progressBarFactory->create(
                    [
                        'output' => $output,
                        'max' => $file->key() + 1
                    ]
                );

                $progressBar->setFormat(
                    '%current%/%max% [%bar%] %percent:3s%% %elapsed% %memory:6s%' . PHP_EOL
                );

                $progressBar->start();
            }

            /**
             * Get row from a file
             */
            foreach ($this->api->getRow($sourceFile) as $item) {
                $progressBar?->advance();

                /**
                 * Get all image file names and dates from row
                 */
                $imageNames = explode(';', $item['media_gallery/filename']);
                $imageDates = explode(';', $item['media_gallery/added_at']);
                $images = array_combine($imageNames, $imageDates);
                try {
                    $this->imageManager->downloadImagesNow($images, $item['sku']);
                } catch (FileSystemException $e) {
                    $this->imageDownloadLogger->error($e->getMessage());
                    $this->flagManager->removeFlag();
                    return;
                } catch (NoImageFromApi $e) {
                    $this->imageDownloadLogger->error($e->getMessage());

                    continue;
                }
            }

            $progressBar->finish();

            $this->flagManager->removeFlag();
        }
    }

    /**
     * Clean image storage
     *
     * @return void
     * @author CreationLabs
     */
    public function clearImageStorage(): void
    {
        $imageCollection = $this->imageCollectionFactory->create();

        if ($imageCollection->getSize() > 0) {
            foreach ($imageCollection as $dbImage) {
                try {
                    unlink($this->directoryList->getPath('pub') .
                        DIRECTORY_SEPARATOR . 'media' . DIRECTORY_SEPARATOR . 'import' .
                        DIRECTORY_SEPARATOR . $dbImage->getName());
                } catch (Exception $e) {
                    $this->imageDownloadLogger->info(sprintf('Image storage clearing message: %s', $e->getMessage()));
                }
            }

            $connection = $imageCollection->getConnection();
            $tableName  = $imageCollection->getMainTable();

            $connection->truncateTable($tableName);
        }
    }
}
