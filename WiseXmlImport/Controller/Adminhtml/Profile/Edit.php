<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Controller\Adminhtml\Profile;

use CreationLabs\WiseXmlImport\Api\Data\ProfileInterfaceFactory;
use CreationLabs\WiseXmlImport\Api\ProfileRepositoryInterface;
use CreationLabs\WiseXmlImport\Controller\Adminhtml\Profile;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;

class Edit extends Profile
{
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        protected readonly PageFactory $resultPageFactory,
        private readonly ProfileRepositoryInterface $profileRepository,
        private readonly ProfileInterfaceFactory $profileInterfaceFactory
    ) {
        parent::__construct($context, $coreRegistry);
    }

    /**
     * @return ResultInterface
     * @author CreationLabs
     */
    public function execute(): ResultInterface
    {
        if ($id = $this->getRequest()->getParam('profile_id')) {
            try {
                $profile = $this->profileRepository->get((int) $id);
            } catch (NoSuchEntityException $e) {
                $this->messageManager->addErrorMessage(__('This Import Profile no longer exists.'));

                /** @var Redirect $resultRedirect */
                $resultRedirect = $this->resultRedirectFactory->create();

                return $resultRedirect->setPath('*/*/');
            }
        } else {
            $profile = $this->profileInterfaceFactory->create();
        }

        $this->_coreRegistry->register('creationlabs_wisexmlimport_profile', $profile);

        /** @var Page $resultPage */
        $resultPage = $this->resultPageFactory->create();

        $this->initPage($resultPage)->addBreadcrumb(
            $id ? __('Edit Import Profile') : __('New Import Profile'),
            $id ? __('Edit Import Profile') : __('New Import Profile')
        );

        $resultPage->getConfig()->getTitle()->prepend(__('Import Profiles'));

        $resultPage->getConfig()->getTitle()->prepend($profile->getId()
            ? __('Edit Import Profile "%1"', $profile->getName()) : __('New Import Profile'));

        return $resultPage;
    }
}

