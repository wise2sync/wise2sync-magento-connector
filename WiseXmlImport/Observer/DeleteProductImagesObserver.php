<?php

namespace CreationLabs\WiseXmlImport\Observer;

use CreationLabs\WiseXmlImport\Model\Image\ImageHelper;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class DeleteProductImagesObserver implements ObserverInterface
{
    public function __construct(
        private readonly ImageHelper $imageHelper
    ){}

    public function execute(Observer $observer):void
    {
        $product = $observer->getEvent()->getProduct();
        $sku = $product->getSku();

        // Load and delete images related to this SKU
        $collection = $this->imageHelper->getModuleImportImagesBySku($sku);

        foreach ($collection as $item) {
            $item->delete();
        }
    }
}
