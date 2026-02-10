<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Controller\Adminhtml\Profile;

use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;
use CreationLabs\WiseXMLExport\Api\TaskRepositoryInterface as TaskRepository;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Api\SearchCriteriaBuilder;
use CreationLabs\WiseXMLExport\Controller\Adminhtml\Profile;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;

/**
 * Class Delete
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Controller\Adminhtml\Profile
 */
class Delete extends Profile
{
    /**
     * @var TaskRepository
     */
    private $taskRepository;

    /**
     * @var SearchCriteriaBuilder
     */
    private $searchCriteriaBuilder;

    /**
     * Delete constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param TaskRepository $taskRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        TaskRepository $taskRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
        $this->taskRepository = $taskRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;

        parent::__construct($context, $coreRegistry);
    }

    /**
     * Delete action
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();

        // check if we know what should be deleted
        $id = $this->getRequest()->getParam('profile_id');
        if ($id) {
            try {
                $model = $this->_objectManager->create(\CreationLabs\WiseXMLExport\Model\Profile::class);
                $model->load($id);
                $model->delete();

                /* Delete pending tasks */

                $tasks = $this->taskRepository->getList($this->searchCriteriaBuilder
                    ->addFilter(
                        'profile_id',
                        $id,
                        'eq'
                    )
                    ->create())
                    ->getItems();

                if (count($tasks) > 0) {
                    foreach ($tasks as $task) {
                        $this->taskRepository->delete($task);
                    }

                    $this->messageManager->addSuccessMessage(__('%1 tasks associated with this profile have been deleted', count($tasks)));
                }

                // display success message
                $this->messageManager->addSuccessMessage(__('You deleted the Profile.'));

                // go to grid
                return $resultRedirect->setPath('*/*/');
            } catch (\Exception $e) {
                // display error message
                $this->messageManager->addErrorMessage($e->getMessage());
                // go back to edit form
                return $resultRedirect->setPath('*/*/edit', ['profile_id' => $id]);
            }
        }
        // display error message
        $this->messageManager->addErrorMessage(__('We can\'t find a Profile to delete.'));
        // go to grid
        return $resultRedirect->setPath('*/*/');
    }
}

