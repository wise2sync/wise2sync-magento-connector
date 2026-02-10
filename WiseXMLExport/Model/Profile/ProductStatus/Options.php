<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model\Profile\ProductStatus;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;

/**
 * Class Options
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model\Profile\ProductStatus
 */
class Options implements OptionSourceInterface
{
    /**
     * @var Status
     */
    private $status;

    /**
     * Options constructor.
     *
     * @param Status $status
     */
    public function __construct(
        Status $status
    ) {
        $this->status = $status;
    }

    /**
     * @inheritDoc
     */
    public function toOptionArray(): array
    {
        return $this->status->getAllOptions();
    }
}
