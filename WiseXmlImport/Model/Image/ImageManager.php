<?php

namespace CreationLabs\WiseXmlImport\Model\Image;

use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use CreationLabs\WiseXmlImport\Api\ProductAttributeInterface;
use CreationLabs\WiseXmlImport\Exception\ImageDownloadException;
use CreationLabs\WiseXmlImport\Exception\NoImageFromApi;
use CreationLabs\WiseXmlImport\Model\Image\Downloader\Consumer;
use CreationLabs\WiseXmlImport\Model\ImageQueueFactory;
use CreationLabs\WiseXmlImport\Model\ResourceModel\ImageQueue as ImageQueueResource;
use CreationLabs\WiseXmlImport\Model\ResourceModel\ImageQueue\CollectionFactory as ImageQueueCollectionFactory;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Image\CollectionFactory;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Gallery\Processor as GalleryProcessor;
use Magento\Framework\Api\SearchCriteriaBuilderFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\MessageQueue\PublisherInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;
use Throwable;

class ImageManager {
    private WriteInterface $mediaDirectory;
    private ProfileInterface $profile;
    public const FIRST_TIME_IMAGE_IMPORT = 'initial_import';
    public const IMAGE_REIMPORT = 'reimport';
    private const ADMIN_STORE_ID = 0;
    /**
     * @throws FileSystemException
     */
    public function __construct(
        private readonly DownloadImage $downloadImage,
        private readonly DirectoryList $directoryList,
        private readonly ImageHelper $imageHelper,
        private readonly ImageChecker $imageChecker,
        private readonly PublisherInterface $publisher,
        private readonly Json $jsonSerializer,
        private readonly LoggerInterface $importLogger,
        private readonly LoggerInterface $imageDeleteLogger,
        private readonly LoggerInterface $imageDownloadLogger,
        private readonly CollectionFactory $imageCollectionFactory,
        private readonly GalleryProcessor $galleryProcessor,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly DateTime $date,
        private readonly ResourceConnection $resourceConnection,
        private readonly ImageQueueFactory $imageQueueFactory,
        private readonly ImageQueueResource $imageQueueResource,
        private readonly ImageQueueCollectionFactory $imageQueueCollectionFactory,
        private readonly SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory,
        Filesystem $filesystem // ✅ inject Filesystem instead of WriteInterface
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
    }

    public function setProfile(ProfileInterface $profile): void
    {
        $this->profile = $profile;
    }

    /**
     * Prepares the main image paths for a product, ensuring that the primary images are downloaded and set.
     *
     * The method:
     * - Extracts the first image filenames and added dates from the product import data.
     * - Attempts to download the first image if it does not already exist in `pub/media/import`.
     * - Updates the `$productDataOut` array with `image`, `small_image`, and `thumbnail` paths if the download is successful or the file already exists.
     *
     * If the image cannot be downloaded, the method leaves `$productDataOut` unchanged for image fields.
     *
     * @param array $productData The raw product import data containing image filenames and dates.
     *
     * @return array The updated `$productData` array with main image fields set if successful.
     *
     * @throws ImageDownloadException If an error occurs accessing the filesystem.
     */
    public function downloadAndPrepareFirstImagePath(array $productData):array
    {
        if (empty($productData['first_image'])) {
            throw new ImageDownloadException("Product with SKU {$productData['sku']} has no first image.", ['productData' => $productData]);
        }

        $firstImageName = trim($productData['first_image']['name']);
        $firstImageDate = trim($productData['first_image']['date']);

        unset($productData['first_image']);
        $innerImageName = $this->imageHelper->prepareIncomingImageInnerName($firstImageName, $productData['sku']);
        $firstImageIsMissing = $productData['images_to_update']['firstImageIsMissing'] ?? true;
        $mustThisImageBeDownloaded = $this->imageChecker->mustThisImageBeDownloaded($innerImageName, $firstImageDate, $productData['sku'], $firstImageIsMissing);

        if ($mustThisImageBeDownloaded === false) {
            return $productData;
        }

         // Attempt to download the first image
        try {
            $downloaded = $this->downloadImage->execute($firstImageName, $firstImageDate, $productData['sku'], true);
            if (!$downloaded) {
                $this->imageDownloadLogger->error("Download returned false for SKU {$productData['sku']}.", ['productData' => $productData]);
            }else{
                foreach (['image', 'small_image', 'thumbnail'] as $key) {
                    $productData[$key] = '/' . $innerImageName;
                }
            }
        } catch (Throwable $t) {
            throw new ImageDownloadException(
                "First image download failed for product with SKU {$productData['sku']}. " . $t->getMessage(),
                ['productData' => $productData],
                $t->getCode(),
                $t
            );
        }

        return $productData;
    }

    /**
     * @throws ImageDownloadException|AlreadyExistsException
     */
    public function processProductImages(array $incomingProduct, string $type, bool $magentoProductMissingFirstImage = false): array
    {
        if (empty($incomingProduct['other_images']) && empty($incomingProduct['images_to_update'])) {
            return $incomingProduct;
        }
        $imagesToImportViaConsumer = [];
        if($type === self::FIRST_TIME_IMAGE_IMPORT){
            $imagesToImportViaConsumer = $incomingProduct['other_images'];
            unset($incomingProduct['other_images']);
        }

        if($type === self::IMAGE_REIMPORT){
            $images['imagesToReimport'] = $incomingProduct['images_to_update']['imagesToReimport'] ?? [];

            if (!empty($incomingProduct['first_image'])){
                foreach ($images['imagesToReimport'] as $imageName => $date) {
                    if ($imageName === $incomingProduct['first_image']['name']) {
                        unset($images['imagesToReimport'][$imageName]);
                    }
                }
            }

            if ($magentoProductMissingFirstImage){
                $incomingProduct = $this->downloadAndPrepareFirstImagePath($incomingProduct);
            }else{
                unset($incomingProduct['first_image'], $incomingProduct['images_to_update']);
            }
            $imagesToImportViaConsumer = $images['imagesToReimport'];
        }

        try {
            $imageLimit = $this->profile->getImageLimitPerProduct();
            $imagesToImportViaConsumer = $imageLimit ? array_slice($imagesToImportViaConsumer, 0, ($imageLimit-1)) : $imagesToImportViaConsumer;

            $this->storeImagesForProcessingLater($imagesToImportViaConsumer, $incomingProduct['sku']);
        } catch (Throwable $e) {
            throw new \RuntimeException(
                'Import failed. Product in context: ' . json_encode($incomingProduct, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                0,
                $e
            );
        }

        return $incomingProduct;
    }

    public function productHasImages(array $incomingProductData): bool
    {
        return array_key_exists('media_gallery/filename', $incomingProductData)
            && $incomingProductData['media_gallery/filename'] !== '';
    }

    /**
     * Stage images for a product into the "waiting room"
     * creationlabs_wisexmlimport_image_queue table instead of
     * publishing them directly to the Magento message queue.
     *
     * This method is called during product data preparation. At that point,
     * the product may not yet exist in Magento (because it will only be
     * created once the batch import runs). If we published images to the MQ
     * immediately, the consumer could fail to attach them and they would be lost.
     *
     * To prevent that, we insert or update a row in the
     * `creationlabs_wisexmlimport_image_queue` table.
     *
     * Later, after the batch import has finished (so products exist),
     * another process (sendStoredImagesToQueue()) will read these
     * waiting-room rows and publish them to the real queue.
     * At that point, consumers can safely attach images.
     *
     * @param string[] $images List of image paths or URLs to stage for the SKU.
     * @param string   $sku    Product SKU that these images belong to.
     *
     * @throws AlreadyExistsException If save() fails due to a unique constraint
     *                                violation (rare, usually when two processes
     *                                try to stage the same SKU at the same time).
     */
    public function storeImagesForProcessingLater(array $images, string $sku):void
    {
        $images = array_filter($images, static fn($name) => !empty($name));
        if (empty($images)) {
            return;
        }

        $json = $this->jsonSerializer->serialize(['images' => $images, 'sku' => $sku]);

        $model = $this->imageQueueFactory->create();
        $this->imageQueueResource->load($model, $sku, 'sku');

        $model->setSku($sku);
        $model->setImageListRaw($json);
        $model->setData('updated_at', (new \DateTime())->format('Y-m-d H:i:s'));

        $this->imageQueueResource->save($model);
    }

    /**
     * Publishes a collected images messages to the queue_message table for later asynchronous product images download.
     *
     * @return void
     */
    public function sendStoredImagesToQueue(): void
    {
        $collection = $this->imageQueueCollectionFactory->create();
        foreach ($collection as $item) {
            try {
                $this->publisher->publish(Consumer::QUEUE_NAME, $item->getImageListRaw());
                $this->imageQueueResource->delete($item);
            } catch (Throwable $e) {
                $this->imageDownloadLogger->error('Failed publishing '.$item->getSku().': '.$e->getMessage());
            }
        }
    }


    /**
     * @throws NoSuchEntityException
     * @throws NoImageFromApi
     * @throws FileSystemException
     */
    public function downloadProductImagesFromConsumer(array $consumerMessageData): array
    {
        $result = [];
        if (empty($consumerMessageData['sku'])) {
            return $result;
        }

        $sku = $consumerMessageData['sku'];
        $images = $consumerMessageData['images'] ?? [];

        $imagesForDownload = $this->imageChecker->getImagesThatNeedToBeDownloaded($sku, $images);
        if (empty($imagesForDownload)){
            $result = ['message' => 'No images to download for SKU: ' . $sku];
        }

        foreach ($imagesForDownload as $imageName => $imageDate){
            $imageDownloadResult = $this->downloadImage->execute(
                $imageName,
                $imageDate,
                $sku
            );
            $result[$imageName] = $imageDownloadResult ? 'successful' : 'unsuccessful';
        }

        return $result;
    }

    /**
     * @throws NoSuchEntityException
     * @throws FileSystemException
     * @throws NoImageFromApi
     */
    public function downloadImagesNow(array $images, string $sku): array
    {
        $productImageLimit = $this->profile->getImageLimitPerProduct();
        $downloadedImages = [];
        if ($productImageLimit) {
            $images = array_slice($images, 0, $productImageLimit);
        }

        foreach ($images as $imageName => $imageDate) {
            if ($imageName) {
                try {
                    $this->downloadImage->execute($imageName, $imageDate, $sku);
                    $downloadedImages[] = $this->imageHelper->prepareIncomingImageInnerName($imageName, $sku);
                } catch (NoImageFromApi $e) {
                    $this->imageDownloadLogger->error($e->getMessage());
                    throw new NoImageFromApi($e->getMessage());
                } catch (FileSystemException $e) {
                    $this->imageDownloadLogger->error($e->getMessage());
                    throw new FileSystemException(__($e->getMessage()));
                }
            }
        }
        return $downloadedImages;
    }

    public function clearTemporaryImageFolder(array $skus): void
    {
        $imagesToDelete = $this->imageCollectionFactory->create()
            ->addFieldToFilter('product_sku', ['in' => $skus])
            ->getColumnValues('name');

        foreach ($imagesToDelete as $image) {
            try {
                unlink(
                    $this->directoryList->getPath('pub').
                    DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.'import'.
                    DIRECTORY_SEPARATOR.$image
                );
            } catch (FileSystemException $e) {
                // do nothing, deletion failed, what can we do about it ...?
            } catch (Throwable $t){
                // do nothing, deletion failed, what can we do about it ...?
            }
        }
    }


    /**
     * @throws ImageDownloadException
     */
    public function syncProductImages(ProductInterface $product, array $incomingProductData, array $finalProduct):array
    {
        $wasFirstImageDeleted = false;

        $imageUpdateData = $this->imageHelper->separateImagesForUpdate($product, $incomingProductData);

        if (empty($imageUpdateData['imagesToRemove']) && empty($imageUpdateData['imagesToReimport']) && $imageUpdateData['firstImageIsMissing'] === false){
            unset($finalProduct['media_gallery/filename'], $finalProduct['media_gallery/added_at']);
            return $finalProduct; //nothing to update
        }

        if (!empty($imageUpdateData['imagesToRemove'])) {
            $wasFirstImageDeleted = $this->removeProductImagesAndCheckIfFirstImageWasRemoved($product, $imageUpdateData);
        }

        $this->pruneOutdatedModuleImportImages($product, explode(';', $incomingProductData['media_gallery/filename']));

        if (!empty($imageUpdateData['imagesToReimport'])){
            if ($wasFirstImageDeleted){
                $imageUpdateData['firstImageIsMissing'] = true;
            }
            $finalProduct = $this->prepareReimportableImages($incomingProductData, $imageUpdateData, $finalProduct);
        }

        if (empty($imageUpdateData['imagesToReimport']) && $imageUpdateData['firstImageIsMissing']){
            //when product has images, but neither one is front image, set first available as front image
            $this->setFirstExistingImageAsFrontImage($product);
        }

        if (!empty($imageUpdateData['imagesToRemove']) || !empty($imageUpdateData['imagesToReimport']) || $imageUpdateData['firstImageIsMissing']){
            $finalProduct[ProductAttributeInterface::MEDIA_LAST_UPDATED_AT] = $this->date->gmtDate();
        }

        return $finalProduct;
    }

    /**
     * @param Product $product
     * @param array   $importImageNames
     *
     * @return bool
     */
    public function removeProductImagesAndCheckIfFirstImageWasRemoved(Product $product, array $importImageNames): bool
    {
        $this->imageHelper->setAreaCodeForApp();
        $currentImagesPaths = $this->imageHelper->getCurrentProductImagesNames($product, 'full');

        $imagesToRemoveNoExtension = array_map(
            fn($name) => $this->imageHelper->getLowerCaseBaseFilePath($name),
            $importImageNames['imagesToRemove'] ?? []
        );

        $frontImage = $this->imageHelper->getFrontImage($product);
        $currentFrontImageNoExtension = $frontImage ? $this->imageHelper->getLowerCaseBaseFilePath($frontImage) : null;

        [$wasFirstImageDeleted, $imagesToRemoveNoExtension] = $this->removeFirstImage($product, $currentFrontImageNoExtension, $imagesToRemoveNoExtension, $frontImage);
        $this->removeOtherImages($product, $imagesToRemoveNoExtension, $currentImagesPaths);

        try {
            $product = $this->filterOutInvalidGalleryEntries($product);
            $this->productRepository->save($product);
        } catch (Throwable $e) {
            $this->imageDownloadLogger->warning("Error while saving product [{$product->getSku()}]: {$e->getMessage()}");
        }

        return $wasFirstImageDeleted;
    }

    /**
     * @param array $incomingProductData
     * @param array $imageUpdateData
     * @param array $finalProduct
     *
     * @return array
     * @throws ImageDownloadException
     * @throws AlreadyExistsException
     */
    public function prepareReimportableImages(array $incomingProductData, array $imageUpdateData, array $finalProduct): array
    {
        $finalProduct = $this->imageHelper->parseMediaGalleryData($incomingProductData, $finalProduct);
        $finalProduct['images_to_update'] = $imageUpdateData;

        if (!empty($imageUpdateData['currentFirstImageName']) && $imageUpdateData['firstImageIsMissing'] === false){
            unset($finalProduct['first_image']);
        }

        if (!empty($finalProduct['other_images']) || !empty($finalProduct['images_to_update']['imagesToReimport'])) {
            $finalProduct = $this->processProductImages($finalProduct, self::IMAGE_REIMPORT, $imageUpdateData['firstImageIsMissing']);
        }

        return $finalProduct;
    }

    private function removeImageFromModuleDB(ProductInterface $product, string $imageName): void
    {
        $imageName = pathinfo(basename($imageName), PATHINFO_FILENAME);
        $this->imageCollectionFactory->create()
            ->addFieldToFilter('name', ['like' => '%' . $imageName . '%'])
            ->addFieldToFilter('product_sku', ['eq' => $product->getSku()])
            ->getLastItem()
            ?->delete();
    }

    /**
     * Retrieves all Wise import image entries for a given product SKU.
     *
     * @param string $sku The product SKU to filter images by.
     *
     * @return array
     */
    private function getAllWiseImportImageNamesBySku(string $sku): array
    {
        return $this->imageHelper
            ->getModuleImportImagesBySku($sku)
            ->getColumnValues('name');
    }

    private function removeImageFromMediaGallery(ProductInterface $product, string $imageName): void
    {
        $connection = $this->resourceConnection->getConnection();
        $mediaGalleryTable = $connection->getTableName('catalog_product_entity_media_gallery');
        $valueToEntityTable = $connection->getTableName('catalog_product_entity_media_gallery_value_to_entity');

        $mediaId = $connection->fetchOne(
            "SELECT value_id FROM $mediaGalleryTable WHERE value = ?", [$imageName]
        );

        if ($mediaId) {
            $connection->delete($valueToEntityTable, [
                'value_id = ?' => $mediaId,
                'entity_id = ?' => $product->getId()
            ]);

            $connection->delete(
                $connection->getTableName('catalog_product_entity_media_gallery_value'),
                ['value_id = ?' => $mediaId]
            );

            $count = $connection->fetchOne(
                "SELECT COUNT(*) FROM $valueToEntityTable WHERE value_id = ?", [$mediaId]
            );
            if ((int)$count === 0) {
                $connection->delete($mediaGalleryTable, ['value_id = ?' => $mediaId]);
            }
        }
    }

    private function removeImageFromDatabases(ProductInterface $product, string $imageName): void
    {
        $this->removeImageFromModuleDB($product, $imageName);
        $this->removeImageFromMediaGallery($product, $imageName);
    }

    /**
     * Filters out invalid (non-existent) media gallery entries from a product.
     *
     * This method iterates over the product’s media gallery entries and checks
     * whether the referenced image files actually exist in the Magento
     * `catalog/product` media directory. Any entries pointing to missing files
     * are removed.
     *
     * Example use case:
     * - Prevents broken image references after manual file deletions.
     * - Ensures that only valid images are displayed on frontend or exported.
     *
     * @param Product $product The product whose media gallery entries will be validated.
     *
     * @return Product The same product instance with invalid gallery entries removed.
     * @throws LocalizedException
     */
    private function filterOutInvalidGalleryEntries(Product $product): Product
    {
        $validEntries = array_filter(
            $product->getMediaGalleryEntries(),
            [$this, 'isValidGalleryEntry']
        );
        $product->setMediaGalleryEntries(array_values($validEntries));
        return $product;
    }

    public function resetAllRolesToImportedImages(): void
    {
        $this->imageHelper->setAreaCodeForApp();
        $pageSize = 100;
        $currentPage = 1;

        //TD_Baltic
        $skus = ['1438817', '1407337', '1438863', '1283462'];

        do {
            $searchCriteriaBuilder = $this->searchCriteriaBuilderFactory->create();
            $searchCriteria = $searchCriteriaBuilder
                ->addFilter('type_id', ['simple', 'configurable'], 'in')
                ->addFilter('sku', $skus, 'in') //TODO remove after testing
                ->addFilter('wise_xml_updated_at', null, 'notnull') // field IS NOT NULL
                ->setPageSize($pageSize)
                ->setCurrentPage($currentPage)
                ->create();

            $productList = $this->productRepository->getList($searchCriteria);
            $products = $productList->getItems();

            foreach ($products as $product) {
                $images = $product->getMediaGalleryImages();

                if ($images && count($images)) {
                    $firstImage = $images->getFirstItem()->getFile();

                    //1. Fix roles in default (global/admin) store view first (store_id = 0)
                    try {
                        $defaultProduct = $this->productRepository->getById($product->getId(), false, self::ADMIN_STORE_ID);
                        $changedDefault = false;

                        if (!$defaultProduct->getImage() || $defaultProduct->getImage() === 'no_selection') {
                            $defaultProduct->setImage($firstImage);
                            $changedDefault = true;
                        }
                        if (!$defaultProduct->getSmallImage() || $defaultProduct->getSmallImage() === 'no_selection') {
                            $defaultProduct->setSmallImage($firstImage);
                            $changedDefault = true;
                        }
                        if (!$defaultProduct->getThumbnail() || $defaultProduct->getThumbnail() === 'no_selection') {
                            $defaultProduct->setThumbnail($firstImage);
                            $changedDefault = true;
                        }

                        if ($changedDefault) {
                            $this->productRepository->save($defaultProduct);
                            $this->importLogger->info("- Updating main image roles [{$product->getSku()}] in default store (admin/global view)");
                        }

                    } catch (\Exception $e) {
                        $error = sprintf('Failed to update DEFAULT VIEW for product %s: %s',$product->getSku(), $e->getMessage());
                        $this->importLogger->error($error);
                    }

                    $this->imageHelper->deleteMainProductImageOverrides($product->getId());
                }
            }
            $this->importLogger->info(
                "Processed products " . ($currentPage * $pageSize) . ' out of ' . $productList->getTotalCount() . ' product images.'
            );
            $currentPage++;
        } while ($currentPage <= $productList->getTotalCount() / $pageSize);
    }

    private function isValidGalleryEntry($entry): bool
    {
        $file = $entry->getFile();
        $fullPath = $this->mediaDirectory->getAbsolutePath('catalog/product' . $file);
        return file_exists($fullPath);
    }

    private function setFirstExistingImageAsFrontImage(Product $product): void
    {
        $this->imageHelper->setAreaCodeForApp();
        $images = $product->getMediaGalleryImages();
        if (!$images || !$images->getSize()) {
            return;
        }
        $file = $images->getFirstItem()->getFile();

        $product->setStoreId(self::ADMIN_STORE_ID);

        $this->galleryProcessor->setMediaAttribute($product, 'image', $file);
        $this->galleryProcessor->setMediaAttribute($product, 'small_image', $file);
        $this->galleryProcessor->setMediaAttribute($product, 'thumbnail', $file);

        $this->productRepository->save($product);

        $this->imageHelper->deleteMainProductImageOverrides($product->getId());

    }

    /**
     * @param Product $product
     * @param mixed   $fullCurrentImagePath
     *
     * @return void
     */
    public function deleteImageFromAllDatabases(Product $product, mixed $fullCurrentImagePath): void
    {
        $sku = $product->getSku();
        // Normalize relative path like "/H/h/Hh...foo_29.png" -> "H/h/Hh...foo_29.png"
        $relPath = ltrim((string)$fullCurrentImagePath, '/');

        $dirRel    = dirname($relPath);         // e.g. "H/h"
        $imgFile   = basename($relPath);        // e.g. "Hh...foo_29.png"
        $pathInfo  = pathinfo($imgFile);
        $extension = strtolower($pathInfo['extension'] ?? '');

        // Absolute media dir for this dispersion
        $absDir = $this->mediaDirectory->getAbsolutePath('catalog/product/' . $dirRel);

        // Stem - name without the trailing suffix (..._29.png)
        $stem = $this->imageHelper->extractRealImageFileStem($imgFile, $absDir);

        // Build a strict matcher: stem.png OR stem_123.png
        $pattern = '/^' . preg_quote($stem, '/') . '(?:_\d+)?\.' . preg_quote($extension, '/') . '$/i';
        $files = @scandir($absDir) ?: [];

        foreach ($files as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (!preg_match($pattern, $entry)) {
                continue; // different file
            }

            $relative = $dirRel . '/' . $entry;

            try {
                $this->galleryProcessor->removeImage($product, $entry);
                $this->removeImageFromDatabases($product, '/' . $relative);
            } catch (Throwable $t) {
                $this->imageDeleteLogger->warning('Failed to clean DB/gallery for image ' . $relative . ': ' . $t->getMessage());
            }

            // Delete file from disk
            $absPath = $absDir . '/' . $entry;
            try {
                if ($this->mediaDirectory->isExist('catalog/product/' . $relative)) {
                    $this->mediaDirectory->delete('catalog/product/' . $relative);
                } elseif (file_exists($absPath)) {
                    @unlink($absPath);
                }
                $this->imageDeleteLogger->info("Deleted image file [SKU: $sku]: $relative");
            } catch (Throwable $t) {
                $this->imageDeleteLogger->warning("Failed to delete image file [SKU: $sku]" . $relative . ': ' . $t->getMessage());
            }
        }
    }

    /**
     * Synchronize Wise import images for a product.
     *
     * Takes the list of incoming media (from supplier feed) and normalizes
     * their names. Then compares them against images currently stored in the
     * Wise import table. Any images present in the table but missing from the
     * incoming list are removed.
     *
     * @param ProductInterface $product       The product whose images are being synced.
     * @param string[]         $incomingMedia List of image paths/names from the incoming feed.
     *
     * @return void
     */
    private function pruneOutdatedModuleImportImages(ProductInterface $product, array $incomingMedia): void
    {
        foreach ($incomingMedia as $key => $image) {
            $incomingMedia[$key] = $this->imageHelper->prepareIncomingImageInnerName($image, $product->getSku());
        }
        $currentMediaInModule = $this->getAllWiseImportImageNamesBySku($product->getSku());

        foreach ($currentMediaInModule as $image) {
            if (!in_array($image, $incomingMedia, true)) {
                $this->removeImageFromModuleDB($product, $image);
            }
        }
    }

    /**
     * @param Product     $product
     * @param string|null $currentFrontImageNoExtension
     * @param array       $imagesToRemoveNoExtension
     * @param string|null $frontImage
     *
     * @return array
     */
    public function removeFirstImage(Product $product, ?string $currentFrontImageNoExtension, array $imagesToRemoveNoExtension, ?string $frontImage ): array
    {
        $wasFirstImageDeleted = false;
        try {
            if ($currentFrontImageNoExtension !== null && in_array($currentFrontImageNoExtension, $imagesToRemoveNoExtension, true)) {
                $wasFirstImageDeleted = $this->imageHelper->wasFirstImageRemoved($currentFrontImageNoExtension, $product);
                if ($wasFirstImageDeleted) {
                    $this->imageHelper->unsetImageRoles($product, $currentFrontImageNoExtension);
                }
                $this->deleteImageFromAllDatabases($product, $frontImage);
                unset($imagesToRemoveNoExtension[array_search($currentFrontImageNoExtension, $imagesToRemoveNoExtension, true)]);
            }
        } catch (Throwable $e) {
            $this->imageDeleteLogger->warning("Error while removing front image for SKU {$product->getSku()}: {$e->getMessage()}");
        }

        return [$wasFirstImageDeleted, $imagesToRemoveNoExtension];
    }

    /**
     * @param Product $product
     * @param array   $imagesToRemoveNoExtension
     * @param array   $currentImagesPaths
     *
     * @return void
     */
    public function removeOtherImages( Product $product, array $imagesToRemoveNoExtension, array $currentImagesPaths): void
    {
        try {
            if (!empty($imagesToRemoveNoExtension)) {
                foreach ($currentImagesPaths as $fullCurrentImagePath) {
                    $fullCurrentImageNameNoExtension = $this->imageHelper->getLowerCaseBaseFilePath($fullCurrentImagePath);
                    if (in_array($fullCurrentImageNameNoExtension, $imagesToRemoveNoExtension, true)) {
                        $this->deleteImageFromAllDatabases($product, $fullCurrentImagePath);
                    }
                }
            }
        } catch (Throwable $e) {
            $this->imageDeleteLogger->warning("Error while removing images for SKU {$product->getSku()}: {$e->getMessage()}");
        }
    }
}