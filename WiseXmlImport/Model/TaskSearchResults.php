<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use CreationLabs\WiseXmlImport\Api\Data\TaskSearchResultsInterface;
use Magento\Framework\Api\SearchResults;

class TaskSearchResults extends SearchResults implements TaskSearchResultsInterface
{
    /**
     * @return TaskInterface[]
     * @author CreationLabs
     */
    public function getItems(): array
    {
        return $this->_get(self::KEY_ITEMS) === null ? [] : $this->_get(self::KEY_ITEMS);
    }

    /**
     * @param TaskInterface[] $items
     * @return $this
     * @author CreationLabs
     */
    public function setItems(array $items): static
    {
        return $this->setData(self::KEY_ITEMS, $items);
    }
}
