<?php
namespace CreationLabs\WiseXMLExport\Model\ResourceModel\Task;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use CreationLabs\WiseXMLExport\Model\Task;
use CreationLabs\WiseXMLExport\Model\ResourceModel\Task as TaskResourceModel;

/**
 * Class Collection
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model\ResourceModel\Task
 */
class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'task_id';

    /**
     * @var string
     */
    protected $_eventPrefix = 'creationlabs_wisexmlexport_task_collection';

    /**
     * @var string
     */
    protected $_eventObject = 'task_collection';

    /**
     * Define resource model
     *
     * @return void
     * @author CreationLabs
     */
    protected function _construct()
    {
        $this->_init(
            Task::class,
            TaskResourceModel::class
        );
    }

}
