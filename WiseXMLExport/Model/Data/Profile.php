<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model\Data;

use CreationLabs\WiseXMLExport\Api\Data\ProfileInterface;
use CreationLabs\WiseXMLExport\Model\ResourceModel\Profile as ProfileResourceModel;
use Magento\Framework\Model\AbstractModel;

class Profile extends AbstractModel implements ProfileInterface
{
    protected function _construct(): void
    {
        $this->_init(ProfileResourceModel::class);
    }

    /**
     * Return unique ID(s) for each object in system
     *
     * @return array
     */
    public function getIdentities(): array
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    /**
     * @return array
     * @author CreationLabs
     */
    public function getDefaultValues(): array
    {
        return [];
    }

    /**
     * Get profile_id
     * @return int|null
     */
    public function getProfileId(): ?int
    {
        return $this->_getData(self::PROFILE_ID) ? (int) $this->_getData(self::PROFILE_ID) : null;
    }

    /**
     * Set profile_id
     *
     * @param string $profileId
     *
     * @return ProfileInterface
     */
    public function setProfileId($profileId)
    {
        return $this->setData(self::PROFILE_ID, $profileId);
    }

    /**
     * Get name
     * @return string
     */
    public function getName(): string
    {
        return $this->_getData(self::NAME) ?? '';
    }

    /**
     * Set name
     *
     * @param string $name
     *
     * @return ProfileInterface
     */
    public function setName($name)
    {
        return $this->setData(self::NAME, $name);
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): int
    {
        return (int) $this->_getData(self::STATUS);
    }

    /**
     * @inheritDoc
     */
    public function setStatus($status)
    {
        return $this->setData(self::STATUS, $status);
    }

    /**
     * @inheritDoc
     */
    public function getHash(): string
    {
        return $this->_getData(self::HASH) ?? '';
    }

    /**
     * @inheritDoc
     */
    public function setHash($hash)
    {
        return $this->setData(self::HASH, $hash);
    }

    /**
     * @inheritDoc
     */
    public function getFilterWebsite(): string
    {
        if (is_array($this->_getData(self::FILTER_WEBSITE))){
            return implode(',', $this->_getData(self::FILTER_WEBSITE)) ?? '';
        }else{
            return $this->_getData(self::FILTER_WEBSITE);
        }

    }

    /**
     * @inheritDoc
     */
    public function setFilterWebsite($filterWebsite)
    {
        return $this->setData(self::FILTER_WEBSITE, explode(',', $filterWebsite));
    }

    /**
     * @inheritDoc
     */
    public function getFilterStatus(): string
    {
        return $this->_getData(self::FILTER_STATUS) ?? '';
    }

    /**
     * @inheritDoc
     */
    public function setFilterStatus($filterStatus)
    {
        return $this->setData(self::FILTER_STATUS, $filterStatus);
    }

    /**
     * @inheritDoc
     */
    public function getFilterVisibility(): string
    {
        return $this->_getData(self::FILTER_VISIBILITY) ?? '';
    }

    /**
     * @inheritDoc
     */
    public function setFilterVisibility($filterVisibility)
    {
        return $this->setData(self::FILTER_VISIBILITY, $filterVisibility);
    }

    /**
     * @inheritDoc
     */
    public function getFilterProductType(): string
    {
        return $this->_getData(self::FILTER_PRODUCT_TYPE) ?? '';
    }

    /**
     * @inheritDoc
     */
    public function setFilterProductType($filterProductType)
    {
        return $this->setData(self::FILTER_PRODUCT_TYPE, $filterProductType);
    }

    /**
     * @inheritDoc
     */
    public function getFilterPriceMin(): ?float
    {
        $value = $this->_getData(self::FILTER_PRICE_MIN);
        return $value !== null ? (float) $value : null;
    }

    /**
     * @inheritDoc
     */
    public function setFilterPriceMin($filterPriceMin)
    {
        return $this->setData(self::FILTER_PRICE_MIN, $filterPriceMin);
    }

    /**
     * @inheritDoc
     */
    public function getFilterPriceMax(): ?float
    {
        $value = $this->_getData(self::FILTER_PRICE_MAX);
        return $value !== null ? (float) $value : null;
    }

    /**
     * @inheritDoc
     */
    public function setFilterPriceMax($filterPriceMax)
    {
        return $this->setData(self::FILTER_PRICE_MAX, $filterPriceMax);
    }

    /**
     * @inheritDoc
     */
    public function getFilterStockMin(): ?float
    {
        $value = $this->_getData(self::FILTER_STOCK_MIN);
        return $value !== null ? (float) $value : null;
    }

    /**
     * @inheritDoc
     */
    public function setFilterStockMin($filterStockMin)
    {
        return $this->setData(self::FILTER_STOCK_MIN, $filterStockMin);
    }

    /**
     * @inheritDoc
     */
    public function getFilterStockMax(): ?float
    {
        $value = $this->_getData(self::FILTER_STOCK_MAX);
        return $value !== null ? (float) $value : null;
    }

    /**
     * @inheritDoc
     */
    public function setFilterStockMax($filterStockMax)
    {
        return $this->setData(self::FILTER_STOCK_MAX, $filterStockMax);
    }

    /**
     * @inheritDoc
     */
    public function getExportAttributes(): string
    {
        return $this->_getData(self::EXPORT_ATTRIBUTES) ?? '';
    }

    /**
     * @inheritDoc
     */
    public function setExportAttributes($exportAttributes)
    {
        return $this->setData(self::EXPORT_ATTRIBUTES, $exportAttributes);
    }

    /**
     * @inheritDoc
     */
    public function getExportMultistoreStores(): string
    {
        return $this->_getData(self::EXPORT_MULTISTORE_STORES) ?? '';
    }

    /**
     * @inheritDoc
     */
    public function setExportMultistoreStores($exportMultistoreStores)
    {
        return $this->setData(self::EXPORT_MULTISTORE_STORES, $exportMultistoreStores);
    }

    /**
     * @inheritDoc
     */
    public function getExportMultistoreDefaultStore(): string
    {
        return (string) $this->_getData(self::EXPORT_MULTISTORE_DEFAULT_STORE);
    }

    /**
     * @inheritDoc
     */
    public function setExportMultistoreDefaultStore($exportMultistoreDefaultStore)
    {
        return $this->setData(self::EXPORT_MULTISTORE_DEFAULT_STORE, $exportMultistoreDefaultStore);
    }

    /**
     * @inheritDoc
     */
    public function getExportMultistoreAttributes(): string
    {
        return $this->_getData(self::EXPORT_MULTISTORE_ATTRIBUTES) ?? '';
    }

    /**
     * @inheritDoc
     */
    public function setExportMultistoreAttributes($exportMultistoreAttributes)
    {
        return $this->setData(self::EXPORT_MULTISTORE_ATTRIBUTES, $exportMultistoreAttributes);
    }

    /**
     * @inheritDoc
     */
    public function getCron(): string
    {
        return $this->_getData(self::CRON) ?? '';
    }

    /**
     * @inheritDoc
     */
    public function setCron($cron)
    {
        return $this->setData(self::CRON, $cron);
    }

    /**
     * @inheritDoc
     */
    public function getAdvancedTestProductAmount(): ?int
    {
        $value = $this->_getData(self::ADVANCED_TEST_PRODUCT_AMOUNT);
        return $value !== null ? (int) $value : null;
    }

    /**
     * @inheritDoc
     */
    public function setAdvancedTestProductAmount($advancedTestProductAmount)
    {
        return $this->setData(self::ADVANCED_TEST_PRODUCT_AMOUNT, $advancedTestProductAmount);
    }

    /**
     * @inheritDoc
     */
    public function getAdvancedTestProductSku(): string
    {
        return $this->_getData(self::ADVANCED_TEST_PRODUCT_SKU) ?? '';
    }

    /**
     * @inheritDoc
     */
    public function setAdvancedTestProductSku($advancedTestProductSku)
    {
        return $this->setData(self::ADVANCED_TEST_PRODUCT_SKU, $advancedTestProductSku);
    }

    /**
     * @inheritDoc
     */
    public function getPriority(): int
    {
        return $this->_getData(self::PRIORITY);
    }

    /**
     * @inheritDoc
     */
    public function setPriority($priority)
    {
        return $this->setData(self::PRIORITY, $priority);
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): string
    {
        return $this->_getData(self::CREATED_AT);
    }

    /**
     * @inheritDoc
     */
    public function setCreatedAt($createdAt)
    {
        return $this->setData(self::CREATED_AT, $createdAt);
    }

    /**
     * @inheritDoc
     */
    public function getUpdatedAt(): string
    {
        return $this->_getData(self::UPDATED_AT);
    }

    /**
     * @inheritDoc
     */
    public function setUpdatedAt($updatedAt)
    {
        return $this->setData(self::UPDATED_AT, $updatedAt);
    }
}

