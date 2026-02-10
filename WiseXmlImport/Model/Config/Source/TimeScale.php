<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class TimeScale implements OptionSourceInterface
{
    public const MINUTE = 'MINUTE';

    public const HOUR = 'HOUR';

    public const DAY = 'DAY';

    public const WEEK = 'WEEK';

    public const MONTH = 'MONTH';

    public const QUARTER = 'QUARTER';

    public const YEAR = 'YEAR';

    /**
     * Return array of options as value-label pairs, eg. value => label
     *
     * @return array
     * @author CreationLabs
     */
    public function toOptionArray(): array
    {
        return [
            [
                'label' => self::MINUTE,
                'value' => self::MINUTE
            ],
            [
                'label' => self::HOUR,
                'value' => self::HOUR
            ],
            [
                'label' => self::DAY,
                'value' => self::DAY
            ],
            [
                'label' => self::WEEK,
                'value' => self::WEEK
            ],
            [
                'label' => self::MONTH,
                'value' => self::MONTH
            ],
            [
                'label' => self::QUARTER,
                'value' => self::QUARTER
            ],
            [
                'label' => self::YEAR,
                'value' => self::YEAR
            ]
        ];
    }
}
