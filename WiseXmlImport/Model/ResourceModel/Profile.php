<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\ResourceModel;

use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Profile extends AbstractDb
{
    /**
     * @return void
     * @author CreationLabs
     */
    protected function _construct(): void
    {
        $this->_init('creationlabs_wisexmlimport_profile', ProfileInterface::PROFILE_ID);
    }
}

