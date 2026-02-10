<?php

namespace CreationLabs\WiseXmlImport\Model\Image;


use CreationLabs\WiseXmlImport\Model\ResourceModel\Image\CollectionFactory;
use CreationLabs\WiseXmlImport\Model\Product\ProductManager;
use Magento\Framework\Exception\NoSuchEntityException;

class ImageChecker {

    public function __construct(
        private readonly CollectionFactory $imageCollectionFactory,
        private readonly ProductManager $productManager,
        private readonly ImageHelper $imageHelper
    ) {}

    /**
     * Determines whether an image must be downloaded for a product.
     *
     * The method returns true if:
     * - The product is missing its first image (e.g., a previous import may have failed:
     *   the image entry exists in the DB, but the product was never imported).
     * - No record exists in the `creationlabs_wisexmlimport_images` table
     *   matching the given image name, product SKU, and added_at date.
     *
     * @param string $imageName               The name of the image file.
     * @param string $imageDate               The expected added_at date of the image.
     * @param string $sku                     The product SKU.
     * @param bool   $isThisMissingFirstImage Flag indicating if the product has no first image,
     *                                        even if an entry already exists in the DB.
     *
     * @return bool True if the image should be downloaded, otherwise false.
     */
    public function mustThisImageBeDownloaded(string $imageName, string $imageDate, string $sku, bool $isThisMissingFirstImage):bool
    {
        $wiseImportImage = $this->imageCollectionFactory->create()
            ->addFieldToFilter('name', ['eq' => $imageName])
            ->addFieldToFilter('product_sku', ['eq' => $sku])
            ->addFieldToFilter('added_at', ['eq' => $imageDate])
            ->getLastItem();

        return $isThisMissingFirstImage || !$wiseImportImage->getId();
    }

    public function doesImageNeedsToBeAttachedToProduct($product, string $filePath): bool
    {
        $targetFileName = strtolower(basename($filePath));
        $targetFileNameWithoutExtension = pathinfo($targetFileName, PATHINFO_FILENAME);

        $mediaGalleryFiles = array_map(
            static fn($entry) => strtolower(basename($entry->getFile())),
            $product->getMediaGalleryEntries() ?? []
        );

        foreach ($mediaGalleryFiles as $existingFile) {

            // If the original name is part of a renamed one, like _1, _1_1 etc.
            //  When an image is downloaded in pub/media/import and then copied and attached to the product, its name is changed to "name_1.jpg"
            if ((str_contains($existingFile, $targetFileNameWithoutExtension))) {
                return false; // A version of this file already exists
            }
        }

        return true;
    }

    public function getImagesThatNeedToBeDownloaded(string $sku, array $images): array
    {
        // Step 1: Sanitize image names
        $sanitizedNames = [];
        foreach ($images as $name => $date) {
            $sanitized = $this->imageHelper->prepareIncomingImageInnerName($name, $sku);
            $sanitizedNames[$sanitized] = ['original' => $name, 'date' => $date];
        }

        // Step 2: Check if product exists early
        try {
            $product = $this->productManager->getProduct($sku);
        } catch (NoSuchEntityException $e) {
            // Product does not exist — assume all need to be downloaded
            return array_column($sanitizedNames, 'date', 'original');
        }

        // Step 3: Fetch existing images from DB in bulk
        $imageCollection = $this->imageCollectionFactory->create();
        $imageCollection->addFieldToFilter('name', ['in' => array_keys($sanitizedNames)]);
        $imagesInDb = [];
        foreach ($imageCollection as $item) {
            $imagesInDb[$item->getName()] = $item;
        }

        // Step 4: Gather existing attached image filenames (without extension)
        $existingImageFilesAtProduct = [];
        $mediaGalleryEntries = $product->getMediaGalleryEntries() ?? [];

        foreach ($mediaGalleryEntries as $entry) {
            $file = $entry->getFile();
            if ($file) {
                $existingImageFilesAtProduct[] = $this->imageHelper->getLowerCaseBaseFilePath($file);
            }
        }

        // Step 5: Determine which images need downloading
        $neededImages = [];
        foreach ($sanitizedNames as $sanitizedName => $info) {
            $originalName = $info['original'];
            $imageDate = $info['date'];
            $wiseImage = $imagesInDb[$sanitizedName] ?? null;

            $needsDownload = false;

            // If image not in DB
            if (!$wiseImage) {
                $needsDownload = true;
            } else {
                // Date mismatch
                if ($imageDate && $wiseImage->getAddedAt() !== $imageDate) {
                    $needsDownload = true;
                }
                // Missing in product gallery
                $destinationFile = $this->imageHelper->buildImagePath($wiseImage->getName());
                if ($this->imageIsMissingFromProduct($destinationFile, $existingImageFilesAtProduct)) {
                    $needsDownload = true;
                }
            }

            if ($needsDownload) {
                $neededImages[$originalName] = $imageDate;
            }
        }

        return $neededImages;
    }

    private function imageIsMissingFromProduct(string $filePath, array $existingImageFilesAtProduct): bool
    {
        $targetFileName = strtolower(basename($filePath));
        $targetNameWithoutExt = pathinfo($targetFileName, PATHINFO_FILENAME);

        foreach ($existingImageFilesAtProduct as $existingName) {
            if (str_contains($existingName, $targetNameWithoutExt)) {
                return false; // Similar name already exists
            }
        }

        return true;
    }
}