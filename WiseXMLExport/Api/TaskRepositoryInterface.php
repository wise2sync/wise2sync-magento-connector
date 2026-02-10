<?php

namespace CreationLabs\WiseXMLExport\Api;

use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;
use CreationLabs\WiseXMLExport\Api\Data\TaskSearchResultsInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Interface TaskRepositoryInterface
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Api
 */
interface TaskRepositoryInterface
{
    /**
     * @param TaskInterface $task
     * @return TaskInterface
     * @throws CouldNotSaveException
     * @author CreationLabs
     */
    public function save(TaskInterface $task): TaskInterface;

    /**
     * Retrieve Task
     *
     * @param string $entityId
     *
     * @return TaskInterface
     * @throws LocalizedException
     */
    public function get($entityId);

    /**
     * Retrieve Task matching the specified criteria.
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @return TaskSearchResultsInterface
     * @throws LocalizedException
     */
    public function getList(SearchCriteriaInterface $searchCriteria);

    /**
     * Delete Task
     *
     * @param TaskInterface $task
     *
     * @return bool true on success
     * @throws LocalizedException
     */
    public function delete(TaskInterface $task);

    /**
     * Delete Task by ID
     * @param string $entityId
     * @return bool true on success
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function deleteById($entityId);
}
