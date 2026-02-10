<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use CreationLabs\WiseXmlImport\Api\Data\TaskInterfaceFactory;
use CreationLabs\WiseXmlImport\Api\Data\TaskSearchResultsInterface;
use CreationLabs\WiseXmlImport\Api\Data\TaskSearchResultsInterfaceFactory;
use CreationLabs\WiseXmlImport\Api\TaskRepositoryInterface;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Task as ResourceTask;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Task\CollectionFactory as TaskCollectionFactory;
use CreationLabs\WiseXmlImport\Model\Task\State\Options as TaskStateOptions;
use DateTime;
use Exception;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaBuilderFactory;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SortOrderBuilderFactory;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

class TaskRepository implements TaskRepositoryInterface
{
    protected TaskSearchResultsInterfaceFactory $searchResultsFactory;

    protected TaskCollectionFactory $taskCollectionFactory;

    protected ResourceTask $resource;

    protected TaskInterfaceFactory $taskFactory;

    protected CollectionProcessorInterface $collectionProcessor;

    private SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory;

    private TaskStateOptions $taskStateOptions;

    private SortOrderBuilderFactory $sortOrderBuilderFactory;

    public function __construct(
        ResourceTask $resource,
        TaskInterfaceFactory $taskFactory,
        TaskCollectionFactory $taskCollectionFactory,
        TaskSearchResultsInterfaceFactory $searchResultsFactory,
        CollectionProcessorInterface $collectionProcessor,
        SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory,
        TaskStateOptions $taskStateOptions,
        SortOrderBuilderFactory $sortOrderBuilderFactory
    ) {
        $this->resource = $resource;
        $this->taskFactory = $taskFactory;
        $this->taskCollectionFactory = $taskCollectionFactory;
        $this->searchResultsFactory = $searchResultsFactory;
        $this->collectionProcessor = $collectionProcessor;
        $this->searchCriteriaBuilderFactory = $searchCriteriaBuilderFactory;
        $this->taskStateOptions = $taskStateOptions;
        $this->sortOrderBuilderFactory = $sortOrderBuilderFactory;
    }

    /**
     * Save Task
     *
     * @param TaskInterface $task
     * @return TaskInterface
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function save(TaskInterface $task): TaskInterface
    {
        try {
            $this->resource->save($task);
        } catch (Exception $exception) {
            throw new CouldNotSaveException(__(
                'Could not save the task: %1',
                $exception->getMessage()
            ));
        }

        return $task;
    }

    /**
     * Retrieve Task
     *
     * @param int $taskId
     * @return TaskInterface
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function get(int $taskId): TaskInterface
    {
        $task = $this->taskFactory->create();
        $this->resource->load($task, $taskId);

        if (!$task->getId()) {
            throw new NoSuchEntityException(__('Task with id "%1" does not exist.', $taskId));
        }

        return $task;
    }

    /**
     * Retrieve Task matching the specified criteria.
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getList(SearchCriteriaInterface $searchCriteria): TaskSearchResultsInterface
    {
        $collection = $this->taskCollectionFactory->create();

        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);

        $items = [];

        foreach ($collection as $model) {
            $items[] = $model;
        }

        $searchResults->setItems($items);
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    /**
     * Delete Task
     *
     * @param TaskInterface $task
     * @return bool true on success
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function delete(TaskInterface $task): bool
    {
        try {
            $taskModel = $this->taskFactory->create();
            $this->resource->load($taskModel, $task->getTaskId());
            $this->resource->delete($taskModel);
        } catch (Exception $exception) {
            throw new CouldNotDeleteException(__(
                'Could not delete the Task: %1',
                $exception->getMessage()
            ));
        }

        return true;
    }

    /**
     * Delete Task by ID
     *
     * @param int $taskId
     * @return bool true on success
     * @throws NoSuchEntityException
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function deleteById(int $taskId): bool
    {
        return $this->delete($this->get($taskId));
    }

    /**
     * @param int $profileId
     * @param bool $excludeRunning
     * @param bool $excludeDone
     * @return bool
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function deleteByProfileId(int $profileId, bool $excludeRunning = false, bool $excludeDone = false): bool
    {
        $searchCriteriaBuilder = $this->searchCriteriaBuilderFactory->create();

        $searchCriteriaBuilder->addFilter('profile_id', $profileId);

        if ($excludeRunning) {
            $searchCriteriaBuilder->addFilter('state', $this->taskStateOptions->getRunningStates(), 'nin');
        }

        if ($excludeDone) {
            $searchCriteriaBuilder->addFilter('state', $this->taskStateOptions->getFinishedStates(), 'nin');
        }

        $searchCriteria = $searchCriteriaBuilder->create();

        $searchResults = $this->getList($searchCriteria);

        foreach ($searchResults->getItems() as $task) {
            $this->delete($task);
        }

        return true;
    }

    /**
     * Get tasks that are scheduled the next minute
     *
     * @param DateTime $scheduledAt
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getScheduledAt(DateTime $scheduledAt): TaskSearchResultsInterface
    {
        $searchCriteriaBuilder = $this->searchCriteriaBuilderFactory->create();

        return $this->getList($searchCriteriaBuilder
            ->addFilter('scheduled_at', $scheduledAt->format('Y-m-d H:i:00'))
            ->create());
    }

    /**
     * Get tasks that have the "running" state
     *
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getRunning(): TaskSearchResultsInterface
    {
        $searchCriteriaBuilder = $this->searchCriteriaBuilderFactory->create();

        return $this->getList($searchCriteriaBuilder
            ->addFilter('state', $this->taskStateOptions->getRunningStates(), 'in')
            ->create());
    }

    /**
     * Get tasks that have the "pending" state
     *
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getPending(): TaskSearchResultsInterface
    {
        $searchCriteria = $this->searchCriteriaBuilderFactory->create()
            ->addFilter(TaskInterface::STATE, TaskInterface::STATE_PENDING)
            ->create();

        return $this->getList($searchCriteria);
    }

    /**
     * Get old tasks that were scheduled some time ago (10 hours ago by default)
     *
     * @param string $time
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getOld(string $time = '-10 hours'): TaskSearchResultsInterface
    {
        $oldTaskDate = (new DateTime())->modify($time)->format('Y-m-d H:i:s');

        $searchCriteria = $this->searchCriteriaBuilderFactory->create()
            ->addFilter('scheduled_at', $oldTaskDate, 'lt')->create()
            ->setSortOrders(
                [
                    $this->sortOrderBuilder
                        ->setField('scheduled_at')
                        ->setDirection('DESC')
                        ->create()
                ]
            );

        return $this->getList($searchCriteria);
    }

    /**
     * Get tasks that are queued to run next
     *
     * @return TaskSearchResultsInterface
     * @author CreationLabs
     */
    public function getQueued(): TaskSearchResultsInterface
    {
        $now = new DateTime();
        $searchCriteriaBuilder = $this->searchCriteriaBuilderFactory->create();
        $sortOrderBuilder = $this->sortOrderBuilderFactory->create();

        $searchCriteria = $searchCriteriaBuilder
            ->addFilter(TaskInterface::STATE, TaskInterface::STATE_PENDING)
            ->addFilter(TaskInterface::SCHEDULED_AT, $now->format('Y-m-d H:i:s'), 'lteq')
            ->setSortOrders(
                [
                    $sortOrderBuilder
                        ->setField(TaskInterface::SCHEDULED_AT)
                        ->setDirection('DESC')
                        ->create()
                ]
            )
        ->create();

        return $this->getList($searchCriteria);
    }
}
