<?php
namespace CreationLabs\WiseXMLExport\Controller\Export;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\View\Result\PageFactory;
use CreationLabs\WiseXMLExport\Model\Export\Json as Export;
use Magento\Framework\App\Response\Http\FileFactory;

/**
 * Class Index
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Controller\Export\Index
 */
class Json extends Action
{
    /**
     * @var PageFactory
     */
    protected $_pageFactory;

    /**
     * @var Http
     */
    private $request;

    /**
     * @var ResultFactory
     */
    protected $resultFactory;

    /**
     * @var Export
     */
    private $export;
    private FileFactory $fileFactory;

    /**
     * Json constructor.
     *
     * @param Context       $context
     * @param PageFactory   $pageFactory
     * @param Http          $request
     * @param ResultFactory $resultFactory
     * @param Export        $export
     * @param FileFactory   $fileFactory
     */
    public function __construct(
        Context $context,
        PageFactory $pageFactory,
        Http $request,
        ResultFactory $resultFactory,
        Export $export,
        FileFactory $fileFactory
    ) {
        $this->_pageFactory  = $pageFactory;
        $this->request       = $request;
        $this->resultFactory = $resultFactory;
        $this->export        = $export;
        $this->fileFactory = $fileFactory;

        parent::__construct($context);
    }

    public function execute()
    {
        $hash = $this->request->getParam('hash');

        if (!$hash) {
            $this->messageManager->addErrorMessage(__('Please provide the file hash.'));
            return $this->_redirect('/');
        }

        $exportFilePath = $this->export->getFullFilePath($hash);

        if (!file_exists($exportFilePath)) {
            $this->messageManager->addErrorMessage(__('Incorrect file hash or export hasn’t run yet.'));
            return $this->_redirect('/');
        }

        $fileName = basename($exportFilePath);

        return $this->fileFactory->create(
            $fileName,
            [
                'type'  => 'filename',
                'value' => 'wisexml/' . $fileName,
                'rm'    => false,
            ],
            DirectoryList::VAR_DIR,
            'application/json'
        );
    }
}
