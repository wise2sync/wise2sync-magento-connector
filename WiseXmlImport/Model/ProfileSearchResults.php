<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use CreationLabs\WiseXmlImport\Api\Data\ProfileSearchResultsInterface;
use Magento\Framework\Api\SearchResults;

class ProfileSearchResults extends SearchResults implements ProfileSearchResultsInterface
{
    /**
     * @return ProfileInterface[]
     * @author CreationLabs
     */
    public function getItems(): array
    {
        return $this->_get(self::KEY_ITEMS) === null ? [] : $this->_get(self::KEY_ITEMS);
    }

    /**
     * @param ProfileInterface[] $items
     * @return $this
     * @author CreationLabs
     */
    public function setItems(array $items): static
    {
        return $this->setData(self::KEY_ITEMS, $items);
    }
}
