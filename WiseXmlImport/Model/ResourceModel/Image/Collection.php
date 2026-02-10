<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\ResourceModel\Image;

use CreationLabs\WiseXmlImport\Model\Image;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Image as ImageResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected $_idFieldName = 'image_id';

    protected $_eventPrefix = 'creationlabs_wisexmlimport_image_collection';

    protected $_eventObject = 'image_collection';

    /**
     * Define resource model
     *
     * @return void
     * @author CreationLabs
     */
    protected function _construct()
    {
        $this->_init(Image::class, ImageResourceModel::class);
    }
}
