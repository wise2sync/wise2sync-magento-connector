<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface TaskSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return TaskInterface[]
     * @author CreationLabs
     */
    public function getItems(): array;

    /**
     * @param TaskInterface[] $items
     * @return $this
     * @author CreationLabs
     */
    public function setItems(array $items): static;
}
