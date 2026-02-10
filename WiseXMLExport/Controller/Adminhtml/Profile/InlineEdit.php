<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Controller\Adminhtml\Profile;

use CreationLabs\WiseXMLExport\Model\Profile;
use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Class InlineEdit
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Controller\Adminhtml\Profile
 */
class InlineEdit extends Action
{

    protected $jsonFactory;

    /**
     * @param Context $context
     * @param JsonFactory $jsonFactory
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
    }

    /**
     * Inline edit action
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $resultJson = $this->jsonFactory->create();
        $error = false;
        $messages = [];

        if ($this->getRequest()->getParam('isAjax')) {
            $postItems = $this->getRequest()->getParam('items', []);
            if (count($postItems)) {
                foreach (array_keys($postItems) as $modelid) {
                    /** @var Profile $model */
                    $model = $this->_objectManager->create(Profile::class)->load($modelid);

                    $data = $postItems[$modelid];
                    $data['updated_at'] = date('Y-m-d H:i:s');

                    try {
                        $model->setData(array_merge($model->getData(), $data));
                        $model->save();
                    } catch (Exception $e) {
                        $messages[] = "[Profile ID: {$modelid}]  {$e->getMessage()}";
                        $error = true;
                    }
                }
            } else {
                $messages[] = __('Please correct the data sent.');
                $error = true;
            }
        }

        return $resultJson->setData([
            'messages' => $messages,
            'error' => $error
        ]);
    }
}

