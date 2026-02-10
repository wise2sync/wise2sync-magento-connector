<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Controller\Adminhtml\Profile;

use CreationLabs\WiseXml\lib\Cron\CronExpression;
use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use CreationLabs\WiseXmlImport\Api\Data\ProfileInterfaceFactory;
use CreationLabs\WiseXmlImport\Api\ProfileRepositoryInterface;
use CreationLabs\WiseXmlImport\Api\TaskRepositoryInterface;
use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;

class Save extends Action
{
    public function __construct(
        Context $context,
        protected readonly DataPersistorInterface $dataPersistor,
        private readonly ProfileRepositoryInterface $profileRepository,
        private readonly ProfileInterfaceFactory $profileInterfaceFactory,
        private readonly TaskRepositoryInterface $taskRepository
    ) {
        parent::__construct($context);
    }

    /**
     * @return ResultInterface
     * @author CreationLabs
     */
    public function execute(): ResultInterface
    {
        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $isNewProfile = false;

        if ($data = $this->getRequest()->getPostValue()) {
            $id = $this->getRequest()->getParam(ProfileInterface::PROFILE_ID);

            try {
                $profile = $this->profileRepository->get((int) $id);
            } catch (NoSuchEntityException $e) {
                if ($id) {
                    $this->messageManager->addErrorMessage(__('This Profile no longer exists.'));

                    return $resultRedirect->setPath('*/*/');
                }

                $profile = $this->profileInterfaceFactory->create();
                $isNewProfile = true;
            }

            try {
                if (!CronExpression::isValidExpression($data[ProfileInterface::CRON])) {
                    throw new LocalizedException(new Phrase(__('Cron expression is invalid')));
                }

                $data[ProfileInterface::IMPORT_WEBSITES_LIST] = array_key_exists(
                    ProfileInterface::IMPORT_WEBSITES_LIST,
                    $data
                ) ? implode(',', (array) $data[ProfileInterface::IMPORT_WEBSITES_LIST]) : '';

                $data[ProfileInterface::IMPORT_ATTRIBUTES] = array_key_exists(
                    ProfileInterface::IMPORT_ATTRIBUTES,
                    $data
                ) ? implode(',', (array) $data[ProfileInterface::IMPORT_ATTRIBUTES]) : '';

                $data[ProfileInterface::SOURCES_TO_RESET] = array_key_exists(
                    ProfileInterface::SOURCES_TO_RESET,
                    $data
                ) ? implode(',', (array) $data[ProfileInterface::SOURCES_TO_RESET]) : '';

                $profile->setData($data);

                $this->profileRepository->save($profile);
                $this->messageManager->addSuccessMessage(__('You saved the Import Profile.'));
                $this->dataPersistor->clear('creationlabs_wisexmlimport_profile');

                if (!$isNewProfile) {
                    $this->taskRepository->deleteByProfileId($profile->getProfileId(), true, true);
                    $this->messageManager->addSuccessMessage(__('Pending tasks for this profile have been removed.'));
                }

                if ($this->getRequest()->getParam('back')) {
                    return $resultRedirect->setPath(
                        '*/*/edit',
                        [ProfileInterface::PROFILE_ID => $profile->getProfileId()]
                    );
                }

                return $resultRedirect->setPath('*/*/');
            } catch (LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (Exception $e) {
                $this->messageManager->addExceptionMessage(
                    $e,
                    __('Something went wrong while saving the Import Profile.')
                );

                $this->messageManager->addExceptionMessage($e, $e->getMessage());
            }

            $this->dataPersistor->set('creationlabs_wisexmlimport_profile', $data);

            return $resultRedirect->setPath(
                '*/*/edit',
                [ProfileInterface::PROFILE_ID => $this->getRequest()->getParam(ProfileInterface::PROFILE_ID)]
            );
        }

        return $resultRedirect->setPath('*/*/');
    }
}

