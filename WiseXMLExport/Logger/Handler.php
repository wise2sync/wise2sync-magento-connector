<?php
namespace CreationLabs\WiseXMLExport\Logger;

use Magento\Framework\Logger\Handler\Base;
use Monolog\Logger;

/**
 * Class Handler
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Logger\Handler
 */
class Handler extends Base
{
    /**
     * Logging level
     * @var int
     */
    protected $loggerType = Logger::INFO;

    /**
     * File name
     * @var string
     */
    protected $fileName = '/var/log/wise_xml_export.log';
}
