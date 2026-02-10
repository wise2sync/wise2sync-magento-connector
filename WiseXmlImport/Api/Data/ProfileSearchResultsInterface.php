<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface ProfileSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return ProfileInterface[]
     * @author CreationLabs
     */
    public function getItems(): array;

    /**
     * @param ProfileInterface[] $items
     * @return $this
     * @author CreationLabs
     */
    public function setItems(array $items): static;
}

