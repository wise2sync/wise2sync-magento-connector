<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\ResourceModel\Task;

use CreationLabs\WiseXmlImport\Model\ResourceModel\Task as TaskResourceModel;
use CreationLabs\WiseXmlImport\Model\Task;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected $_idFieldName = 'task_id';

    protected function _construct(): void
    {
        $this->_init(Task::class, TaskResourceModel::class);
    }
}
