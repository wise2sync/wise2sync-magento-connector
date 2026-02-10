<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Controller\Adminhtml\Profile;

use CreationLabs\WiseXmlImport\Controller\Adminhtml\Profile;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\ForwardFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;

class NewAction extends Profile
{
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        protected readonly ForwardFactory $resultForwardFactory
    ) {
        parent::__construct($context, $coreRegistry);
    }

    /**
     * @return ResultInterface
     * @author CreationLabs
     */
    public function execute(): ResultInterface
    {
        $resultForward = $this->resultForwardFactory->create();

        return $resultForward->forward('edit');
    }
}

