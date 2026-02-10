<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use CreationLabs\WiseXmlImport\Api\Data\ProfileSearchResultsInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

interface ProfileRepositoryInterface
{
    /**
     * @param ProfileInterface $profile
     * @return ProfileInterface
     * @throws CouldNotSaveException
     * @author CreationLabs
     */
    public function save(ProfileInterface $profile): ProfileInterface;

    /**
     * @param $profileId
     * @return ProfileInterface
     * @throws NoSuchEntityException
     * @author CreationLabs
     */
    public function get($profileId): ProfileInterface;

    /**
     * @param SearchCriteriaInterface $searchCriteria
     * @return ProfileSearchResultsInterface
     * @author CreationLabs
     */
    public function getList(SearchCriteriaInterface $searchCriteria): ProfileSearchResultsInterface;

    /**
     * @param ProfileInterface $profile
     * @return bool
     * @throws CouldNotDeleteException
     * @author CreationLabs
     */
    public function delete(ProfileInterface $profile): bool;

    /**
     * @param int $profileId
     * @return bool
     * @throws CouldNotDeleteException
     * @throws NoSuchEntityException
     * @author CreationLabs
     */
    public function deleteById(int $profileId): bool;

    /**
     * @param bool $prioritized
     * @return ProfileSearchResultsInterface
     * @author CreationLabs
     */
    public function getEnabled(bool $prioritized = true): ProfileSearchResultsInterface;
}

