<?php

namespace CreationLabs\WiseXMLExport\Model\Managers;

use CreationLabs\WiseXMLExport\Api\ExportInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Phrase;
use Throwable;

class AttributeManager {

    private StockManager $stockManager;

    public function __construct(
        StockManager $stockManager
    )
    {
        $this->stockManager = $stockManager;
    }

    public function collectProductAttributeValues(ProductInterface $product, array $exportAttributes): array
    {
        $productData = [];

        foreach ($exportAttributes as $attrCode) {
            try {
                $value = null;

                try {
                    $attrText = $product->getAttributeText($attrCode);
                    if ($attrText !== false && $attrText !== null) {
                        $value = $attrText;
                    }
                } catch (Throwable $inner) {
                    // if source model fails, just use raw data
                    $value = $product->getData($attrCode);
                }

                if ($value === null || $value === []) {
                    $value = $product->getData($attrCode);
                }

                if ($value instanceof Phrase) {
                    $value = (string)$value;
                }

                $productData[$attrCode] = $value;
            } catch (Throwable $e) {
                $productData[$attrCode] = null;
                continue;
            }
        }

        return $productData;
    }

    public function getProductDataIfMatchesFilter(ProductInterface $product, array $filter)
    {
        $productData = [];

        foreach ($filter as $filterAttrCode => $filterValue) {
            switch ($filterAttrCode) {
                case 'visibility':
                    $visibility = (string) $product->getVisibility();
                    if (!in_array($visibility, $filterValue, true)) {
                        return 'Visibility do not pass.';
                    }
                    $productData['visibility'] = ExportInterface::VISIBILITY_LABELS[$visibility] ?? $visibility;
                    break;

                case 'productType':
                    $productType = $product->getTypeId();
                    if (!in_array($productType, $filterValue, true)) {
                        return 'Product type do not pass.';
                    }
                    $productData['type'] = $productType;
                    break;

                case 'price':
                    $price = (float) $product->getFinalPrice();
                    $min   = isset($filterValue['minPrice']) && $filterValue['minPrice'] !== '' ? (float) $filterValue['minPrice'] : null;
                    $max   = isset($filterValue['maxPrice']) && $filterValue['maxPrice'] !== '' ? (float) $filterValue['maxPrice'] : null;

                    if (
                        ($min !== null && $price < $min) ||
                        ($max !== null && $price > $max)
                    ) {
                        return 'Price is out of range.';
                    }

                    $productData['finalPrice'] = $price;
                    break;

                case 'stock':
                    try {
                        $stockQty = (float) $this->stockManager->getProductStock($product, $productData);
                        $min      = isset($filterValue['minStock']) && $filterValue['minStock'] !== '' ? (float) $filterValue['minStock'] : null;
                        $max      = isset($filterValue['maxStock']) && $filterValue['maxStock'] !== '' ? (float) $filterValue['maxStock'] : null;

                        if (
                            ($min !== null && $stockQty < $min) ||
                            ($max !== null && $stockQty > $max)
                        ) {
                            return 'Stock is out of range.';
                        }
                    }catch (Throwable $e){
                        return 'Stock is incorrect';
                    }

                    $productData['quantity'] = $stockQty;
                    $productData['msiQuantities'] = $this->stockManager->getMsiQuantities($product->getSku());
                    break;
            }
        }

        return $productData;
    }


    /**
     * Get product URL from given store
     *
     * @param ProductInterface $product
     * @param int $storeId
     *
     * @return string
     * @author CreationLabs
     */
    private function getProductUrl(ProductInterface $product, int $storeId): string
    {
        if ($storeId) {
            $product->setStoreId($storeId);
        }

        if ($urlModel = $product->getUrlModel()) {
            return strtok($urlModel->getUrl($product), '?');
        }

        return '';
    }

    /**
     * @param array $userSelectedAttributes
     *
     * @return void
     */
    public function prepareAttributesList(array $userSelectedAttributes): array
    {
        return array_values(
            array_unique(
                array_merge(ExportInterface::MANDATORY_ATTRIBUTES, $userSelectedAttributes)
            )
        );
    }
}