<?php
namespace CreationLabs\WiseXMLExport\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;

/**
 * Class Task
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model\ResourceModel
 */
class Task extends AbstractDb
{
    /**
     * Constructor
     *
     * @param Context $context
     */
    public function __construct(Context $context) {
        parent::__construct($context);
    }

    protected function _construct()
    {
        $this->_init('creationlabs_wisexmlexport_task', 'task_id');
    }
}
