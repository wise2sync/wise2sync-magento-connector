<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model\Profile\ProductVisibility;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Catalog\Model\Product\Visibility;

/**
 * Class Options
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model\Profile\ProductVisibility
 */
class Options implements OptionSourceInterface
{
    /**
     * @var Visibility
     */
    private $visibility;

    /**
     * Options constructor.
     *
     * @param Visibility $visibility
     */
    public function __construct(
        Visibility $visibility
    ) {
        $this->visibility = $visibility;
    }

    /**
     * @inheritDoc
     */
    public function toOptionArray(): array
    {
        return $this->visibility->getAllOptions();
    }
}
