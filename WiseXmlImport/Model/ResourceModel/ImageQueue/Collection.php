<?php
declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\ResourceModel\ImageQueue;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use CreationLabs\WiseXmlImport\Model\ImageQueue as ImageQueueModel;
use CreationLabs\WiseXmlImport\Model\ResourceModel\ImageQueue as ImageQueueResource;

class Collection extends AbstractCollection
{
    protected $_idFieldName = 'queue_id';
    protected $_eventPrefix = 'creationlabs_wisexmlimport_image_queue_collection';
    protected $_eventObject = 'image_queue_collection';

    protected function _construct(): void
    {
        $this->_init(ImageQueueModel::class, ImageQueueResource::class);
    }

    /** Helpers */
    public function addSkuFilter(string $sku): self
    {
        return $this->addFieldToFilter('sku', $sku);
    }
}
