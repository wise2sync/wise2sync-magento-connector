<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model;

use CreationLabs\WiseXMLExport\Api\Data\ProfileInterface;
use CreationLabs\WiseXMLExport\Api\Data\ProfileInterfaceFactory;
use CreationLabs\WiseXMLExport\Model\ResourceModel\Profile\Collection;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;

/**
 * Class Profile
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model
 */
class Profile extends AbstractModel
{

    /**
     * @var ProfileInterfaceFactory
     */
    protected $profileDataFactory;

    /**
     * @var DataObjectHelper
     */
    protected $dataObjectHelper;

    /**
     * @var string
     */
    protected $_eventPrefix = 'creationlabs_wisexmlexport_profile';

    /**
     * @param Context $context
     * @param Registry $registry
     * @param ProfileInterfaceFactory $profileDataFactory
     * @param DataObjectHelper $dataObjectHelper
     * @param ResourceModel\Profile $resource
     * @param Collection $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ProfileInterfaceFactory $profileDataFactory,
        DataObjectHelper $dataObjectHelper,
        ResourceModel\Profile $resource,
        Collection $resourceCollection,
        array $data = []
    ) {
        $this->profileDataFactory = $profileDataFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Retrieve profile model with profile data
     * @return ProfileInterface
     */
    public function getDataModel(): ProfileInterface
    {
        $profileData = $this->getData();

        $profileDataObject = $this->profileDataFactory->create();
        $this->dataObjectHelper->populateWithArray(
            $profileDataObject,
            $profileData,
            ProfileInterface::class
        );

        return $profileDataObject;
    }
}

