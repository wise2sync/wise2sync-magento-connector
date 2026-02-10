<?php

namespace CreationLabs\WiseXmlImport\Controller\Adminhtml\Task;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use CreationLabs\WiseXmlImport\Api\TaskManagerInterface;

class Reschedule extends Action
{
    private TaskManagerInterface $taskManager;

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
        } catch (LocalizedException|Exception $e) {
            $this->messageManager->addErrorMessage(__('Failed to reschedule tasks.'));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
