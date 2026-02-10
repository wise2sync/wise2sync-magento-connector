<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api\Data;

interface ProfileInterface
{
    public const PROFILE_ID = 'profile_id';

    public const NAME = 'name';

    public const STATUS = 'status';

    public const EXPORTER_ID = 'exporter_id';

    public const CRON = 'cron';

    public const PRIORITY = 'priority';

    public const IS_SKIP_WITHOUT_IMAGES = 'is_skip_without_images';

    public const IMAGE_UPDATE_INTERVAL_DAYS = 'image_update_interval_days';

    public const IMPORT_WEBSITES_LIST = 'import_websites_list';

    public const IMAGE_LIMIT_PER_PRODUCT = 'image_limit_per_product';

    public const IMPORT_MODE = 'import_mode';

    public const IMPORT_ATTRIBUTES = 'import_attributes';

    public const STOCK_SOURCE_CODE = 'stock_source_code';

    public const IS_RESET_OTHER_SOURCES = 'is_reset_other_sources';

    public const SOURCES_TO_RESET = 'sources_to_reset';

    public const IS_AUTO_ENABLE_PRODUCTS = 'is_auto_enable_products';

    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = 'updated_at';

    public const STATUS_DISABLED = '0';

    /**
     * @return int
     * @author CreationLabs
     */
    public function getProfileId(): int;

    /**
     * @param int $profileId
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setProfileId(int $profileId): ProfileInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getName(): string;

    /**
     * @param string $name
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setName(string $name): ProfileInterface;

    /**
     * @return int
     * @author CreationLabs
     */
    public function getStatus(): int;

    /**
     * @param int $status
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setStatus(int $status): ProfileInterface;

    /**
     * @return int
     * @author CreationLabs
     */
    public function getExporterId(): int;

    /**
     * @param int $exporterId
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setExporterId(int $exporterId): ProfileInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getCron(): string;

    /**
     * @param string $cron
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setCron(string $cron): ProfileInterface;

    /**
     * @return int
     * @author CreationLabs
     */
    public function getPriority(): int;

    /**
     * @param int $priority
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setPriority(int $priority): ProfileInterface;

    /**
     * @return bool
     * @author CreationLabs
     */
    public function getIsSkipWithoutImages(): bool;

    /**
     * @param bool $isSkipWithoutImages
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setIsSkipWithoutImages(bool $isSkipWithoutImages): ProfileInterface;

    /**
     * @param int $imageUpdateIntervalDays
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setImageUpdateIntervalDays(int $imageUpdateIntervalDays): ProfileInterface;

    /**
     * @return int
     * @author CreationLabs
     */
    public function getImageUpdateIntervalDays(): int;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getImportWebsitesList(): string;

    /**
     * @param string $importWebsitesList
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setImportWebsitesList(string $importWebsitesList): ProfileInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getCreatedAt(): string;

    /**
     * @param string $createdAt
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setCreatedAt(string $createdAt): ProfileInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getUpdatedAt(): string;

    /**
     * @param string $updatedAt
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setUpdatedAt(string $updatedAt): ProfileInterface;

    /**
     * @return int|null
     * @author CreationLabs
     */
    public function getImageLimitPerProduct(): ?int;

    /**
     * @param int $limit
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setImageLimitPerProduct(int $limit): ProfileInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getImportMode(): string;

    /**
     * @param string $importMode
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setImportMode(string $importMode): ProfileInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getImportAttributes(): string;

    /**
     * @return string[]
     * @author CreationLabs
     */
    public function getImportAttributesArray(): array;

    /**
     * @param string $importAttributes
     *
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setImportAttributes(string $importAttributes): ProfileInterface;

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getStockSourceCode(): ?string;

    /**
     * @param string|null $sourceCode
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setStockSourceCode(?string $sourceCode = null): ProfileInterface;

    /**
     * @return bool
     * @author CreationLabs
     */
    public function getIsResetOtherSources(): bool;

    /**
     * @param bool $isResetOtherSources
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setIsResetOtherSources(bool $isResetOtherSources): ProfileInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getSourcesToReset(): string;

    /**
     * @return array
     * @author CreationLabs
     */
    public function getSourcesToResetList(): array;

    /**
     * @param string $sourcesToReset
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setSourcesToReset(string $sourcesToReset): ProfileInterface;

    /**
     * @return bool
     * @author CreationLabs
     */
    public function getIsAutoEnableProducts(): bool;

    /**
     * @param bool $isAutoEnableProducts
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setIsAutoEnableProducts(bool $isAutoEnableProducts): ProfileInterface;
}
