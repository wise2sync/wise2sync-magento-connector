<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Class Profile
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model\ResourceModel
 */
class Profile extends AbstractDb
{

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('creationlabs_wisexmlexport_profile', 'profile_id');
    }
}

