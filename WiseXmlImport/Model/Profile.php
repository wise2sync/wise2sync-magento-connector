<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Profile as ProfileResourceModel;
use Magento\Framework\Model\AbstractModel;

class Profile extends AbstractModel implements ProfileInterface
{
    public function _construct(): void
    {
        $this->_init(ProfileResourceModel::class);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getProfileId(): int
    {
        return (int) $this->getData(self::PROFILE_ID);
    }

    /**
     * @param int $profileId
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setProfileId(int $profileId): ProfileInterface
    {
        return $this->setData(self::PROFILE_ID, $profileId);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getName(): string
    {
        return $this->getData(self::NAME) ?? '';
    }

    /**
     * @param string $name
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setName(string $name): ProfileInterface
    {
        return $this->setData(self::NAME, $name);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getStatus(): int
    {
        return (int) $this->getData(self::STATUS);
    }

    /**
     * @param int $status
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setStatus(int $status): ProfileInterface
    {
        return $this->setData(self::STATUS, $status);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getExporterId(): int
    {
        return (int) $this->getData(self::EXPORTER_ID);
    }

    /**
     * @param int $exporterId
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setExporterId(int $exporterId): ProfileInterface
    {
        return $this->setData(self::EXPORTER_ID, $exporterId);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getCron(): string
    {
        return (string) $this->getData(self::CRON);
    }

    /**
     * @param string $cron
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setCron(string $cron): ProfileInterface
    {
        return $this->setData(self::CRON, $cron);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getPriority(): int
    {
        return (int) $this->getData(self::PRIORITY);
    }

    /**
     * @param int $priority
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setPriority(int $priority): ProfileInterface
    {
        return $this->setData(self::PRIORITY, $priority);
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function getIsSkipWithoutImages(): bool
    {
        return (bool) $this->getData(self::IS_SKIP_WITHOUT_IMAGES);
    }

    /**
     * @param bool $isSkipWithoutImages
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setIsSkipWithoutImages(bool $isSkipWithoutImages): ProfileInterface
    {
        return $this->setData(self::IS_SKIP_WITHOUT_IMAGES, $isSkipWithoutImages);
    }

    /**
     * @param int $imageUpdateIntervalDays
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setImageUpdateIntervalDays(int $imageUpdateIntervalDays): ProfileInterface
    {
        return $this->setData(self::IMAGE_UPDATE_INTERVAL_DAYS, $imageUpdateIntervalDays);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getImageUpdateIntervalDays(): int
    {
        return (int) $this->getData(self::IMAGE_UPDATE_INTERVAL_DAYS);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getImportWebsitesList(): string
    {
        return (string)($this->getData(self::IMPORT_WEBSITES_LIST) ?? '');
    }

    /**
     * @param string $importWebsitesList
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setImportWebsitesList(string $importWebsitesList): ProfileInterface
    {
        return $this->setData(self::IMPORT_WEBSITES_LIST, $importWebsitesList);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getCreatedAt(): string
    {
        return $this->getData(self::CREATED_AT);
    }

    /**
     * @param string $createdAt
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setCreatedAt(string $createdAt): ProfileInterface
    {
        return $this->setData(self::CREATED_AT, $createdAt);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getUpdatedAt(): string
    {
        return $this->getData(self::UPDATED_AT);
    }

    /**
     * @param string $updatedAt
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setUpdatedAt(string $updatedAt): ProfileInterface
    {
        return $this->setData(self::UPDATED_AT, $updatedAt);
    }

    /**
     * @return int|null
     * @author CreationLabs
     */
    public function getImageLimitPerProduct(): ?int
    {
        if ($this->getData(self::IMAGE_LIMIT_PER_PRODUCT)) {
            return (int) $this->getData(self::IMAGE_LIMIT_PER_PRODUCT);
        }

        return null;
    }

    /**
     * @param int $limit
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setImageLimitPerProduct(int $limit): ProfileInterface
    {
        return $this->setData(self::IMAGE_LIMIT_PER_PRODUCT, $limit);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getImportMode(): string
    {
        return $this->getData(self::IMPORT_MODE);
    }

    /**
     * @param string $importMode
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setImportMode(string $importMode): ProfileInterface
    {
        return $this->setData(self::IMPORT_MODE, $importMode);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getImportAttributes(): string
    {
        return (string) $this->getData(self::IMPORT_ATTRIBUTES) ?? '';
    }

    /**
     * @return string[]
     * @author CreationLabs
     */
    public function getImportAttributesArray(): array
    {
        return array_filter(explode(',', $this->getImportAttributes()));
    }

    /**
     * @param string $importAttributes
     *
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setImportAttributes(string $importAttributes): ProfileInterface
    {
        return $this->setData(self::IMPORT_ATTRIBUTES, $importAttributes);
    }

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getStockSourceCode(): ?string
    {
        if ($this->getData(self::STOCK_SOURCE_CODE)) {
            return (string) $this->getData(self::STOCK_SOURCE_CODE);
        }

        return null;
    }

    /**
     * @param string|null $sourceCode
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setStockSourceCode(?string $sourceCode = null): ProfileInterface
    {
        return $this->setData(self::STOCK_SOURCE_CODE, $sourceCode);
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function getIsResetOtherSources(): bool
    {
        return (bool) $this->getData(self::IS_RESET_OTHER_SOURCES);
    }

    /**
     * @param bool $isResetOtherSources
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setIsResetOtherSources(bool $isResetOtherSources): ProfileInterface
    {
        return $this->setData(self::IS_RESET_OTHER_SOURCES, $isResetOtherSources);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getSourcesToReset(): string
    {
        return (string) $this->getData(self::SOURCES_TO_RESET) ?? '';
    }

    /**
     * @return array
     * @author CreationLabs
     */
    public function getSourcesToResetList(): array
    {
        $sourcesToReset = $this->getSourcesToReset();

        if (!$sourcesToReset) {
            return [];
        }

        return explode(',', $sourcesToReset);
    }

    /**
     * @param string $sourcesToReset
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setSourcesToReset(string $sourcesToReset): ProfileInterface
    {
        return $this->setData(self::SOURCES_TO_RESET, $sourcesToReset);
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function getIsAutoEnableProducts(): bool
    {
        return (bool) $this->getData(self::IS_AUTO_ENABLE_PRODUCTS);
    }

    /**
     * @param bool $isAutoEnableProducts
     * @return ProfileInterface
     * @author CreationLabs
     */
    public function setIsAutoEnableProducts(bool $isAutoEnableProducts): ProfileInterface
    {
        return $this->setData(self::IS_AUTO_ENABLE_PRODUCTS, $isAutoEnableProducts);
    }
}
