<?php

namespace CreationLabs\WiseXmlImport\Controller\Adminhtml\Task;

use CreationLabs\WiseXmlImport\Api\TaskManagerInterface;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;

class Kill extends Action
{
    private TaskManagerInterface $taskManager;

    public function __construct(
        Context $context,
        TaskManagerInterface $taskManager
    ) {
        $this->taskManager = $taskManager;

        parent::__construct($context);
    }

    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed('CreationLabs_WiseXmlImport::Task');
    }

    public function execute()
    {
        $id = (int) $this->getRequest()->getParam('id');

        try {
            if ($id) {
                $this->taskManager->killTaskFromAdmin($id);
                $this->messageManager->addSuccessMessage(__('Task %1 killed.', $id));
            } else {
                $this->messageManager->addErrorMessage(__('Task ID missing.'));
            }
        } catch (\Throwable $e) {
            $fullMessage = __(
                'Failed to kill task %1. Error: %2',
                $id,
                substr($e->getMessage(), 0, 255) . '... For more info, check the import log.');
            $this->messageManager->addErrorMessage(__($fullMessage));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
