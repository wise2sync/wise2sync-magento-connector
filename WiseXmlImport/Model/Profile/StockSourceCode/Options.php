<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Profile\StockSourceCode;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\InventoryApi\Api\SourceRepositoryInterface;

class Options implements OptionSourceInterface
{
    private SourceRepositoryInterface $sourceRepository;

    public function __construct(
        SourceRepositoryInterface $sourceRepository
    ) {
        $this->sourceRepository = $sourceRepository;
    }

    /**
     * @return array[]
     * @author CreationLabs
     */
    public function toOptionArray(): array
    {
        $sources = $this->sourceRepository->getList()->getItems();

        $result = [];

        foreach ($sources as $source) {
            $result[] = [
                'label' => $source->getName(),
                'value' => $source->getSourceCode()
            ];
        }

        return $result;
    }
}
