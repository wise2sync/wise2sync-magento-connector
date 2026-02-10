<?php

declare(strict_types=1);

namespace CreationLabs\WiseXml\Model\UniqueProductAttribute;

use CreationLabs\WiseXmlImport\Api\ImportInterface;
use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

class Options implements OptionSourceInterface
{
    private CollectionFactory $_attributeFactory;

    private array $excludedAttributes;

    public function __construct(
        CollectionFactory $attributeFactory,
        $excludedAttributes = []
    ) {
        $this->_attributeFactory = $attributeFactory;
        $this->excludedAttributes = $excludedAttributes;
    }

    /**
     * @return array
     * @author CreationLabs
     */
    public function getAllAttributeData(): array
    {
        $attributeData = [];
        $attributeInfo = $this->_attributeFactory->create();

        $attributeData[] = [
            'value' => ImportInterface::GET_SKU_BY_ATTRIBUTE_DEFAULT_VALUE,
            'label' => __('Default (sku)')
        ];

        foreach ($attributeInfo as $item) {
            if (
                !$item->getFrontendLabel()
                || in_array($item->getAttributeCode(), $this->excludedAttributes, true)
                || $item->getIsUnique() !== '1'
                || $item->getAttributeCode() === 'sku'
            ) {
                continue;
            }

            $attributeData[] = [
                'value' => $item->getAttributeCode(),
                'label' => __('%1 (%2)', $item->getFrontendLabel(), $item->getAttributeCode())
            ];
        }

        return $attributeData;
    }

    /**
     * @inheritDoc
     */
    public function toOptionArray(): array
    {
        return $this->getAllAttributeData();
    }
}
