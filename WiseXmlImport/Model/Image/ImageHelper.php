<?php

namespace CreationLabs\WiseXmlImport\Model\Image;

use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Model\Image;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Image\Collection;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Image\CollectionFactory;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\State;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;

class ImageHelper {
    public function __construct(
        private readonly DirectoryList $directoryList,
        private readonly ConfigInterface $config,
        private readonly CollectionFactory $imageCollectionFactory,
        private readonly ImageNameManager $imageNameManager,
        private readonly State $appState,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ResourceConnection $resourceConnection,
        private readonly Filesystem $filesystem,
    ) {}

    public function setAreaCodeForApp():void
    {
        try {
            $this->appState->getAreaCode();
        } catch (LocalizedException $e) {
            $this->appState->setAreaCode('adminhtml');
        }
    }

    /**
     * @throws FileSystemException
     */
    public function buildImagePath(string $imageNameForSaving): string
    {
        return implode(DIRECTORY_SEPARATOR, [
            $this->directoryList->getPath('pub'),
            'media',
            'import',
            $imageNameForSaving
        ]);
    }

    /**
     * Hashes an incoming image name using SKU to produce Magento's internal format.
     *
     * @param string $imageName Incoming image name
     * @param string $sku Product SKU
     * @return string Hashed image name with extension
     */
    public function prepareIncomingImageInnerName(string $imageName, string $sku): string
    {
        return $this->imageNameManager->nameHash($sku, $imageName);
    }

    /**
     * Normalizes a current stored image path into its base name without extension.
     *
     * @param string $imageName Full image path or URL
     *
     * @return array|string Base image name without extension
     */
    public function prepareCurrentImageName(string $imageName): array|string
    {
        $preparedName = basename(parse_url($imageName, PHP_URL_PATH));
        return pathinfo($preparedName,PATHINFO_FILENAME);
    }

    /**
     * Returns the normalized inner image name without extension.
     * - "current": an already stored (hashed) image name in Magento.
     * - "incoming": a new image name coming from import, converted into Magento's hashed format.
     *
     * @param string $imageName Original or stored image name
     * @param string $type Either 'current' (stored) or 'incoming' (from import)
     * @param string $sku Product SKU (used for hashing incoming images)
     * @return string Normalized image name without extension
     */
    public function getPreparedInnerNameWithoutExtension(string $imageName, string $type, string $sku):string
    {
        if($type === 'current'){
            return $this->prepareCurrentImageName($imageName);
        }
        //if $type === incoming
        return pathinfo($this->prepareIncomingImageInnerName($imageName, $sku),PATHINFO_FILENAME);
    }

    public function prepareRawImportableImages($fileNames, $fileDates): array
    {
        $rawImportImageNames = explode(';', $fileNames ?? '');
        $rawImportImageDates = explode(';', $fileDates ?? '');
        return array_combine($rawImportImageNames, $rawImportImageDates) ?: [];
    }


    /**
     * Get API Url for downloading images
     *
     * @param string $fileName
     *
     * @return string|null
     * @author CreationLabs
     */
    public function getImageCallUrl(string $fileName): ?string
    {
        $apiAccessToken = $this->config->getApiAccessToken();
        if ($apiAccessToken && $fileName && $apiUrl = rtrim($this->config->getApiUrl(), '/')) {
            return sprintf('%s/media/%s?_format=file&access_token=%s', $apiUrl, $fileName, $apiAccessToken);
        }

        return null;
    }

    public function getCurrentProductImagesNames(ProductInterface $product, string $pathFormat = 'full'): array
    {
        $currentImages = [];
        foreach ($product->getMediaGalleryImages() as $image) {
            $currentImages[] = $pathFormat === 'base' ? basename($image->getFile()) : $image->getFile();
        }
        return $currentImages;
    }

    /**
     * @return array{imagesToRecheckByDate: array, imagesToRemove: array, imagesToReimport: array, firstImageIsMissing: bool}
     */
    public function separateImagesForUpdate(ProductInterface $product, array $incomingProductData): array
    {
        $currentImagesNames = $this->getCurrentProductImagesNames($product, 'base');
        $currentImagesNameMap = $this->prepareImageNameMap($currentImagesNames, $product, 'current');

        $rawIncomingImages = $this->prepareRawImportableImages($incomingProductData['media_gallery/filename'], $incomingProductData['media_gallery/added_at']);
        $incomingImagesNameMap = $this->prepareImageNameMap($rawIncomingImages, $product, 'incoming');

        $firstImageIsMissing = empty($currentImagesNames) || !$this->hasProductFirstImage($product);
        [$imagesToReimport, $firstImageIsMissing] = $this->findImagesThatHasToBeReimported($incomingImagesNameMap, $currentImagesNameMap, $firstImageIsMissing);

        $imagesToRemove = $this->findImagesThatHasToBeRemoved($currentImagesNameMap, $incomingImagesNameMap);

        return [
            'imagesToRemove' => $imagesToRemove,
            'imagesToReimport' => $imagesToReimport,
            'firstImageIsMissing' => $firstImageIsMissing,
            'currentFirstImageName' => $this->getFrontImage($product),
        ];
    }

    private function imagePathMatchesBasenameNoExt(?string $imagePath, string $expectedBasenameNoExt): bool
    {
        if (!$imagePath) {
            return false;
        }
        $filename = $this->getLowerCaseBaseFilePath($imagePath);
        return $expectedBasenameNoExt === $filename;
    }

    public function unsetImageRoles(Product $product, string $imageFileNoExtension): Product
    {
        if ($this->imagePathMatchesBasenameNoExt($product->getImage(), $imageFileNoExtension)) {
            $product->setImage(null);
        }

        if ($this->imagePathMatchesBasenameNoExt($product->getSmallImage(), $imageFileNoExtension)) {
            $product->setSmallImage(null);
        }

        if ($this->imagePathMatchesBasenameNoExt($product->getThumbnail(), $imageFileNoExtension)) {
            $product->setThumbnail(null);
        }

        $this->productRepository->save($product);

        $this->deleteMainProductImageOverrides($product->getId());

        return $product;
    }

    public function deleteMainProductImageOverrides(int $productId): void
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->delete(
            'catalog_product_entity_varchar',
            [
                'entity_id = ?' => $productId,
                'attribute_id IN (?)' => $this->getImageAttributeIds($connection),
                'store_id > 0',
            ]
        );
    }

    private function getImageAttributeIds($connection): array
    {
        $attributeCodes =[
            'image',
            'small_image',
            'thumbnail',
            'swatch_image',
            'hover_image',
        ];

        $select = $connection->select()
            ->from('eav_attribute', ['attribute_id'])
            ->where('entity_type_id = ?', 4) // 4 = catalog_product
            ->where('attribute_code IN (?)', $attributeCodes);

        return $connection->fetchCol($select);
    }


    public function hasProductFirstImage(Product $product): bool
    {
        $mediaDir = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);

        $hasImage = $product->getImage() && $product->getImage() !== 'no_selection';
        $hasSmallImage = $product->getSmallImage() && $product->getSmallImage() !== 'no_selection';
        $hasThumbnail = $product->getThumbnail() && $product->getThumbnail() !== 'no_selection';

        if (($hasImage && $hasSmallImage && $hasThumbnail) === true){
            $img = ltrim($product->getImage(), '/');
            $relative = 'catalog/product/' . $img;

            if ($mediaDir->isExist($relative) && $mediaDir->isFile($relative)) {
                return true;
            }
        }

        return false;
    }

    public function wasFirstImageRemoved(string $imageFileNoExtension, Product $product): bool
    {
        $mainImage = $product->getImage();

        if (!$mainImage) {
            return false;
        }

        $mainImageName = $this->getLowerCaseBaseFilePath($mainImage);

        return $imageFileNoExtension === $mainImageName;
    }

    /**
     * @param array $incomingProductData
     * @param array $productDataOut
     *
     * @return array
     */
    public function parseMediaGalleryData(array $incomingProductData, array $productDataOut): array
    {
        $imagesNames = array_values(array_filter(array_map('trim', explode(';', $incomingProductData['media_gallery/filename'] ?? ''))));
        $imagesDates = array_values(array_filter(array_map('trim', explode(';', $incomingProductData['media_gallery/added_at'] ?? ''))));

        unset($productDataOut['media_gallery/filename'], $productDataOut['media_gallery/added_at']);

        // Prepare first image (if exists)
        $firstImage = [];
        if (!empty($imagesNames[0])) {
            $firstImage = [
                'name' => $imagesNames[0],
                'date' => $imagesDates[0] ?? ''
            ];
        }

        // Prepare other images
        $otherNames = array_slice($imagesNames, 1);
        $otherDates = array_slice($imagesDates, 1);
        $otherImages = array_combine($otherNames, $otherDates) ?: [];

        $productDataOut['first_image'] = $firstImage;
        $productDataOut['other_images'] = $otherImages;

        return $productDataOut;
    }

    /**
     * @param Product $product
     *
     * @return string|null
     */
    public function getFrontImage(Product $product) : ?string
    {
        $frontImage = false;
        $methods = [
            'getImage',
            'getSmallImage',
            'getThumbnail',
            'getSwatchImage',
            'getHoverImage'
        ];

        foreach (
            $methods as $method
        ) {
            if (method_exists($product, $method)) {
                $value = $product->$method();
                if ($value && $value !== 'no_selection') {
                    $frontImage = $value;
                    break;
                }
            }
        }

        return $frontImage;
    }

    private function prepareImageNameMap(array $images, ProductInterface $product, string $type): array
    {
        $sku = $product->getSku();
        $imageNameMap = [];

        if ($type === 'current') {
            $firstProductImageName = $this->getPreparedInnerNameWithoutExtension($this->getFrontImage($product), $type, $sku);
        }

        foreach ($images as $key => $value) {

            if ($type === 'incoming') {
                $image = $key;
                $date = $value;
            }else{
                $image = $value;
            }

            $baseImageName = $this->getPreparedInnerNameWithoutExtension($image, $type, $sku);
            $imageInModuleDB = $this->getModuleTableImageEntry($sku, $baseImageName);

            $map = [];
            $map['original'] = $image;

            if ($type === 'incoming') {
                $map['hashed'] = $baseImageName;
                $map['incomingDate'] = $date;
            }else{
                $map['base'] = $baseImageName;
                $map['nameInWiseDB'] = $imageInModuleDB['name'] ?? null;
                $map['dateInModuleDB'] = $imageInModuleDB['date'] ?? null;
                $map['isFirstImage'] = $this->isNameAlike($firstProductImageName, $baseImageName);
            }

            $imageNameMap[] = $map;
        }
        return $imageNameMap;
    }

    private function getModuleTableImageEntry(string $sku, string $baseCurrentImageName): ?array
    {
        $collection = $this->getModuleImportImagesBySku($sku);

        foreach ($collection as $imageEntry) {
            $imageName = $imageEntry->getData('name');
            $imageDate = $imageEntry->getData('added_at');
            $baseImageName = strtolower(pathinfo($imageName, PATHINFO_FILENAME));
            if ($this->isNameAlike($baseCurrentImageName, $baseImageName)) {
                return ['name' => $imageName, 'date' => $imageDate];
            }
        }

        return null;
    }

    /**
     * Checks if images are alike, they may differ only in suffixes like "_1", "_2" etc."
     * @param string $name1
     * @param string $name2
     *
     * @return bool
     */
    public function isNameAlike(string $name1, string $name2): bool
    {
        return str_starts_with($name1, $name2) || str_starts_with($name2, $name1);
    }

    private function getCurrentExistingImage(mixed $incomingImage, array $currentImagesNameMap) {
        foreach ($currentImagesNameMap as $currentImage) {
            if ($this->isNameAlike($incomingImage['hashed'], $currentImage['base'])) {
                return  $currentImage;
            }
        }
        return null;
    }

    /**
     * @param array $currentImagesNameMap
     * @param array $incomingImagesNameMap
     *
     * @return array
     */
    public function findImagesThatHasToBeRemoved(array $currentImagesNameMap, array $incomingImagesNameMap): array
    {
        $imagesToRemove = [];
        foreach ($currentImagesNameMap as $currentImage) {
            $found = false;
            foreach ($incomingImagesNameMap as $incomingImage) {
                if ($this->isNameAlike($incomingImage['hashed'], $currentImage['base'])) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $imagesToRemove[] = $currentImage['original'];
            }
        }

        return $imagesToRemove;
    }

    /**
     * @param array $incomingImagesNameMap
     * @param array $currentImagesNameMap
     * @param bool  $firstImageIsMissing
     *
     * @return array
    */
    public function findImagesThatHasToBeReimported(array $incomingImagesNameMap, array $currentImagesNameMap, bool $firstImageIsMissing): array
    {
        $imagesToReimport = [];

        foreach ($incomingImagesNameMap as $incomingImage) {
            $currentExistingImage = $this->getCurrentExistingImage($incomingImage, $currentImagesNameMap);
            if ($currentExistingImage) {
                if ($currentExistingImage['dateInModuleDB'] !== $incomingImage['incomingDate']) {
                    $imagesToReimport[$incomingImage['original']] = $incomingImage['incomingDate'];
                    if ($currentExistingImage['isFirstImage']) { //date changed for first image
                        $firstImageIsMissing = true;
                    }
                }
            } else {
                $imagesToReimport[$incomingImage['original']] = $incomingImage['incomingDate'];
            }
        }

        if ($firstImageIsMissing && empty($imagesToReimport) && !empty($incomingImagesNameMap)) {
            $imagesToReimport[$incomingImagesNameMap[0]['original']] = $incomingImagesNameMap[0]['incomingDate'];
        }

        return [$imagesToReimport, $firstImageIsMissing];
    }

    /**
     * Retrieves a WiseImportImage model based on image name and product SKU.
     *
     * Attempts to find a matching image record using both the image name and product SKU.
     *
     * @param string $imageName The name of the image to look up.
     * @param string $sku       The SKU of the product associated with the image.
     *
     * @return Image            Returns an instance of the image model. If no matching record is found,
     *                          an empty model instance is returned (i.e., getId() will return null).
     */
    public function getWiseImportImage(string $imageName, string $sku): Image
    {
        return $this->imageCollectionFactory->create()
            ->addFieldToFilter('name', ['like' => '%' . $imageName . '%'])
            ->addFieldToFilter('product_sku', ['eq' => $sku])
            ->getLastItem();
    }

    public function getModuleImportImagesBySku(string $sku): Collection
    {
        return $this->imageCollectionFactory->create()->addFieldToFilter('product_sku', $sku);
    }

    /**
     * @param string $file
     * @param string $absDir
     *
     * @return string
     */
    public function extractRealImageFileStem(string $file, string $absDir):string
    {
        $pi   = pathinfo($file);
        $ext  = strtolower($pi['extension'] ?? '');
        $name = $pi['filename'] ?? '';

        // Build both candidates
        $stemCandidate = preg_replace('/_\d+$/', '', $name);

        // Check if stemCandidate.ext exists in the folder
        $absStem = $absDir . '/' . $stemCandidate . '.' . $ext;

        if (file_exists($absStem)) {
            // This really is a Magento suffix case → use the stem
            return $stemCandidate;
        }

        // Treat the full name as the stem (real underscore-digits in name)
        return $name;
    }

    public function getLowerCaseBaseFilePath(string $path): string
    {
        return strtolower(pathinfo(basename($path), PATHINFO_FILENAME));
    }

}