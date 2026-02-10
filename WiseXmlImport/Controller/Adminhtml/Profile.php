<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\Registry;

abstract class Profile extends Action
{
//    public const ADMIN_RESOURCE = 'CreationLabs_WiseXmlImport::top_level';
    public const ADMIN_RESOURCE = 'CreationLabs_WiseXmlImport::Profile';

    /** TODO: do not use registry */
    protected Registry $_coreRegistry;

    /**
     * @param Context $context
     * @param Registry $coreRegistry
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry
    ) {
        $this->_coreRegistry = $coreRegistry;

        parent::__construct($context);
    }

    /**
     * Init page
     *
     * @param Page $resultPage
     * @return Page
     */
    public function initPage(Page $resultPage): Page
    {
        $resultPage->setActiveMenu(self::ADMIN_RESOURCE)
            ->addBreadcrumb(__('Wise2Sync Import'), __('Wise2Sync Import'))
            ->addBreadcrumb(__('Profile'), __('Profile'));

        return $resultPage;
    }
}

