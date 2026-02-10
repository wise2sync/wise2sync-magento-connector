<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Api\Data;

interface ProfileInterface
{
    public const CACHE_TAG = 'creationlabs_wisexmlexport_profile';

    public const PROFILE_ID = 'profile_id';

    public const NAME = 'name';

    public const STATUS = 'status';

    public const HASH = 'hash';

    public const FILTER_WEBSITE = 'filter_website';

    public const FILTER_STATUS = 'filter_status';

    public const FILTER_VISIBILITY = 'filter_visibility';

    public const FILTER_PRODUCT_TYPE = 'filter_product_type';

    public const FILTER_PRICE_MIN = 'filter_price_min';

    public const FILTER_PRICE_MAX = 'filter_price_max';

    public const FILTER_STOCK_MIN = 'filter_stock_min';

    public const FILTER_STOCK_MAX = 'filter_stock_max';

    public const EXPORT_ATTRIBUTES = 'export_attributes';

    public const EXPORT_MULTISTORE_STORES = 'export_multistore_stores';

    public const EXPORT_MULTISTORE_DEFAULT_STORE = 'export_multistore_default_store';

    public const EXPORT_MULTISTORE_ATTRIBUTES = 'export_multistore_attributes';

    public const CRON = 'cron';

    public const ADVANCED_TEST_PRODUCT_AMOUNT = 'advanced_test_product_amount';

    public const ADVANCED_TEST_PRODUCT_SKU = 'advanced_test_product_sku';

    public const PRIORITY = 'priority';

    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = 'updated_at';

    /**
     * Get profile_id
     * @return int|null
     */
    public function getProfileId(): ?int;

    /**
     * Set profile_id
     *
     * @param string $profileId
     *
     * @return ProfileInterface
     */
    public function setProfileId($profileId);

    /**
     * Get name
     * @return string
     */
    public function getName(): string;

    /**
     * Set name
     *
     * @param string $name
     *
     * @return ProfileInterface
     */
    public function setName($name);

    /**
     * @return int
     * @author CreationLabs
     */
    public function getStatus(): int;

    /**
     * @param $status
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setStatus($status);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getHash(): string;

    /**
     * @param $hash
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setHash($hash);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getFilterWebsite(): string;

    /**
     * @param $filterWebsite
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setFilterWebsite($filterWebsite);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getFilterStatus(): string;

    /**
     * @param $filterStatus
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setFilterStatus($filterStatus);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getFilterVisibility(): string;

    /**
     * @param $filterVisibility
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setFilterVisibility($filterVisibility);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getFilterProductType(): string;

    /**
     * @param $filterProductType
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setFilterProductType($filterProductType);

    /**
     * @return float|null
     * @author CreationLabs
     */
    public function getFilterPriceMin(): ?float;

    /**
     * @param $filterPriceMin
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setFilterPriceMin($filterPriceMin);

    /**
     * @return float|null
     * @author CreationLabs
     */
    public function getFilterPriceMax(): ?float;

    /**
     * @param $filterPriceMax
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setFilterPriceMax($filterPriceMax);

    /**
     * @return float|null
     * @author CreationLabs
     */
    public function getFilterStockMin(): ?float;

    /**
     * @param $filterStockMin
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setFilterStockMin($filterStockMin);

    /**
     * @return float|null
     * @author CreationLabs
     */
    public function getFilterStockMax(): ?float;

    /**
     * @param $filterStockMax
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setFilterStockMax($filterStockMax);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getExportAttributes(): string;

    /**
     * @param $exportAttributes
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setExportAttributes($exportAttributes);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getExportMultistoreStores(): string;

    /**
     * @param $exportMultistoreStores
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setExportMultistoreStores($exportMultistoreStores);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getExportMultistoreDefaultStore(): string;

    /**
     * @param $exportMultistoreDefaultStore
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setExportMultistoreDefaultStore($exportMultistoreDefaultStore);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getExportMultistoreAttributes(): string;

    /**
     * @param $exportMultistoreAttributes
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setExportMultistoreAttributes($exportMultistoreAttributes);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getCron(): string;

    /**
     * @param $cron
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setCron($cron);

    /**
     * @return int|null
     * @author CreationLabs
     */
    public function getAdvancedTestProductAmount(): ?int;

    /**
     * @param $advancedTestProductAmount
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setAdvancedTestProductAmount($advancedTestProductAmount);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getAdvancedTestProductSku(): string;

    /**
     * @param $advancedTestProductSku
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setAdvancedTestProductSku($advancedTestProductSku);

    /**
     * @return int
     * @author CreationLabs
     */
    public function getPriority(): int;

    /**
     * @param $priority
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setPriority($priority);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getCreatedAt(): string;

    /**
     * @param $createdAt
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setCreatedAt($createdAt);

    /**
     * @return string
     * @author CreationLabs
     */
    public function getUpdatedAt(): string;

    /**
     * @param $updatedAt
     *
     * @return mixed
     * @author CreationLabs
     */
    public function setUpdatedAt($updatedAt);
}
