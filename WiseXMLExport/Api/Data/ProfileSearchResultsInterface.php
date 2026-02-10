<?php

declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * Interface ProfileSearchResultsInterface
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Api\Data
 */
interface ProfileSearchResultsInterface extends SearchResultsInterface
{

    /**
     * Get Profile list.
     *
     * @return ProfileInterface[]
     */
    public function getItems();

    /**
     * Set title list.
     *
     * @param ProfileInterface[] $items
     *
     * @return $this
     */
    public function setItems(array $items);
}
