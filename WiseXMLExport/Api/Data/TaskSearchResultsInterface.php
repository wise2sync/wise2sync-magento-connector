<?php

declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * Interface TaskSearchResultsInterface
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Api\Data
 */
interface TaskSearchResultsInterface extends SearchResultsInterface
{

    /**
     * Get Task list.
     *
     * @return TaskInterface[]
     */
    public function getItems();

    /**
     * Set title list.
     *
     * @param TaskInterface[] $items
     *
     * @return $this
     */
    public function setItems(array $items);
}
