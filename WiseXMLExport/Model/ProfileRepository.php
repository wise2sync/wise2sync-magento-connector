<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model;

use CreationLabs\WiseXMLExport\Api\Data\ProfileInterface;
use CreationLabs\WiseXMLExport\Api\Data\ProfileInterfaceFactory;
use CreationLabs\WiseXMLExport\Api\Data\ProfileSearchResultsInterfaceFactory;
use CreationLabs\WiseXMLExport\Api\ProfileRepositoryInterface;
use CreationLabs\WiseXMLExport\Model\ResourceModel\Profile as ResourceProfile;
use CreationLabs\WiseXMLExport\Model\ResourceModel\Profile\CollectionFactory as ProfileCollectionFactory;
use CreationLabs\WiseXMLExport\Api\Data\ProfileSearchResultsInterface;
use Exception;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Api\ExtensibleDataObjectConverter;
use Magento\Framework\Api\ExtensionAttribute\JoinProcessorInterface;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaBuilderFactory;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Reflection\DataObjectProcessor;

/**
 * Class ProfileRepository
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model
 */
class ProfileRepository implements ProfileRepositoryInterface
{

    /**
     * @var ResourceProfile
     */
    protected $resource;

    /**
     * @var ProfileFactory
     */
    protected $profileFactory;

    /**
     * @var ProfileCollectionFactory
     */
    protected $profileCollectionFactory;

    /**
     * @var ProfileSearchResultsInterfaceFactory
     */
    protected $searchResultsFactory;

    /**
     * @var DataObjectHelper
     */
    protected $dataObjectHelper;

    /**
     * @var DataObjectProcessor
     */
    protected $dataObjectProcessor;

    /**
     * @var ProfileInterfaceFactory
     */
    protected $dataProfileFactory;

    /**
     * @var JoinProcessorInterface
     */
    protected $extensionAttributesJoinProcessor;

    /**
     * @var CollectionProcessorInterface
     */
    private $collectionProcessor;

    /**
     * @var ExtensibleDataObjectConverter
     */
    protected $extensibleDataObjectConverter;
    private SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory;
    private SortOrderBuilder $sortOrderBuilder;

    /**
     * @param ResourceProfile $resource
     * @param ProfileFactory $profileFactory
     * @param ProfileInterfaceFactory $dataProfileFactory
     * @param ProfileCollectionFactory $profileCollectionFactory
     * @param ProfileSearchResultsInterfaceFactory $searchResultsFactory
     * @param DataObjectHelper $dataObjectHelper
     * @param DataObjectProcessor $dataObjectProcessor
     * @param CollectionProcessorInterface $collectionProcessor
     * @param JoinProcessorInterface $extensionAttributesJoinProcessor
     * @param ExtensibleDataObjectConverter $extensibleDataObjectConverter
     */
    public function __construct(
        ResourceProfile $resource,
        ProfileFactory $profileFactory,
        ProfileInterfaceFactory $dataProfileFactory,
        ProfileCollectionFactory $profileCollectionFactory,
        ProfileSearchResultsInterfaceFactory $searchResultsFactory,
        DataObjectHelper $dataObjectHelper,
        DataObjectProcessor $dataObjectProcessor,
        CollectionProcessorInterface $collectionProcessor,
        JoinProcessorInterface $extensionAttributesJoinProcessor,
        ExtensibleDataObjectConverter $extensibleDataObjectConverter,
        SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory,
        SortOrderBuilder $sortOrderBuilder
    ) {
        $this->resource = $resource;
        $this->profileFactory = $profileFactory;
        $this->profileCollectionFactory = $profileCollectionFactory;
        $this->searchResultsFactory = $searchResultsFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        $this->dataProfileFactory = $dataProfileFactory;
        $this->dataObjectProcessor = $dataObjectProcessor;
        $this->collectionProcessor = $collectionProcessor;
        $this->extensionAttributesJoinProcessor = $extensionAttributesJoinProcessor;
        $this->extensibleDataObjectConverter = $extensibleDataObjectConverter;
        $this->searchCriteriaBuilderFactory = $searchCriteriaBuilderFactory;
        $this->sortOrderBuilder = $sortOrderBuilder;
    }

    /**
     * {@inheritdoc}
     */
    public function save(ProfileInterface $profile)
    {
        $profileData = $this->extensibleDataObjectConverter->toNestedArray(
            $profile,
            [],
            ProfileInterface::class
        );

        $profileModel = $this->profileFactory->create()->setData($profileData);

        try {
            $this->resource->save($profileModel);
        } catch (Exception $exception) {
            throw new CouldNotSaveException(__(
                'Could not save the profile: %1',
                $exception->getMessage()
            ));
        }
        return $profileModel->getDataModel();
    }

    /**
     * {@inheritdoc}
     */
    public function get($profileId)
    {
        $profile = $this->profileFactory->create();
        $this->resource->load($profile, $profileId);
        if (!$profile->getId()) {
            throw new NoSuchEntityException(__('Profile with id "%1" does not exist.', $profileId));
        }
        return $profile->getDataModel();
    }

    /**
     * {@inheritdoc}
     */
    public function getList(SearchCriteriaInterface $criteria)
    {
        $collection = $this->profileCollectionFactory->create();

        $this->collectionProcessor->process($criteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($criteria);

        $items = [];
        foreach ($collection as $model) {
            $items[] = $model->getDataModel();
        }

        $searchResults->setItems($items);
        $searchResults->setTotalCount($collection->getSize());
        return $searchResults;
    }

    /**
     * {@inheritdoc}
     */
    public function delete(ProfileInterface $profile)
    {
        try {
            $profileModel = $this->profileFactory->create();
            $this->resource->load($profileModel, $profile->getProfileId());
            $this->resource->delete($profileModel);
        } catch (Exception $exception) {
            throw new CouldNotDeleteException(__(
                'Could not delete the Profile: %1',
                $exception->getMessage()
            ));
        }
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function deleteById($profileId)
    {
        return $this->delete($this->get($profileId));
    }


    /**
     * @throws LocalizedException
     */
    public function getEnabled(bool $prioritized = true)
    {
        $searchCriteriaBuilder = $this->searchCriteriaBuilderFactory->create();
        $searchCriteriaBuilder
            ->addFilter('status', 1, 'eq')
            ->setSortOrders(
                [
                    $this->sortOrderBuilder
                        ->setField('priority')
                        ->setDirection('ASC')
                        ->create()
                ]
            );
        $searchCriteria = $searchCriteriaBuilder->create();
        return $this->getList($searchCriteria);
    }
}

