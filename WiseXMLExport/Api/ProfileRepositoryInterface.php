<?php

namespace CreationLabs\WiseXMLExport\Api;

use CreationLabs\WiseXMLExport\Api\Data\ProfileInterface;
use CreationLabs\WiseXMLExport\Api\Data\ProfileSearchResultsInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Interface ProfileRepositoryInterface
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Api
 */
interface ProfileRepositoryInterface
{
    /**
     * Save Profile
     *
     * @param ProfileInterface $profile
     *
     * @return ProfileInterface
     * @throws LocalizedException
     */
    public function save(ProfileInterface $profile);

    /**
     * Retrieve Profile
     *
     * @param string $entityId
     *
     * @return ProfileInterface
     * @throws LocalizedException
     */
    public function get($entityId);

    /**
     * Retrieve Profile matching the specified criteria.
     * @param SearchCriteriaInterface $searchCriteria
     * @return ProfileSearchResultsInterface
     * @throws LocalizedException
     */
    public function getList(SearchCriteriaInterface $searchCriteria);

    /**
     * Delete Profile
     *
     * @param ProfileInterface $profile
     *
     * @return bool true on success
     * @throws LocalizedException
     */
    public function delete(ProfileInterface $profile);

    /**
     * Delete Profile by ID
     * @param string $entityId
     * @return bool true on success
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function deleteById($entityId);
}
