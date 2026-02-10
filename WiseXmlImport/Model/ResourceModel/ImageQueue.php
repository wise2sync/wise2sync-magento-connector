<?php
declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class ImageQueue extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('creationlabs_wisexmlimport_image_queue', 'queue_id');
    }
}
