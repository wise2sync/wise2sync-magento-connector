<?php

namespace CreationLabs\WiseXMLExport\Controller\Adminhtml\Profile;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;
use Magento\Backend\Model\View\Result\Redirect;
use CreationLabs\WiseXMLExport\Api\TaskmanagerInterface as TaskManager;

/**
 * Class Schedule
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Controller\Adminhtml\Profile
 */
class Schedule extends Action
{
    protected $resultPageFactory = false;

    private $taskManager;

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param TaskManager $taskManager
     *
     * @author CreationLabs
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        TaskManager $taskManager
    ) {
        parent::__construct($context);

        $this->resultPageFactory = $resultPageFactory;
        $this->taskManager = $taskManager;
    }

    /**
     * @return ResultInterface|ResponseInterface
     * @author CreationLabs
     */
    public function execute()
    {
        if ($id = $this->getRequest()->getParam('profile_id')) {
            $this->taskManager->scheduleNow($id);
            $this->messageManager->addSuccessMessage(__('Task has been scheduled.'));
        } else {
            $this->messageManager->addErrorMessage(__('Profile id missing.'));
        }

        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        return $resultRedirect->setPath('*/*/');
    }
}
