<?php

namespace CreationLabs\WiseXmlImport\Model\Product;

use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use CreationLabs\WiseXmlImport\Api\ImportInterface;
use CreationLabs\WiseXmlImport\Api\ProductAttributeInterface;
use CreationLabs\WiseXmlImport\Exception\ImageDownloadException;
use CreationLabs\WiseXmlImport\Model\Image\ImageHelper;
use CreationLabs\WiseXmlImport\Model\Image\ImageManager;
use CreationLabs\WiseXmlImport\Model\Import\ImportHelper;
use Exception;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;
use Magento\InventoryApi\Api\Data\SourceItemInterface as SourceItem;
use Throwable;

class ProductPreparer {

    private string $currentImportGroup = '';
    private array $attributeImportFailures = [];
    private array $categoryImportFailures = [];
    private array $skippedProductSkus = [];

    /** SKU => reason, for the products skipped while preparing (listed in the import task message) */
    private array $skippedProductReasons = [];
    public array $currentBatchImportedProducts = [];
    private array $disableSkusImmediately = [];

    public function __construct(
        private readonly ProfileInterface $profile,
        private readonly ImportHelper $importHelper,
        private readonly LoggerInterface $importLogger,
        private readonly LoggerInterface $productDataLogger,
        private readonly DateTime $date,
        private readonly ImageManager $imageManager,
        private readonly ImageHelper $imageHelper,
        private readonly ConfigInterface $config,
        private readonly ProductManager $productManager
    )
    {}

    public function setCategoryImportFailures(array $categoriesImportFailures): void
    {
        $this->categoryImportFailures = $categoriesImportFailures;
    }

    public function setAttributeImportFailures(array $attributeImportFailures): void
    {
        $this->attributeImportFailures = $attributeImportFailures;
    }

    /**
     * @return array<string, string> SKU => reason
     */
    public function getSkippedProductReasons(): array
    {
        return $this->skippedProductReasons;
    }

    public function getSkippedProductSkusCount(): int
    {
        return count($this->skippedProductSkus);
    }

    public function prepareSourceFilesList($splitFileList, $creationModes): array
    {
        $currentImportMode = $this->profile->getImportMode();

        $updateFiles = $splitFileList['update'] ?? [];
        $createFiles = [];

        if (in_array($currentImportMode, $creationModes, true)) {
            $createFiles = $splitFileList['create'] ?? [];
        }

        // Always return update files first, then create files
        return array_merge($updateFiles, $createFiles);
    }

    /**
     * @param array  $incomingProductData
     * @param string $currentImportGroup
     *
     * @return array|null
     * @throws ImageDownloadException
     * @throws NoSuchEntityException
     */
    public function prepareProductData(array $incomingProductData, string $currentImportGroup) :?array
    {
        if ($this->validateProduct($incomingProductData, $currentImportGroup) === false) {
            return null;
        }

        if ($incomingProductData['product_type'] === 'configurable'){
            $incomingProductData = $this->removeMissingChildrenFromParentProductData($incomingProductData);
        }

        $preparedProductData = [];

        switch ($currentImportGroup) {
            case ImportInterface::IMPORT_GROUP_CREATE:
                $preparedProductData = $this->prepareProductForCreating($incomingProductData, $currentImportGroup);
                break;
            case ImportInterface::IMPORT_GROUP_UPDATE:
                $preparedProductData = $this->prepareProductForUpdating($incomingProductData, $currentImportGroup);
                break;
        }

        if (empty($preparedProductData)) {
            return null;
        }

        if ($this->config->isLogProductData()) {
            $this->productDataLogger->info(print_r($preparedProductData, true));
        }
        return $preparedProductData;
    }

    /**
     * @param array  $incomingProductData
     * @param string $currentImportGroup
     *
     * @return array|null
     */
    public function prepareProductForCreating(array $incomingProductData, string $currentImportGroup): ?array
    {
        $this->currentImportGroup = $currentImportGroup;
        $finalProduct = [];

        $this->injectWebsiteCode($incomingProductData, $finalProduct);

        $finalProduct = $this->prepareProductUrlKey($incomingProductData, $finalProduct); // this may return null
        if ($finalProduct === null) {
            return null;
        }

        $finalProduct[ProductAttributeInterface::UPDATED_AT] = $this->date->gmtDate();
        $finalProduct['status'] = $this->profile->getIsAutoEnableProducts() ? ImportInterface::PRODUCT_STATUS_ENABLED : ImportInterface::PRODUCT_STATUS_DISABLED;

        foreach ($incomingProductData as $key => $value) {
            if ($key === 'price' && str_contains($value, ';')) {
                $value = $this->importHelper->prepareSinglePrice($value);
            }
            $finalProduct[$key] = $value;
        }

        $finalProduct = $this->prepareProductImages($incomingProductData, $finalProduct);

        if (!empty($finalProduct)) {
            $finalProduct = $this->prepareAdditionalAttributes($finalProduct);
            $finalProduct = $this->prepareAdditionalCustomAttributes($finalProduct);
        }

        if (empty($finalProduct)) {
            $this->skippedProductSkus[] = $incomingProductData[ImportInterface::SKU_FIELD];
            $this->rememberSkipReason($incomingProductData, 'product data could not be prepared (see the import log)');
            return null;
        }

        return $finalProduct;
    }

    /**
     * @throws NoSuchEntityException|ImageDownloadException
     */
    public function prepareProductForUpdating(array $incomingProductData, string $currentImportGroup): ?array
    {
        $this->currentImportGroup = $currentImportGroup;
        $importMode = $this->profile->getImportMode();

        $attributesToUpdate = $this->getAttributesToUpdate($incomingProductData);
        $needToUpdateMedia = $this->getMediaUpdateNeed($attributesToUpdate, $incomingProductData);
        $needToUpdateAdditionalAttributes = $this->getAdditionalAttributesUpdateNeed($attributesToUpdate);
        $needToUpdateAdditionalCustomAttributes = $this->getAdditionalCustomAttributesUpdateNeed($attributesToUpdate);

        $finalProduct = [];

        $finalProduct[ProductAttributeInterface::UPDATED_AT] = $this->date->gmtDate();

        $finalProduct['status'] = $this->profile->getIsAutoEnableProducts() ?
            ImportInterface::PRODUCT_STATUS_ENABLED : ImportInterface::PRODUCT_STATUS_DISABLED;

        if ($importMode === ImportInterface::MODE_CREATE_AND_UPDATE_ALL) {
            foreach ($incomingProductData as $key => $value) {
                if ($key === 'price' && str_contains($value, ';')) {
                    $value = $this->importHelper->prepareSinglePrice($value);
                }
                $finalProduct[$key] = $value;
            }
        }else{
            foreach ($incomingProductData as $key => $value) {
                foreach ($attributesToUpdate as $attribute) {
                    if ($attribute === $key || str_starts_with($key, $attribute . '/')) {
                        if ($key === 'price' && str_contains($value, ';')) {
                            $value = $this->importHelper->prepareSinglePrice($value);
                        }
                        $finalProduct[$key] = $value;
                        continue 2; // Move to the next $incomingProductData item
                    }
                }
            }
        }

        if ($needToUpdateMedia){
            $finalProduct = $this->updateProductMedia($incomingProductData, $finalProduct);
        }

        if ($needToUpdateAdditionalAttributes && !empty($finalProduct)) {
            $finalProduct = $this->prepareAdditionalAttributes($finalProduct);
        }

        if ($needToUpdateAdditionalCustomAttributes && !empty($finalProduct)) {
            $finalProduct = $this->prepareAdditionalCustomAttributes($finalProduct);
        }

        if (!empty($finalProduct)){
            $finalProduct['is_in_stock'] = isset($finalProduct[ImportInterface::QTY_FIELD]) && $finalProduct[ImportInterface::QTY_FIELD] > 0 ? 1 : 0;
            if ($finalProduct['product_type'] === 'configurable'){ //add missing children to a configurable (parent) product
                $finalProduct['configurable_variation_labels'] = $incomingProductData['configurable_variation_labels'];
                $finalProduct['configurable_variations'] = $incomingProductData['configurable_variations'];
            }
        }

        if (empty($finalProduct)) {
            $this->skippedProductSkus[] = $incomingProductData[ImportInterface::SKU_FIELD];
            $this->rememberSkipReason($incomingProductData, 'product data could not be prepared (see the import log)');
            return null;
        }

        return $finalProduct;
    }

    public function prepareStockData(array $productData) :?array
    {
        if (!$productData[ImportInterface::QTY_FIELD] || in_array($productData[ImportInterface::SKU_FIELD], $this->skippedProductSkus, true)) {
            return null;
        }

        return [
            SourceItem::SOURCE_CODE => $this->profile->getStockSourceCode() ?? 'default',
            SourceItem::SKU         => $productData[ImportInterface::SKU_FIELD],
            SourceItem::QUANTITY    => $productData[ImportInterface::QTY_FIELD],
            SourceItem::STATUS      => $productData[ImportInterface::QTY_FIELD] > 0
                ? SourceItem::STATUS_IN_STOCK
                : SourceItem::STATUS_OUT_OF_STOCK,
        ];
    }

    public function validateProduct(array $incomingProductData, string $currentImportGroup): bool
    {
        $reason = $this->getProductSkipReason($incomingProductData, $currentImportGroup);

        if ($reason !== null) {
            $this->importHelper->outputAll($reason, 'comment');
            $this->skippedProductSkus[] = $incomingProductData[ImportInterface::SKU_FIELD];
            $this->rememberSkipReason($incomingProductData, $reason);
            return false;
        }

        return true;
    }

    public function getProductSkipReason(array $incomingProductData, string $currentImportGroup): ?string
    {
        $sku = $incomingProductData[ImportInterface::SKU_FIELD] ?? null;
        $type = $incomingProductData['product_type'] ?? null;
        $action = $currentImportGroup === ImportInterface::IMPORT_GROUP_CREATE ? 'creation' : 'update';

        if (!$sku) {
            return 'Product SKU is missing, skipped';
        }

        if (!$this->isProductSkuValid($incomingProductData)) {
            return "Product SKU: {$incomingProductData[ImportInterface::SKU_FIELD]} is invalid or not acceptable, {$action} skipped";
        }

        if (empty($incomingProductData['price'])) {
            if ($action === 'update'){
                $this->disableSkusImmediately[] = $sku;
            }
            return "Product with SKU: {$sku} has no price, {$action} skipped" . ($action === 'update' ? ', and will be disabled right away' : '');
        }

        if ((float)$incomingProductData['price'] < 0) {
            if ($action === 'update'){
                $this->disableSkusImmediately[] = $sku;
            }
            return "Product with SKU: {$sku} has negative price, {$action} skipped" . ($action === 'update' ? ', and will be disabled right away' : '');
        }

        if (empty($incomingProductData['qty']) && $type !== 'configurable') {
            if ($action === 'update'){
                $this->disableSkusImmediately[] = $sku;
            }
            return "Product with SKU: {$sku} has no quantity, {$action} skipped" . ($action === 'update' ? ', and will be disabled right away' : '');
        }

        if ((int)$incomingProductData['qty'] < 0) {
            if ($action === 'update'){
                $this->disableSkusImmediately[] = $sku;
            }
            return "Product with SKU: {$sku} has negative quantity, {$action} skipped" . ($action === 'update' ? ', and will be disabled right away' : '');
        }

        if ($currentImportGroup === ImportInterface::IMPORT_GROUP_CREATE) {

            if (!isset($incomingProductData['supplier'])){
                return "Product SKU: {$incomingProductData[ImportInterface::SKU_FIELD]} has no supplier, skipped";
            }

            if ($this->shouldSkipProductWithFailedAttribute($incomingProductData)) {
                return "Product with SKU: {$sku} has failed attribute, {$action}  skipped";
            }

            if ($this->shouldSkipProductWithFailedCategory($incomingProductData)) {
                return "Product with SKU: {$sku} has failed category, {$action}  skipped";
            }

            if ($this->shouldSkipProductWithoutImages($incomingProductData)) {
                return "Product with SKU: {$sku} has no images, {$action}  skipped";
            }

            if (empty($incomingProductData['name'])) {
                return "Product with SKU: {$sku} has no name, {$action}  skipped";
            }

            if (mb_strlen($incomingProductData['name'], 'UTF-8') > ImportInterface::MAX_STRING_LENGTH) {
                return "Product with SKU: {$sku} has too long name, {$action}  skipped";
            }

            if (
                isset($incomingProductData['manufacturer_code'], $this->failedAttributes['manufacturer_code']) &&
                in_array($incomingProductData['manufacturer_code'], $this->failedAttributes['manufacturer_code'], true)
            ) {
                return "Product with SKU: {$sku} has manufacturer_code that is not acceptable, {$action} skipped";
            }
        }

        return null;
    }

    /**
     * @param array $productData
     *
     * @return array
     */
    public function prepareAdditionalCustomAttributes(array $productData): array
    {
        $additionalCustomAttributes = array_filter(array_keys($productData), static function ($key) {
            return str_starts_with($key, 'additional_custom_attributes');
        });

        foreach ($additionalCustomAttributes as $attribute) {
            $attributeValue = $productData[$attribute] ?? null;
            if ($attributeValue !== null) {
                $productData[str_replace('additional_custom_attributes/', '', $attribute)] = $attributeValue;
                unset($productData[$attribute]);
            }
        }

        return $productData;
    }

    private function rememberSkipReason(array $incomingProductData, string $reason): void
    {
        $sku = (string) ($incomingProductData[ImportInterface::SKU_FIELD] ?? '');

        if ($sku !== '' && !isset($this->skippedProductReasons[$sku])) {
            $this->skippedProductReasons[$sku] = $reason;
        }
    }

    private function shouldSkipProductWithoutImages(array $productData): bool
    {
        return $this->imageManager->productHasImages($productData) === false && $this->profile->getIsSkipWithoutImages() === true;
    }

    private function isProductSkuValid(array $productData): bool
    {
        /* Allowed: a–z, A–Z, 0–9, _, ., /, #, -
        The SKU must match the entire pattern from start (^) to end ($), and contain at least one character.
         */
        return preg_match('/^[a-zA-Z0-9_.\/#-]+$/', $productData[ImportInterface::SKU_FIELD]) === 1;
    }

    private function shouldSkipProductWithFailedAttribute($productData): bool
    {
        $attributeTypes = array_keys($this->attributeImportFailures); // manufacturer, supplier, size, color, ect.
        $productAttributesData = [];
        if (!empty($productData['configurable_variation_labels']) || !empty($productData['additional_attributes'])) {
            $labels = !empty($productData['configurable_variation_labels'])
                ? explode(',', $productData['configurable_variation_labels'])
                : [];

            $additional = !empty($productData['additional_attributes'])
                ? explode(',', $productData['additional_attributes'])
                : [];

            $productAttributes = array_merge($labels, $additional);
            $productAttributesData = $this->getProductAttributes($productAttributes);
        }

        foreach ($attributeTypes as $attributeCode) {
            $failedValues = $this->attributeImportFailures[$attributeCode] ?? [];

            if (in_array($attributeCode, ['manufacturer', 'supplier', 'manufacturer_code'])
                && in_array($productData[$attributeCode] ?? null, $failedValues) )
            {
                $this->importHelper->outputAll("Product with SKU: {$productData[ImportInterface::SKU_FIELD]} has $attributeCode : {$productData[$attributeCode]} that is not acceptable for Magento, skipped", 'comment');
                return true;
            }

            if (!empty($productAttributesData[$attributeCode]) && in_array($productAttributesData[$attributeCode], $failedValues, true)) {
                $this->importHelper->outputAll("Product with SKU: {$productData[ImportInterface::SKU_FIELD]} has $attributeCode that is not acceptable for Magento, skipped", 'comment');
                return true;
            }
        }

        return false;
    }

    private function shouldSkipProductWithFailedCategory(array $productData): bool
    {
        if (empty($productData['categories']) || empty($this->categoryImportFailures)) {
            return false;
        }

        $productCategory = $productData['categories'];
        if (in_array($productCategory, $this->categoryImportFailures, true)) {
            return true;
        }

        return false;
    }


    private function prepareProductUrlKey(array $incomingProductData, array $finalProduct): ?array
    {
        $urlKey = $this->getProductUrlKeyByName($incomingProductData);

        if (!$urlKey || $this->currentImportGroup === 'update') {
            $this->importHelper->outputAll("Product with SKU: {$incomingProductData[ImportInterface::SKU_FIELD]} - skipped. Reason: Url key cannot be created.",'comment');
            $this->skippedProductSkus[] = $incomingProductData[ImportInterface::SKU_FIELD];
            $this->rememberSkipReason($incomingProductData, 'URL key cannot be created');
            return null;
        }

        if (mb_strlen($urlKey, 'UTF-8') > ImportInterface::MAX_STRING_LENGTH) {
            $this->importHelper->outputAll("Product with SKU: {$incomingProductData[ImportInterface::SKU_FIELD]} - skipped. Reason: Url key too long.",'comment');
            $this->skippedProductSkus[] = $incomingProductData[ImportInterface::SKU_FIELD];
            $this->rememberSkipReason($incomingProductData, 'URL key too long');
            return null;
        }

        $finalProduct['url_key'] = $urlKey;

        return $finalProduct;

    }

    /**
     * @param array $productData
     *
     * @return string|null
     * @author CreationLabs
     */
    private function getProductUrlKeyByName(array $productData): ?string
    {
        if (!empty($productData['name']) && !empty($productData[ImportInterface::SKU_FIELD])) {

            $sku = $productData[ImportInterface::SKU_FIELD];
            $name = $productData['name'];

            return $this->importHelper->slugify($name . '-' . $sku);
        }

        return null;
    }

    /**
     * @param array $incomingProductData
     * @param array $finalProduct
     */
    public function injectWebsiteCode(array $incomingProductData, array &$finalProduct): void
    {
        if (array_key_exists('_product_websites', $incomingProductData) && $incomingProductData['_product_websites']) {
            $websiteCodes = $incomingProductData['_product_websites'];
        } else {
            $websiteCodes = $this->importHelper->getWebsiteCodesByIds(explode(',', $this->profile->getImportWebsitesList()));
        }
        $finalProduct['_product_websites'] = $websiteCodes;
    }

    /**
     * Handles the import-time processing of product images.
     *
     * This method checks if the product has image data, and attempts to download or queue
     * those images for processing. If image processing fails, the behavior depends on the
     * profile configuration (`isSkipWithoutImages`):
     *
     * - If skipping is enabled, returns null to skip the product entirely.
     * - If skipping is disabled, the product is imported without images using fallback data
     *   provided by the thrown exception.
     *
     * @param array $incomingProductData The original raw import data for the product.
     * @param array $productDataOut      The transformed output data being prepared for import.
     *
     * @return array|null             Returns updated product data with image paths,
     *                                or null if the product should be skipped.
     *
     */
    private function prepareProductImages(array $incomingProductData, array $productDataOut): ?array
    {
        if (!isset($incomingProductData['media_gallery/filename']) || !$this->imageManager->productHasImages($incomingProductData)) {
            return $productDataOut;
        }
        $skipProductWithNoImages = $this->profile->getIsSkipWithoutImages();
        $productDataOut = $this->imageHelper->parseMediaGalleryData($incomingProductData, $productDataOut);

        try {
            $productDataOut = $this->imageManager->processProductImages($productDataOut, ImageManager::FIRST_TIME_IMAGE_IMPORT);
        } catch (Throwable $e) {
            if ($skipProductWithNoImages) {
                $this->importLogger->error($e->getMessage());
                $this->importHelper->outputAll('Product with SKU: ' . $productDataOut[ImportInterface::SKU_FIELD] . ' - skipped. Reason: no images.','comment');
                return null;
            }

            if ($e instanceof ImageDownloadException && isset($e->getContext()['productData'])) {
                $productDataOut = $e->getContext()['productData'];
            }
        }

        try {
            $productDataOut = $this->imageManager->downloadAndPrepareFirstImagePath($productDataOut);
        } catch (ImageDownloadException $e) {
            if ($skipProductWithNoImages) {
                $this->importLogger->error($e->getMessage());
                $this->importHelper->outputAll('Product with SKU: ' . $productDataOut[ImportInterface::SKU_FIELD] . ' - skipped. Reason: failed to download the first image.', 'comment');
                return null;
            }
            $productDataOut = $e->getContext()['productData'];
        }

        return $productDataOut;
    }

    /**
     * AdditionalAttributes - size and color mainly (variation options)
     * @param array $productData
     *
     * @return array
     */
    public function prepareAdditionalAttributes(array $productData): array
    {
        if (!empty($productData['additional_attributes'])) {
            $variationOptions = explode(',', $productData['additional_attributes']);

            foreach ($variationOptions as $variationOption) {
                $optionInfo = explode('=', $variationOption);
                $optionName = $optionInfo[0] ?? null;
                $optionValue = $optionInfo[1] ?? null;

                if (!empty($optionName) && !empty($optionValue)) {
                    $productData[$optionName] = $optionValue;
                }
            }
        }

        return $productData;
    }

    /**
     * AdditionalCustomAttributes in zaza case manufacturer_code, product_status, attribute that client creates himself for product
     * @param array $productData
     *
     * @return array
     */

    /**
     * @param array $productAttributes
     *
     * @return array
     */
    private function getProductAttributes(array $productAttributes): array
    {
        $productAttributesData = [];
        foreach ($productAttributes as $productAttribute) {
            $optionInfo = explode('=', $productAttribute);
            $optionName = $optionInfo[0] ?? null;
            $optionValue = $optionInfo[1] ?? null;

            if (!empty($optionName) && !empty($optionValue)) {
                $productAttributesData[$optionName] = $optionValue;
            }
        }

        return $productAttributesData;
    }

    public function getSkusForImmediateDisabling() : array
    {
        return $this->disableSkusImmediately;
    }

    public function resetSkusForImmediateDisabling(): void
    {
        $this->disableSkusImmediately = [];
    }

    /**
     * @param array $productData
     * @param array $finalProduct
     *
     * @return array Returns updated product data with image paths,
     * @throws ImageDownloadException
     * @throws NoSuchEntityException
     * @throws Exception
     */
    public function updateProductMedia(array $productData, array $finalProduct): array
    {
        $productMediaResyncAfterDays = $this->profile->getImageUpdateIntervalDays();
        $product = $this->productManager->getProduct($productData[ImportInterface::SKU_FIELD]);
        $lastUpdated = $product->getData(ProductAttributeInterface::MEDIA_LAST_UPDATED_AT);

        if ($lastUpdated) {
            $lastUpdatedAt = new \DateTime($lastUpdated);
            $now = new \DateTime();
            $diffDays = $now->diff($lastUpdatedAt)->days;

            if ($diffDays >= $productMediaResyncAfterDays) {
                $finalProduct = $this->imageManager->syncProductImages($product, $productData, $finalProduct);
            }
        }else{
            $finalProduct = $this->imageManager->syncProductImages($product, $productData, $finalProduct);
            $finalProduct[ProductAttributeInterface::MEDIA_LAST_UPDATED_AT] = $this->date->gmtDate();
        }
        unset($finalProduct['media_gallery/filename'], $finalProduct['media_gallery/added_at']);

        return $finalProduct;
    }

    /**
     * @param array $incomingProductData
     * @param bool  $forLog
     *
     * @return array
     */
    public function getAttributesToUpdate(array $incomingProductData = [], bool $forLog = false): array
    {
        $attributesToUpdate = [];

        if(in_array($this->profile->getImportMode(),ImportInterface::UPDATE_SELECTED_ATTRIBUTE_MODES, true)){
            $selectedAttributesToUpdate = $this->profile->getImportAttributesArray();
            $attributesToUpdate = array_merge(ImportInterface::REQUIRED_ATTRIBUTES_FOR_UPDATE, $selectedAttributesToUpdate);
            if (in_array('additional_attributes', $selectedAttributesToUpdate, true)){ // to update parental variation if needed
                $attributesToUpdate[] = 'configurable_variation_labels';
                $attributesToUpdate[] = 'configurable_variations';
            }
        }

        if(in_array($this->profile->getImportMode(),ImportInterface::UPDATE_ONLY_PRICE_AND_STOCK_IMPORT_MODES, true)){
            $attributesToUpdate = ImportInterface::REQUIRED_ATTRIBUTES_FOR_UPDATE;
        }

        if (!empty($incomingProductData) && $this->profile->getImportMode() === ImportInterface::MODE_CREATE_AND_UPDATE_ALL) {
            $attributesToUpdate = array_keys($incomingProductData);
        }

        if ($forLog){
            foreach ($attributesToUpdate as $key => $attribute) {
                if (in_array($attribute,['_attribute_set', 'product_type', 'configurable_variation_labels', 'configurable_variations'] )){
                    unset($attributesToUpdate[$key]);
                }
            }
            $attributesToUpdate = array_values($attributesToUpdate);
        }

        return $attributesToUpdate;
    }

    /**
     * @param array  $attributesToUpdate
     * @param array  $incomingProductData
     *
     * @return bool
     */
    private function getMediaUpdateNeed(array $attributesToUpdate, array $incomingProductData): bool
    {
        $importMode = $this->profile->getImportMode();

        if (!$this->imageManager->productHasImages($incomingProductData)) {
            return false;
        }

        return $importMode === ImportInterface::MODE_CREATE_AND_UPDATE_ALL
            || (
                in_array($importMode, ImportInterface::UPDATE_MEDIA_MODES, true)
                && in_array('media_gallery', $attributesToUpdate, true)
            );
    }

    private function getAdditionalAttributesUpdateNeed(array $attributesToUpdate): bool
    {
        $importMode = $this->profile->getImportMode();

        return $importMode === ImportInterface::MODE_CREATE_AND_UPDATE_ALL
            || (in_array($importMode, ImportInterface::UPDATE_PRICE_AND_STOCK_AND_SELECTED_IMPORT_MODES, true)
            && in_array('additional_attributes', $attributesToUpdate, true));
    }

    private function getAdditionalCustomAttributesUpdateNeed(array $attributesToUpdate): bool
    {
        $importMode = $this->profile->getImportMode();

        return $importMode === ImportInterface::MODE_CREATE_AND_UPDATE_ALL
            || (in_array($importMode, ImportInterface::UPDATE_PRICE_AND_STOCK_AND_SELECTED_IMPORT_MODES, true)
            && in_array('additional_custom_attributes', $attributesToUpdate, true));
    }

    public function getStats(): array
    {
        return [
            'skipped_products' => count($this->skippedProductSkus),
            'attribute_failures_count' => count($this->attributeImportFailures),
            'category_failures_count' => count($this->categoryImportFailures),
            'immediately_disabled_skus_count' => count($this->disableSkusImmediately),
            'current_batch_imported_products_count' => count($this->currentBatchImportedProducts),
            'attribute_failures' => $this->attributeImportFailures,
            'category_failures' => $this->categoryImportFailures,
            'immediately_disabled_skus' => $this->disableSkusImmediately,
            'current_batch_imported_products' => $this->currentBatchImportedProducts,
        ];
    }

    public function resetSkippedProductSkus(): void
    {
        $this->skippedProductSkus = [];
    }

    private function removeMissingChildrenFromParentProductData(array $incomingProductData): array
    {
        $variationsString = $incomingProductData['configurable_variations'] ?? '';
        if (empty($variationsString)) {
            return $incomingProductData;
        }

        $variationEntries = explode('|', $variationsString);
        $variationMap = [];

        foreach ($variationEntries as $entry) {
            $parts = explode(',', $entry);
            $sku = str_replace('sku=', '', $parts[0] ?? '');
            if ($sku !== '') {
                $variationMap[$sku] = $entry;
            }
        }

        foreach ($variationMap as $sku => $data) {
            try {
                $this->productManager->getProduct($sku);
            } catch (NoSuchEntityException $e) {
                unset($variationMap[$sku]);
            }
        }

        $incomingProductData['configurable_variations'] = implode('|', array_values($variationMap));

        return $incomingProductData;
    }
}