<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model\ResourceModel\Profile;

use CreationLabs\WiseXMLExport\Model\Profile;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use CreationLabs\WiseXMLExport\Model\ResourceModel\Profile as ProfileResourceModel;

/**
 * Class Collection
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model\ResourceModel\Profile
 */
class Collection extends AbstractCollection
{

    /**
     * @var string
     */
    protected $_idFieldName = 'profile_id';

    /**
     * Define resource model
     *
     * @return void
     * @author CreationLabs
     */
    protected function _construct()
    {
        $this->_init(
            Profile::class,
            ProfileResourceModel::class
        );
    }
}

