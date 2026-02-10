<?php

namespace CreationLabs\WiseXMLExport\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const XML_PATH_WISEXMLEXPORT = 'wisexmlexport';

    public const XML_PATH_WISEXMLEXPORT_GENERAL = 'general';

    public const XML_PATH_WISEXMLEXPORT_ATTRIBUTES = 'attributes';

    public const XML_PATH_WISEXMLEXPORT_FILTERS = 'filters';

    public const XML_PATH_WISEXMLEXPORT_ADVANCED = 'advanced';

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * Config constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     *
     * @author CreationLabs
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Return config value for the given field
     *
     * @param $field
     * @param null $storeId
     *
     * @return mixed
     * @author CreationLabs
     */
    public function getConfigValue($field, $storeId = null)
    {
        return $this->scopeConfig->getValue($field, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Check if config is set
     *
     * @param $field
     * @param null $storeId
     *
     * @return bool
     * @author CreationLabs
     */
    public function getIsConfig($field, $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag($field, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param $field
     * @param null $storeId
     * @param bool $isFlag
     *
     * @return bool|mixed
     * @author CreationLabs
     */
    private function getConfig($field, $storeId = null, $isFlag = false)
    {
        if ($isFlag) {
            return $this->getIsConfig($field, $storeId);
        }

        return $this->getConfigValue($field, $storeId);
    }

    /**
     * Return config value for the given field in the general config area
     *
     * @param $code
     * @param null $storeId
     * @param bool $isFlag
     *
     * @return mixed
     * @author CreationLabs
     */
    public function getGeneralConfig($code, $storeId = null, $isFlag = false)
    {
        $field = self::XML_PATH_WISEXMLEXPORT . '/' . self::XML_PATH_WISEXMLEXPORT_GENERAL . '/' . $code;

        return $this->getConfig($field, $storeId, $isFlag);
    }

    /**
     * Check if module is enabled
     *
     * @return bool
     * @author CreationLabs
     */
    public function isEnabled(): bool
    {
        return $this->getGeneralConfig('enable');
    }

    /**
     * Return config value for the given field in the attributes config area
     *
     * @param $code
     * @param null $storeId
     * @param bool $isFlag
     *
     * @return mixed
     * @author CreationLabs
     */
    public function getAttributesConfig($code, $storeId = null, $isFlag = false)
    {
        $field = self::XML_PATH_WISEXMLEXPORT . '/' . self::XML_PATH_WISEXMLEXPORT_ATTRIBUTES . '/' . $code;

        return $this->getConfig($field, $storeId, $isFlag);
    }

    /**
     * Return config value for the given field in the filters config area
     *
     * @param $code
     * @param null $storeId
     * @param bool $isFlag
     *
     * @return mixed
     * @author CreationLabs
     */
    public function getFiltersConfig($code, $storeId = null, $isFlag = false)
    {
        $field = self::XML_PATH_WISEXMLEXPORT . '/' . self::XML_PATH_WISEXMLEXPORT_FILTERS . '/' . $code;

        return $this->getConfig($field, $storeId, $isFlag);
    }

    /**
     * Return config value for the given field in the advanced config area
     *
     * @param $code
     * @param null $storeId
     * @param bool $isFlag
     *
     * @return mixed
     * @author CreationLabs
     */
    public function getAdvancedConfig($code, $storeId = null, $isFlag = false)
    {
        $field = self::XML_PATH_WISEXMLEXPORT . '/' . self::XML_PATH_WISEXMLEXPORT_ADVANCED . '/' . $code;

        return $this->getConfig($field, $storeId, $isFlag);
    }

    /**
     * Return export format(s)
     *
     * @return array
     * @author CreationLabs
     */
    public function getExportFormat(): array
    {
        return explode(',', $this->getGeneralConfig('format')) ?? [];
    }

    /**
     * Return exportable product price range maximum
     *
     * @return float|null
     * @author CreationLabs
     */
    public function getMaxPrice(): ?float
    {
        return $this->getFiltersConfig('price_to');
    }

    /**
     * Check if export task cleanup is enabled
     *
     * @return bool
     * @author CreationLabs
     */
    public function isTaskCleanupEnabled(): bool
    {
        return $this->getGeneralConfig('task_cleanup', null, 1) ?? false;
    }

    /**
     * Return default store for export values
     *
     * @return int|null
     * @author CreationLabs
     */
    public function getDefaultStore(): ?int
    {
        return $this->getAttributesConfig('default_store');
    }

    /**
     * @return bool
     * @author CreationLabs
     */
    public function getIsRemovePubFromMediaUrls(): bool
    {
        return $this->getGeneralConfig('image_url_fix', null, 1) ?? false;
    }
}
