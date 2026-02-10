<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model\Profile\Status;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Class Options
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model\Profile\Status
 */
class Options implements OptionSourceInterface
{
    /**
     * @inheritDoc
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
