<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use CreationLabs\WiseXmlImport\Api\Data\TaskSearchResultsInterface;
use DateTime;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Api\SearchCriteriaInterface;

interface TaskRepositoryInterface
{
    /**
     * Save Task
     *
     * @param TaskInterface $task
     * @return TaskInterface
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function save(TaskInterface $task): TaskInterface;

    /**
     * Retrieve Task
     *
     * @param int $taskId
     * @return TaskInterface
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function get(int $taskId): TaskInterface;

    /**
     * Retrieve Task matching the specified criteria.
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getList(SearchCriteriaInterface $searchCriteria): TaskSearchResultsInterface;

    /**
     * Delete Task
     *
     * @param TaskInterface $task
     * @return bool true on success
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function delete(TaskInterface $task): bool;

    /**
     * Delete Task by ID
     *
     * @param int $taskId
     * @return bool true on success
     * @throws NoSuchEntityException
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function deleteById(int $taskId): bool;

    /**
     * @param int $profileId
     * @param bool $excludeRunning
     * @param bool $excludeDone
     * @return bool
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function deleteByProfileId(int $profileId, bool $excludeRunning = false, bool $excludeDone = false): bool;

    /**
     * Get tasks that are scheduled the next minute
     *
     * @param DateTime $scheduledAt
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getScheduledAt(DateTime $scheduledAt): TaskSearchResultsInterface;

    /**
     * Get tasks that have the "running" state
     *
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getRunning(): TaskSearchResultsInterface;

    /**
     * Get tasks that have the "pending" state
     *
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getPending(): TaskSearchResultsInterface;

    /**
     * Get old tasks that were scheduled some time ago (10 hours ago by default)
     *
     * @param string $time
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getOld(string $time = '-10 hours'): TaskSearchResultsInterface;

    /**
     * Get tasks that are queued to run next
     *
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getQueued(): TaskSearchResultsInterface;
}
