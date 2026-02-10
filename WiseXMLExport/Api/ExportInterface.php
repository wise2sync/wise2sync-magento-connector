<?php

namespace CreationLabs\WiseXMLExport\Api;

use CreationLabs\WiseXMLExport\Api\Data\ProfileInterface;
use Magento\Framework\Exception\FileSystemException;
use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;

/**
 * Interface ExportInterface
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Api
 */
interface ExportInterface
{
    public const FLAG_FILE = 'wisexml_export.flag';
    public const MANDATORY_ATTRIBUTES = [
        'sku',
        'name',
        'description',
        'price',
        'quantity_and_stock_status',
        'type_id',
        'url_key',
        'updated_at',
        'supplier',
        'manufacturer'
    ];

    public const VISIBILITY_LABELS = [
        '1' => 'Not visible individually',
        '2' => 'Visible only in catalog',
        '3' => 'Visible only in search results',
        '4' => 'Visible in both catalog and search',
    ];

    public const BATCH_SIZE = 2000;
    /**
     * Run exporter
     *
     * @param TaskInterface $task
     *
     * @return void;
     * @throws FileSystemException
     * @author CreationLabs
     */
    public function run(TaskInterface $task): void;
}
