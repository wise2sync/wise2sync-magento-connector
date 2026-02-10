<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Controller\Adminhtml\Profile;

use CreationLabs\WiseXmlImport\Api\ProfileRepositoryInterface;
use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;

class InlineEdit extends Action
{
    protected JsonFactory $jsonFactory;
    private ProfileRepositoryInterface $profileRepository;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        ProfileRepositoryInterface $profileRepository
    ) {
        $this->jsonFactory = $jsonFactory;
        $this->profileRepository = $profileRepository;

        parent::__construct($context);
    }

    /**
     * @return ResultInterface
     * @author CreationLabs
     */
    public function execute(): ResultInterface
    {
        $resultJson = $this->jsonFactory->create();
        $error = false;
        $messages = [];

        if ($this->getRequest()->getParam('isAjax')) {
            $postItems = $this->getRequest()->getParam('items', []);

            if (!count($postItems)) {
                $messages[] = __('Please correct the data sent.');
                $error = true;
            } else {
                foreach (array_keys($postItems) as $modelId) {
                    try {
                        $profile = $this->profileRepository->get($modelId);
                        $profile->setData(array_merge($profile->getData(), $postItems[$modelId]));

                        $this->profileRepository->save($profile);
                    } catch (Exception $e) {
                        $messages[] = "[Import Profile ID: {$modelId}]  {$e->getMessage()}";
                        $error = true;
                    }
                }
            }
        }

        return $resultJson->setData([
            'messages' => $messages,
            'error' => $error
        ]);
    }
}

