<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Profile\ImportMode;

use CreationLabs\WiseXmlImport\Api\ImportInterface;
use Magento\Framework\Data\OptionSourceInterface;

class Options implements OptionSourceInterface
{
    /**
     * @return array[]
     * @author CreationLabs
     */
    public function toOptionArray(): array
    {
        return [
            [
                'label' => (string) __('[1] Create new and update existing products'),
                'value' => ImportInterface::MODE_CREATE_AND_UPDATE_ALL
            ],
            [
                'label' => (string) __('[2] Create new and update only stock and price of existing products'),
                'value' => ImportInterface::MODE_CREATE_ALL_UPDATE_STOCK_PRICE
            ],
            [
                'label' => (string) __('[3] Create new and update only stock, price and selected attributes of existing products'),
                'value' => ImportInterface::MODE_CREATE_ALL_UPDATE_STOCK_PRICE_SELECTED
            ],
            [
                'label' => (string) __('[4] Update only stock and price of existing products'),
                'value' => ImportInterface::MODE_UPDATE_STOCK_PRICE
            ],
            [
                'label' => (string) __('[5] Update only stock, price and selected attributes of existing products'),
                'value' => ImportInterface::MODE_UPDATE_STOCK_PRICE_SELECTED
            ],
            [
                'label' => (string) __('Old mode: Reselect to new one'),
                'value' => 'add_update'
            ]
        ];
    }
}
