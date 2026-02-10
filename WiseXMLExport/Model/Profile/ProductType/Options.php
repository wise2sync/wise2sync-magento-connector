<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model\Profile\ProductType;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Catalog\Api\ProductTypeListInterface as ProductTypeList;

/**
 * Class Options
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model\Profile\ProductType
 */
class Options implements OptionSourceInterface
{
    /**
     * @var ProductTypeList
     */
    private $productTypeList;

    /**
     * ProductType constructor.
     *
     * @param ProductTypeList $productTypeList
     */
    public function __construct(
        ProductTypeList $productTypeList
    ) {
        $this->productTypeList = $productTypeList;
    }

    /**
     * @inheritDoc
     */
    public function toOptionArray(): array
    {
        $productTypes = [];

        foreach ($this->productTypeList->getProductTypes() as $type) {
            $productTypes[] = [
                'value' => $type->getName(),
                'label' => $type->getLabel()
            ];
        }

        return $productTypes;
    }
}
