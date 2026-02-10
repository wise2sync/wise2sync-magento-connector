<?php

declare(strict_types=1);

namespace CreationLabs\WiseXml\Model\ProductAttributes;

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

        foreach ($attributeInfo as $item) {
            if (
                !$item->getFrontendLabel()
                || in_array($item->getAttributeCode(), $this->excludedAttributes, true)
            ) {
                continue;
            }

            $attributeData[] = [
                'value' => $item->getAttributeCode(),
                'label' => __('%1 (%2)', $item->getFrontendLabel(), $item->getAttributeCode())
            ];
        }
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 20);

        $module = '';
        foreach ($trace as $step) {
            if (!empty($step['file']) && strpos($step['file'], '/CreationLabs/Wise') !== false) {
                if (strpos($step['file'], '/CreationLabs/WiseXMLExport') !== false){
                    $module = 'WiseXMLExport';
                }else if (strpos($step['file'], '/CreationLabs/WiseXmlImport') !== false){
                    $module = 'WiseXmlImport';
                }
            }
        }

        if ($module === 'WiseXmlImport'){
            $availableAttributesData = [];
            foreach (ImportInterface::AVAILABLE_ATTRIBUTES_FOR_SELECTED_UPDATE as $key => $label){
                $availableAttributesData[] = [
                    'value' => $key,
                    'label' => $label
                ];
            }
            return $availableAttributesData;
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
