<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model;

use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;
use CreationLabs\WiseXMLExport\Api\Data\TaskInterfaceFactory;
use CreationLabs\WiseXMLExport\Model\ResourceModel\Task\Collection;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;

/**
 * Class Task
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model
 */
class Task extends AbstractModel
{

    /**
     * @var TaskInterfaceFactory
     */
    protected $taskDataFactory;

    /**
     * @var DataObjectHelper
     */
    protected $dataObjectHelper;

    /**
     * @var string
     */
    protected $_eventPrefix = 'creationlabs_wisexmlexport_task';

    /**
     * @param Context $context
     * @param Registry $registry
     * @param TaskInterfaceFactory $taskDataFactory
     * @param DataObjectHelper $dataObjectHelper
     * @param ResourceModel\Task $resource
     * @param Collection $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        TaskInterfaceFactory $taskDataFactory,
        DataObjectHelper $dataObjectHelper,
        ResourceModel\Task $resource,
        Collection $resourceCollection,
        array $data = []
    ) {
        $this->taskDataFactory = $taskDataFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Retrieve task model with task data
     * @return TaskInterface
     */
    public function getDataModel(): TaskInterface
    {
        $taskData = $this->getData();

        $taskDataObject = $this->taskDataFactory->create();
        $this->dataObjectHelper->populateWithArray(
            $taskDataObject,
            $taskData,
            TaskInterface::class
        );

        return $taskDataObject;
    }
}

