<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Image;

use CreationLabs\WiseXmlImport\Exception\NoImageFromApi;
use CreationLabs\WiseXmlImport\Api\ApiInterface;
use CreationLabs\WiseXmlImport\Model\Config;
use CreationLabs\WiseXmlImport\Model\ImageFactory;
use CreationLabs\WiseXmlImport\Model\Product\ProductManager;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Image\CollectionFactory;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\StateException;
use Magento\Framework\Filesystem\DirectoryList;
use Magento\Framework\HTTP\Client\Curl;
use Psr\Log\LoggerInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use CreationLabs\WiseXmlImport\Model\Image\ImageHelper;
use CreationLabs\WiseXmlImport\Model\Image;
use Magento\Framework\App\State;

class DownloadImage
{
    public function __construct(
        private readonly Config $config,
        private readonly ApiInterface $api,

        private readonly DirectoryList $directoryList,
        private readonly ImageFactory $imageFactory,
        private readonly CollectionFactory $imageCollectionFactory,
        private readonly LoggerInterface $imageDownloadLogger,
        private readonly Curl $curl,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ImageHelper $imageHelper,
        private readonly ImageChecker $imageChecker,
        private readonly ProductManager $productManager,
        private readonly State $appState
    ) {}

    /**
     * Downloads an image from a given URL and assigns it to a product if specified.
     *
     * @param string $imageName The name of the image to download.
     * @param string $imageDate The date the image was added on the remote system.
     * @param string $sku The SKU of the product to which the image must be assigned.
     * @param bool $assignToProduct Whether to assign the downloaded image to the product. Default is true (for all except first image).
     *
     * @return bool True if the image was downloaded (and assigned if specified), false otherwise.
     *
     * @throws NoImageFromApi If there is an error while downloading the image from the API.
     */
    public function execute(
        string $imageName,
        string $imageDate,
        string $sku,
        bool $isThisMissingFirstImage = false
    ): bool {
        $imageNameForSaving = $this->imageHelper->prepareIncomingImageInnerName($imageName, $sku);
        $shouldDownloadImage  = $this->imageChecker->mustThisImageBeDownloaded($imageNameForSaving, $imageDate, $sku, $isThisMissingFirstImage);
        $assignToProduct = !$isThisMissingFirstImage; // only first image is not assigned to product

//        if ($this->appState->getMode() === State::MODE_DEVELOPER) {
//            dump((new \DateTime())->format('Y-m-d H:i:s') . ' - '. $imageName . ' => ' . ($shouldDownloadImage ? 'download' : 'skip'));
//        }

        if ($shouldDownloadImage) {
            return $this->downloadAndAssignImageToProduct(
                $imageName,
                $imageNameForSaving,
                $imageDate,
                $sku,
                $assignToProduct
            );
        }

        return false;
    }

    /**
     * @throws NoImageFromApi
     */
    private function downloadAndAssignImageToProduct(
        string $imageName,
        string $imageNameForSaving,
        string $imageDate,
        string $sku,
        bool $assignToProduct = true
    ): bool {
        $url = $this->imageHelper->getImageCallUrl($imageName);
        $destinationFile = $this->imageHelper->buildImagePath($imageNameForSaving);

        if($this->fetchImageContent($sku, $url, $destinationFile) === false){
            return false;
        }

        $imageSavedToProductSuccessfully = false;

        if ($assignToProduct === true){ // not first image
            $imageSavedToProductSuccessfully = $this->saveImageToProduct($sku, $destinationFile);
        }

        if ($assignToProduct === false || $imageSavedToProductSuccessfully === true){
            $this->updateWiseImageDataInDB($imageNameForSaving, $imageDate, $sku);
        }

        if ($this->config->isLogImages()) {
            $this->imageDownloadLogger->info(sprintf('Downloaded image. Name: %s', $imageNameForSaving));
        }

        return true;
    }

    /**
     * Attach image to product's media gallery
     *
     * @return bool
     */
    private function saveImageToProduct(string $sku, string $fileNameInImportFolder): bool
    {
        $this->imageHelper->setAreaCodeForApp();
        try {
            if (!file_exists($fileNameInImportFolder)) {
                $this->imageDownloadLogger->warning(sprintf('Image file not found for SKU "%s": %s', $sku, $fileNameInImportFolder));
                return false;
            }

            $product = $this->productManager->getProduct($sku);

            if ($this->imageChecker->doesImageNeedsToBeAttachedToProduct($product, $fileNameInImportFolder)) {
                $product->addImageToMediaGallery($fileNameInImportFolder, [], false, false);
                $this->productRepository->save($product);

                if ($this->config->isLogImages()) {
                    $this->imageDownloadLogger->info(sprintf('Attached image "%s" to product "%s"', $fileNameInImportFolder, $sku));
                }

                if (!unlink($fileNameInImportFolder)) {
                    $this->imageDownloadLogger->warning(sprintf('Could not delete file after import: %s', $fileNameInImportFolder));
                }
            }
            return true;
        } catch (NoSuchEntityException $e) {
            $this->imageDownloadLogger->error(sprintf('Product with SKU "%s" not found. Image not added.', $sku));
        } catch (CouldNotSaveException | FileSystemException | InputException | StateException $e) {
            $this->imageDownloadLogger->error(sprintf('Failed to save image to product "%s": %s', $sku, $e->getMessage()));
        } catch (\Throwable $e) {
            $this->imageDownloadLogger->critical(sprintf('Unexpected error while attaching image to product "%s": %s', $sku, $e->getMessage()));
        }
        return false;
    }

    private function fetchImageContent(string $sku, string $url, string $destinationPath): bool
    {
        $dir = dirname($destinationPath);

        if (!is_dir($dir)) {
            if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new \RuntimeException("Unable to create directory: $dir");
            }
        }

        if (!is_writable($dir)) {
            throw new \RuntimeException("Directory not writable: $dir");
        }

        if (file_exists($destinationPath)) {
            unlink($destinationPath);
        }

        $fileHandle = fopen($destinationPath, 'w+');
        if (!$fileHandle) {
            throw new \RuntimeException("Unable to open file for writing: $destinationPath");
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_FILE, $fileHandle);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);
        curl_setopt($ch, CURLOPT_USERAGENT, 'MagentoWiseSyncImporter/1.0');

        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fileHandle);

        if ($httpCode !== 200) {
            unlink($destinationPath);
            return false;
        }

        // Re-read a small portion of the file to check if it's JSON (API error pretending to be image)
        $rawImageStart = file_get_contents($destinationPath, false, null, 0, 512);
        if ($rawImageStart && $this->api->isJson($rawImageStart)) {
            unlink($destinationPath);
            throw new NoImageFromApi(sprintf(
                'Error (%s) while downloading [SKU: %s] image. Url: %s',
                $httpCode,
                $sku,
                $url
            ));
        }

        return true;
    }

    private function saveImageFile(string $destinationFile, string $content): void
    {
        if (file_exists($destinationFile)) {
            unlink($destinationFile);
        }

        file_put_contents($destinationFile, $content, LOCK_EX);
    }

    /**
     * Updates or creates an image record in the creationlabs_wisexmlimport_images table based on the provided image name and date.
     *
     * The method:
     * - Updates the `added_at` date if the image already exists but has a different date.
     * - Creates a new image record if no matching record is found.
     *
     * If the `$wiseImportImage` is not provided, it attempts to find the image by its name in the database.
     *
     * @param string $imageName  The name of the image to update or insert.
     * @param string $imageDate  The date the image was added on the remote system.
     * @param string $productSku Sku of the product.
     *
     * @return void
     */
    private function updateWiseImageDataInDB(string $imageName, string $imageDate, string $productSku): void
    {
        $wiseImportImage = $this->imageHelper->getWiseImportImage($imageName, $productSku);

        if ($wiseImportImage && $wiseImportImage->getId()) {
            // Image exists, update it if needed
            if ($wiseImportImage->getAddedAt() !== $imageDate) {
                $wiseImportImage->setAddedAt($imageDate)
                    ->setProductSku($productSku)
                    ->save();
            }
        } else {
            // Safe to create new
            $wiseImportImage = $this->imageFactory->create();
            $wiseImportImage->setData([
                'name' => $imageName,
                'added_at' => $imageDate,
                'product_sku' => $productSku
            ])->save();
        }
    }

}
