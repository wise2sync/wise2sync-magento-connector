<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\Registry;

abstract class Profile extends Action
{
//    public const ADMIN_RESOURCE = 'CreationLabs_WiseXMLExport::top_level';
    public const ADMIN_RESOURCE = 'CreationLabs_WiseXMLExport::Profile';

    /** TODO: do not use registry */
    protected Registry $_coreRegistry;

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
            ->addBreadcrumb(__('WiseXML Export'), __('WiseXML Export'))
            ->addBreadcrumb(__('Profile'), __('Profile'));

        return $resultPage;
    }
}

