<?php

namespace CreationLabs\WiseXMLExport\Model\Managers;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\InventoryApi\Api\GetSourceItemsBySkuInterface;
use Magento\InventorySalesApi\Api\GetProductSalableQtyInterface;

class StockManager {

    public const DEFAULT_STOCK = 1;
    private StockRegistryInterface $stockRegistry;
    private GetSourceItemsBySkuInterface $getSourceItemsBySku;
    private GetProductSalableQtyInterface $getProductSalableQty;


    public function __construct(
        StockRegistryInterface $stockRegistry,
        GetSourceItemsBySkuInterface $getSourceItemsBySku,
        GetProductSalableQtyInterface $getProductSalableQty
    ) {
        $this->stockRegistry = $stockRegistry;
        $this->getSourceItemsBySku = $getSourceItemsBySku;
        $this->getProductSalableQty = $getProductSalableQty;
    }

    public function getProductStock(ProductInterface $product): float
    {
        $stockItem = $this->stockRegistry->getStockItem($product->getId());
        $qty = (float)$stockItem->getQty();
        $quantities = $this->getMsiQuantities($product->getSku());
        $salableQty = $this->getProductSalableQty->execute(
            $product->getSku(),
            $stockId = self::DEFAULT_STOCK
        );//TODO in front end select what stock is default
        if ($qty === 0.0) {
            $qty = array_sum(array_values($quantities));
        }// qty can be meters or liters, like 1.25m or 2.5L...
        return $qty;
    }

    public function getMsiQuantities(string $sku): array
    {
        $result = [];

        $sourceItems = $this->getSourceItemsBySku->execute($sku);

        foreach ($sourceItems as $sourceItem) {
            $sourceCode = $sourceItem->getSourceCode();
            $qty = $sourceItem->getQuantity();
            $result[$sourceCode] = $qty;
        }

        return $result;
    }
}