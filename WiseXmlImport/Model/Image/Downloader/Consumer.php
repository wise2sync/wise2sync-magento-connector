<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Image\Downloader;

use CreationLabs\WiseXmlImport\Model\Config;
use CreationLabs\WiseXmlImport\Exception\NoImageFromApi;
use CreationLabs\WiseXmlImport\Model\Image\ImageManager;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;
use Exception;
use Throwable;

class Consumer
{
    public const CONSUMER_NAME = 'wisexmlimport.downloadimages';

    public const QUEUE_NAME = 'wisexmlimport.downloadimages';

    public function __construct(
        private readonly Config $config,
        private readonly Json $jsonSerializer,
        private readonly LoggerInterface $logger,
        private readonly ImageManager $imageManager
    ) {
    }

    /**
     * Processes a single product images download a message from the queue.
     * This method completes without throwing exceptions, which should indicate successful processing to Magento 2,
     * causing the message to be acknowledged and removed. However, due to an unknown issue, Magento2 marks the message
     * with status 4 (failure) even when no exception is thrown and images download appears successful.
     *
     * @param string $request The JSON-encoded message payload containing image download details.
     *
     * @return void
     */
    public function process(string $request): void
    {
        if ($this->config->shouldDownloadAdditionalImages()){
            try {
                $data = $this->jsonSerializer->unserialize($request);
                $result = $this->imageManager->downloadProductImagesFromConsumer($data);
                if (!empty($result)){
                    $this->logger->info("Image download summary for product [SKU: {$data['sku']}] " . print_r($result, true));
                }
            } catch (NoImageFromApi $e) {
                $this->logger->error("No image from API [product SKU: {$data['sku']}] : ". $e->getMessage());
            } catch (FileSystemException $e) {
                $this->logger->error("Filesystem error downloading image [product SKU: {$data['sku']}]: ".$e->getMessage());
            } catch (Exception $e) {
                $this->logger->error("General error [product SKU: {$data['sku']}]: ".$e->getMessage());
            } catch (Throwable $e) {
                $this->logger->error("Throwable error [product SKU: {$data['sku']}]: ".$e->getMessage());
            }
        }
    }
}
