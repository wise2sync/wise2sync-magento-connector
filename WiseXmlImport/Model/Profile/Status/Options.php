<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Profile\Status;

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
                'label' => 'Disabled',
                'value' => 0
            ],
            [
                'label' => 'Enabled',
                'value' => 1
            ]
        ];
    }
}
