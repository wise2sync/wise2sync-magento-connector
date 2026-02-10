<?php

declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Controller\Adminhtml\Profile;

use CreationLabs\WiseXml\lib\Cron\CronExpression;
use CreationLabs\WiseXMLExport\Api\Data\ProfileInterface;
use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;
use CreationLabs\WiseXMLExport\Api\TaskRepositoryInterface as TaskRepository;
use CreationLabs\WiseXMLExport\Model\Profile;
use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;

class Save extends Action
{
    /**
     * @var DataPersistorInterface
     */
    protected $dataPersistor;

    /**
     * @var TaskRepository
     */
    private $taskRepository;

    /**
     * @var SearchCriteriaBuilder
     */
    private $searchCriteriaBuilder;

    public function __construct(
        Context $context,
        DataPersistorInterface $dataPersistor,
        TaskRepository $taskRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
        $this->dataPersistor = $dataPersistor;
        $this->taskRepository = $taskRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;

        parent::__construct($context);
    }
    private function getConfigValue(array $data, string $key): string
    {
        return isset($data[$key]) ? implode(',', $data[$key]) : '';
    }
    /**
     * Save action
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute(): ResultInterface
    {
        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();

        if ($data = $this->getRequest()->getPostValue()) {
            $id = $this->getRequest()->getParam(ProfileInterface::PROFILE_ID);

            // TODO: use repository
            $model = $this->_objectManager->create(Profile::class)->load($id);

            if ($id && !$model->getId()) {
                $this->messageManager->addErrorMessage(__('This Profile no longer exists.'));
                return $resultRedirect->setPath('*/*/');
            }

            try {
                if (!CronExpression::isValidExpression($data[ProfileInterface::CRON])) {
                    throw new LocalizedException(new Phrase(__('Cron expression is invalid')));
                }

                $data[ProfileInterface::FILTER_WEBSITE] = $this->getConfigValue($data, ProfileInterface::FILTER_WEBSITE);
                $data[ProfileInterface::FILTER_STATUS] = $this->getConfigValue($data, ProfileInterface::FILTER_STATUS);
                $data[ProfileInterface::FILTER_VISIBILITY] = $this->getConfigValue($data, ProfileInterface::FILTER_VISIBILITY);
                $data[ProfileInterface::FILTER_PRODUCT_TYPE] = $this->getConfigValue($data, ProfileInterface::FILTER_PRODUCT_TYPE);
                $data[ProfileInterface::EXPORT_ATTRIBUTES] = $this->getConfigValue($data, ProfileInterface::EXPORT_ATTRIBUTES);
                $data[ProfileInterface::EXPORT_MULTISTORE_STORES] = $this->getConfigValue($data, ProfileInterface::EXPORT_MULTISTORE_STORES);
                $data[ProfileInterface::EXPORT_MULTISTORE_ATTRIBUTES] = $this->getConfigValue($data, ProfileInterface::EXPORT_MULTISTORE_ATTRIBUTES);

                if (!$data[ProfileInterface::HASH]) {
                    $data[ProfileInterface::HASH] = md5((string) time());
                }

                $data[ProfileInterface::CREATED_AT] = $model->getData(ProfileInterface::CREATED_AT) ?? date('Y-m-d H:i:s');
                $data[ProfileInterface::UPDATED_AT] = date('Y-m-d H:i:s');

                // TODO: use repository
                $model->setData($data)->save();

                $this->messageManager->addSuccessMessage(__('You saved the Profile.'));

                // TODO: create new repository method to get certain tasks
                $tasks = $this->taskRepository->getList($this->searchCriteriaBuilder
                    ->addFilter(ProfileInterface::PROFILE_ID, $model->getId())
                    ->addFilter(TaskInterface::STATE, TaskInterface::STATE_PENDING)
                    ->create())
                    ->getItems();

                if (count($tasks) > 0) {
                    foreach ($tasks as $task) {
                        $this->taskRepository->delete($task);
                    }

                    $this->messageManager->addSuccessMessage(
                        __('%1 pending tasks associated with this profile have been deleted', count($tasks))
                    );
                }

                $this->dataPersistor->clear('creationlabs_wisexmlexport_profile');

                if ($this->getRequest()->getParam('back')) {
                    return $resultRedirect->setPath('*/*/edit', [ProfileInterface::PROFILE_ID => $model->getId()]);
                }
                return $resultRedirect->setPath('*/*/');
            } catch (LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (Exception $e) {
                $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the Profile.'));
                $this->messageManager->addExceptionMessage($e, $e->getMessage());
            }

            $this->dataPersistor->set('creationlabs_wisexmlexport_profile', $data);

            return $resultRedirect->setPath(
                '*/*/edit',
                [ProfileInterface::PROFILE_ID => $this->getRequest()->getParam(ProfileInterface::PROFILE_ID)]
            );
        }

        return $resultRedirect->setPath('*/*/');
    }
}

