<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Controller\Adminhtml\Profile;

use CreationLabs\WiseXmlImport\Api\ProfileRepositoryInterface;
use CreationLabs\WiseXmlImport\Api\TaskRepositoryInterface;
use CreationLabs\WiseXmlImport\Controller\Adminhtml\Profile;
use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;

class Delete extends Profile
{
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        private readonly ProfileRepositoryInterface $profileRepository,
        private readonly TaskRepositoryInterface $taskRepository
    ) {
        parent::__construct($context, $coreRegistry);
    }

    /**
     * @return ResultInterface
     * @author CreationLabs
     */
    public function execute(): ResultInterface
    {
        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();

        if ($id = $this->getRequest()->getParam('profile_id')) {
            try {
                $profile = $this->profileRepository->get($id);
                $this->profileRepository->delete($profile);
                $this->messageManager->addSuccessMessage(__('You deleted the Import Profile.'));

                $this->taskRepository->deleteByProfileId($id);
                $this->messageManager->addSuccessMessage(__('Pending tasks for this profile have been removed.'));

                return $resultRedirect->setPath('*/*/');
            } catch (Exception $e) {
                $this->messageManager->addErrorMessage($e->getMessage());

                return $resultRedirect->setPath('*/*/edit', ['profile_id' => $id]);
            }
        }

        $this->messageManager->addErrorMessage(__('We can\'t find a Import Profile to delete.'));

        return $resultRedirect->setPath('*/*/');
    }
}

