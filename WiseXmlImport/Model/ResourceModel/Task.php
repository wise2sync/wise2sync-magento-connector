<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Task extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('creationlabs_wisexmlimport_task', 'task_id');
    }
}
