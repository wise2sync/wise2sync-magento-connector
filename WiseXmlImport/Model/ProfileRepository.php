<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use CreationLabs\WiseXmlImport\Api\Data\ProfileInterfaceFactory;
use CreationLabs\WiseXmlImport\Api\Data\ProfileSearchResultsInterface;
use CreationLabs\WiseXmlImport\Api\Data\ProfileSearchResultsInterfaceFactory;
use CreationLabs\WiseXmlImport\Api\ProfileRepositoryInterface;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Profile as ResourceProfile;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Profile\CollectionFactory as ProfileCollectionFactory;
use Exception;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaBuilderFactory;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

class ProfileRepository implements ProfileRepositoryInterface
{
    protected ProfileInterfaceFactory $profileFactory;

    protected ProfileSearchResultsInterfaceFactory $searchResultsFactory;

    protected ProfileCollectionFactory $profileCollectionFactory;

    protected ResourceProfile $resource;

    protected CollectionProcessorInterface $collectionProcessor;

    private SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory;

    private SortOrderBuilder $sortOrderBuilder;

    public function __construct(
        ResourceProfile $resource,
        ProfileInterfaceFactory $profileFactory,
        ProfileCollectionFactory $profileCollectionFactory,
        ProfileSearchResultsInterfaceFactory $searchResultsFactory,
        CollectionProcessorInterface $collectionProcessor,
        SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory,
        SortOrderBuilder $sortOrderBuilder
    ) {
        $this->resource = $resource;
        $this->profileFactory = $profileFactory;
        $this->profileCollectionFactory = $profileCollectionFactory;
        $this->searchResultsFactory = $searchResultsFactory;
        $this->collectionProcessor = $collectionProcessor;
        $this->searchCriteriaBuilderFactory = $searchCriteriaBuilderFactory;
        $this->sortOrderBuilder = $sortOrderBuilder;
    }

    /**
     * @param ProfileInterface $profile
     * @return ProfileInterface
     * @throws CouldNotSaveException
     * @author CreationLabs
     */
    public function save(ProfileInterface $profile): ProfileInterface
    {
        try {
            $this->resource->save($profile);
        } catch (Exception $exception) {
            throw new CouldNotSaveException(__(
                'Could not save the import profile: %1',
                $exception->getMessage()
            ));
        }

        return $profile;
    }

    /**
     * @param $profileId
     * @return ProfileInterface
     * @throws NoSuchEntityException
     * @author CreationLabs
     */
    public function get($profileId): ProfileInterface
    {
        $profile = $this->profileFactory->create();
        $this->resource->load($profile, $profileId);

        if (!$profile->getId()) {
            throw new NoSuchEntityException(__('Import profile with id "%1" does not exist.', $profileId));
        }

        return $profile;
    }


    /**
     * @param SearchCriteriaInterface $searchCriteria
     * @return ProfileSearchResultsInterface
     * @author CreationLabs
     */
    public function getList(SearchCriteriaInterface $searchCriteria): ProfileSearchResultsInterface
    {
        $collection = $this->profileCollectionFactory->create();

        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);

        $items = [];

        foreach ($collection as $model) {
            $items[] = $model;
        }

        $searchResults->setItems($items);
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    /**
     * @param ProfileInterface $profile
     * @return bool
     * @throws CouldNotDeleteException
     * @author CreationLabs
     */
    public function delete(ProfileInterface $profile): bool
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
     * @param int $profileId
     * @return bool
     * @throws CouldNotDeleteException
     * @throws NoSuchEntityException
     * @author CreationLabs
     */
    public function deleteById(int $profileId): bool
    {
        return $this->delete($this->get($profileId));
    }

    /**
     * @param bool $prioritized
     * @return ProfileSearchResultsInterface
     * @author CreationLabs
     */
    public function getEnabled(bool $prioritized = true): ProfileSearchResultsInterface
    {
        $searchCriteriaBuilder = $this->searchCriteriaBuilderFactory->create();
        $searchCriteriaBuilder->addFilter('status', 1);

        if ($prioritized) {
            $searchCriteriaBuilder->setSortOrders(
                [
                    $this->sortOrderBuilder->setField(ProfileInterface::PRIORITY)
                        ->setDirection('ASC')
                        ->create(),
                    $this->sortOrderBuilder->setField(ProfileInterface::PROFILE_ID)
                        ->setDirection('ASC')
                        ->create()
                ]
            );
        }

        $searchCriteria = $searchCriteriaBuilder->create();

        return $this->getList($searchCriteria);
    }
}

