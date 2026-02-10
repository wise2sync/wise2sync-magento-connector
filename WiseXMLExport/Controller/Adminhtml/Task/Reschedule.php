<?php

namespace CreationLabs\WiseXMLExport\Controller\Adminhtml\Task;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use CreationLabs\WiseXMLExport\Api\TaskmanagerInterface;

class Reschedule extends Action
{
    private TaskmanagerInterface $taskManager;

    public function __construct(
        Context $context,
        TaskManagerInterface $taskManager
    ) {
        $this->taskManager = $taskManager;

        parent::__construct($context);
    }

    /**
     * @return Redirect
     * @author CreationLabs
     */
    public function execute(): Redirect
    {
        try {
            $this->taskManager->cleanPendingTasks();
            $this->taskManager->scheduleTasks();

            $this->messageManager->addSuccessMessage(__('Tasks have been rescheduled.'));
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Failed to reschedule tasks.'));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
