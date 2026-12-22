<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config implements ConfigInterface
{
    private ScopeConfigInterface $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Check if module is enabled
     *
     * @return bool
     * @author CreationLabs
     */
    public function isEnabled(): bool
    {
        return $this->getIsConfig(self::STATUS_XML_PATH);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getApiUrl(): string
    {
        return $this->getConfigValue(self::API_URL_XML_PATH);
    }

    /**
     * Get URL for API call for specific exporter
     *
     * @param string $accessToken
     * @param int $exporterId
     * @return string
     * @author CreationLabs
     */
    public function getExporterCallUrl(string $accessToken, int $exporterId): string
    {
        if ($apiUrl = rtrim($this->getApiUrl(), '/')) {
            return sprintf(
                '%s/exporters/%s/results/latest?access_token=%s',
                $apiUrl,
                $exporterId,
                $accessToken
            );
        }

        return '';
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isTaskCleanupEnabled(): bool
    {
        return $this->getIsConfig(self::IS_TASK_CLEANUP_XML_PATH);
    }

    public function getMinFileLineCount(): int
    {
        return (int) $this->getConfigValue(self::MIN_FILE_LINE_COUNT);
    }

    public function getMaxFileLineCount(): int
    {
        return (int) $this->getConfigValue(self::MAX_FILE_LINE_COUNT);
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isDisableOldProducts(): bool
    {
        return $this->getIsConfig(self::IS_DISABLE_OLD_PRODUCTS_XML_PATH);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getProductDisableTimeValue(): int
    {
        return (int) $this->getConfigValue(self::PRODUCT_DISABLE_TIME_VALUE_XML_PATH);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getProductDisableTimeScale(): string
    {
        return $this->getConfigValue(self::PRODUCT_DISABLE_TIME_SCALE_XML_PATH);
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function enableOutOfStocking(): bool
    {
        return $this->getIsConfig(self::ENABLE_OUT_OF_STOCKING_XML_PATH);
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isKeepCsv(): bool
    {
        return $this->getIsConfig(self::IS_KEEP_CSV_XML_PATH);
    }
    /**
     * @return bool
     * @author CreationLabs
     */
    public function shouldDownloadAdditionalImages(): bool
    {
        return $this->getIsConfig(self::SHOULD_DOWNLOAD_ADDITIONAL_IMAGES);
    }

    public function getImageQueueWaitingPeriod(): int
    {
        return (int) $this->getConfigValue(self::IMAGE_QUEUE_WAITING_PERIOD);
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isLogAttributes(): bool
    {
        return $this->getIsConfig(self::IS_LOG_ATTRIBUTES_XML_PATH);
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isLogImages(): bool
    {
        return $this->getIsConfig(self::IS_LOG_IMAGES_XML_PATH);
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isLogProductData(): bool
    {
        return $this->getIsConfig(self::IS_LOG_PRODUCT_DATA_XML_PATH);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getApiAccessToken(): string
    {
        return $this->getConfigValue(self::API_ACCESS_TOKEN_XML_PATH) ?? '';
    }

    /**
     * @param string $field
     * @param int|null $storeId
     * @return string
     * @author CreationLabs
     */
    private function getConfigValue(string $field, ?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue($field, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param string $field
     * @param int|null $storeId
     * @return bool
     * @author CreationLabs
     */
    private function getIsConfig(string $field, ?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag($field, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
