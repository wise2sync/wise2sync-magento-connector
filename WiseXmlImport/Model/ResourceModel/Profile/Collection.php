<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\ResourceModel\Profile;

use CreationLabs\WiseXmlImport\Model\Profile;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Profile as ProfileResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    /** @var string */
    protected $_idFieldName = 'profile_id';

    /**
     * @return void
     * @author CreationLabs
     */
    protected function _construct(): void
    {
        $this->_init(Profile::class, ProfileResourceModel::class);
    }
}

