<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model;

use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;
use CreationLabs\WiseXMLExport\Api\Data\TaskInterfaceFactory;
use CreationLabs\WiseXMLExport\Api\Data\TaskSearchResultsInterfaceFactory;
use CreationLabs\WiseXMLExport\Api\TaskRepositoryInterface;
use CreationLabs\WiseXMLExport\Model\ResourceModel\Task as ResourceTask;
use CreationLabs\WiseXMLExport\Model\ResourceModel\Task\CollectionFactory as TaskCollectionFactory;
use Exception;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Api\ExtensibleDataObjectConverter;
use Magento\Framework\Api\ExtensionAttribute\JoinProcessorInterface;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Reflection\DataObjectProcessor;

/**
 * Class TaskRepository
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model
 */
class TaskRepository implements TaskRepositoryInterface
{
    /**
     * @var ResourceTask
     */
    protected $resource;

    /**
     * @var TaskFactory
     */
    protected $taskFactory;

    /**
     * @var TaskCollectionFactory
     */
    protected $taskCollectionFactory;

    /**
     * @var TaskSearchResultsInterfaceFactory
     */
    protected $searchResultsFactory;

    /**
     * @var DataObjectHelper
     */
    protected $dataObjectHelper;

    /**
     * @var DataObjectProcessor
     */
    protected $dataObjectProcessor;

    /**
     * @var TaskInterfaceFactory
     */
    protected $dataTaskFactory;

    /**
     * @var JoinProcessorInterface
     */
    protected $extensionAttributesJoinProcessor;

    /**
     * @var CollectionProcessorInterface
     */
    private $collectionProcessor;

    /**
     * @var ExtensibleDataObjectConverter
     */
    protected $extensibleDataObjectConverter;

    public function __construct(
        ResourceTask $resource,
        TaskFactory $taskFactory,
        TaskInterfaceFactory $dataTaskFactory,
        TaskCollectionFactory $taskCollectionFactory,
        TaskSearchResultsInterfaceFactory $searchResultsFactory,
        DataObjectHelper $dataObjectHelper,
        DataObjectProcessor $dataObjectProcessor,
        CollectionProcessorInterface $collectionProcessor,
        JoinProcessorInterface $extensionAttributesJoinProcessor,
        ExtensibleDataObjectConverter $extensibleDataObjectConverter
    ) {
        $this->resource = $resource;
        $this->taskFactory = $taskFactory;
        $this->taskCollectionFactory = $taskCollectionFactory;
        $this->searchResultsFactory = $searchResultsFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        $this->dataTaskFactory = $dataTaskFactory;
        $this->dataObjectProcessor = $dataObjectProcessor;
        $this->collectionProcessor = $collectionProcessor;
        $this->extensionAttributesJoinProcessor = $extensionAttributesJoinProcessor;
        $this->extensibleDataObjectConverter = $extensibleDataObjectConverter;
    }

    /**
     * @param TaskInterface $task
     * @return TaskInterface
     * @throws CouldNotSaveException
     * @author CreationLabs
     */
    public function save(TaskInterface $task): TaskInterface
    {
        $taskData = $this->extensibleDataObjectConverter->toNestedArray(
            $task,
            [],
            TaskInterface::class
        );

        $taskModel = $this->taskFactory->create()->setData($taskData);

        try {
            $this->resource->save($taskModel);
        } catch (Exception $exception) {
            throw new CouldNotSaveException(__(
                'Could not save the task: %1',
                $exception->getMessage()
            ));
        }

        return $taskModel->getDataModel();
    }

    /**
     * {@inheritdoc}
     */
    public function get($taskId)
    {
        $task = $this->taskFactory->create();
        $this->resource->load($task, $taskId);
        if (!$task->getId()) {
            throw new NoSuchEntityException(__('Task with id "%1" does not exist.', $taskId));
        }
        return $task->getDataModel();
    }

    /**
     * {@inheritdoc}
     */
    public function getList(SearchCriteriaInterface $criteria)
    {
        $collection = $this->taskCollectionFactory->create();

        $this->extensionAttributesJoinProcessor->process(
            $collection,
            TaskInterface::class
        );

        $this->collectionProcessor->process($criteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($criteria);

        $items = [];
        foreach ($collection as $model) {
            $items[] = $model->getDataModel();
        }

        $searchResults->setItems($items);
        $searchResults->setTotalCount($collection->getSize());
        return $searchResults;
    }

    /**
     * {@inheritdoc}
     */
    public function delete(TaskInterface $task)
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
     * {@inheritdoc}
     */
    public function deleteById($taskId)
    {
        return $this->delete($this->get($taskId));
    }
}
