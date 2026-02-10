<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

interface ConfigInterface
{
    public const STATUS_XML_PATH = 'wisexmlimport/general/status';

    public const IS_TASK_CLEANUP_XML_PATH = 'wisexmlimport/general/is_task_cleanup';

    public const MIN_FILE_LINE_COUNT = 'wisexmlimport/general/min_file_line_count';

    public const MAX_FILE_LINE_COUNT = 'wisexmlimport/general/max_file_line_count';

    public const API_URL_XML_PATH = 'wisexmlimport/api/url';

    public const IS_DISABLE_OLD_PRODUCTS_XML_PATH = 'wisexmlimport/disable/is_disable_old_products';

    public const PRODUCT_DISABLE_TIME_VALUE_XML_PATH = 'wisexmlimport/disable/product_disable_time_value';

    public const PRODUCT_DISABLE_TIME_SCALE_XML_PATH = 'wisexmlimport/disable/product_disable_time_scale';

    public const ENABLE_OUT_OF_STOCKING_XML_PATH = 'wisexmlimport/out_of_stock/enable_out_of_stocking';

    public const SHOULD_DOWNLOAD_ADDITIONAL_IMAGES = 'wisexmlimport/advanced/should_download_additional_images';

    public const IMAGE_QUEUE_WAITING_PERIOD = 'wisexmlimport/advanced/image_queue_waiting_period';

    public const IS_KEEP_CSV_XML_PATH = 'wisexmlimport/advanced/is_keep_csv';

    public const IS_LOG_ATTRIBUTES_XML_PATH = 'wisexmlimport/advanced/is_log_attributes';

    public const IS_LOG_IMAGES_XML_PATH = 'wisexmlimport/advanced/is_log_images';

    public const IS_LOG_PRODUCT_DATA_XML_PATH = 'wisexmlimport/advanced/is_log_product_data';

    public const API_ACCESS_TOKEN_XML_PATH = 'wisexmlimport/api/access_token';

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isEnabled(): bool;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getApiUrl(): string;

    /**
     * Get URL for API call for specific exporter
     *
     * @param string $accessToken
     * @param int $exporterId
     * @return string
     * @author CreationLabs
     */
    public function getExporterCallUrl(string $accessToken, int $exporterId): string;

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isTaskCleanupEnabled(): bool;

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isDisableOldProducts(): bool;

    /**
     * @return int
     * @author CreationLabs
     */
    public function getProductDisableTimeValue(): int;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getProductDisableTimeScale(): string;


    /**
     * @return bool
     * @author CreationLabs
     */
    public function enableOutOfStocking(): bool;

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isKeepCsv(): bool;

    /**
     * @return bool
     * @author CreationLabs
     */
    public function shouldDownloadAdditionalImages(): bool;

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isLogAttributes(): bool;

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isLogImages(): bool;

    /**
     * @return bool
     * @author CreationLabs
     */
    public function isLogProductData(): bool;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getApiAccessToken(): string;
}
