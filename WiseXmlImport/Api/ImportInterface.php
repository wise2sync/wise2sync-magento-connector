<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Symfony\Component\Console\Output\OutputInterface;

interface ImportInterface
{
    public const FILE_TO_IMPORT = null; // Used when testing via CLI
    /** Number of products per import bunch */
    public const BATCH_SIZE = 50;
    public const MEMORY_LIMIT = '2048M';
    public const FLAG_FILE = 'wisexml_import.flag';
    public const QTY_FIELD = 'qty';
    public const SKU_FIELD = 'sku';
    public const PRICE_FIELD = 'price';
    public const GET_SKU_BY_ATTRIBUTE_DEFAULT_VALUE = ' ';
    public const MAX_STRING_LENGTH = 255;
    public const IMPORT_GROUP_CREATE = 'create';
    public const IMPORT_GROUP_UPDATE = 'update';
    public const PRODUCT_STATUS_ENABLED = '1';
    public const PRODUCT_STATUS_DISABLED = '2';

    public const MODE_CREATE_AND_UPDATE_ALL = 'create_new_and_update_existing';
    public const MODE_CREATE_ALL_UPDATE_STOCK_PRICE = 'create_new_and_update_stock_and_price';
    public const MODE_CREATE_ALL_UPDATE_STOCK_PRICE_SELECTED = 'create_new_and_update_stock_price_and_selected';
    public const MODE_UPDATE_STOCK_PRICE = 'update_stock_and_price';
    public const MODE_UPDATE_STOCK_PRICE_SELECTED = 'update_stock_price_and_selected';

    public const IMPORT_MODES_TITLES = [
        self::MODE_CREATE_AND_UPDATE_ALL => '[1] Create new products and update all attributes of existing products',
        self::MODE_CREATE_ALL_UPDATE_STOCK_PRICE => '[2] Create new products and update only stock and price of existing products',
        self::MODE_CREATE_ALL_UPDATE_STOCK_PRICE_SELECTED => '[3] Create new products and update stock, price and selected attributes of existing products',
        self::MODE_UPDATE_STOCK_PRICE => '[4] Update only stock and price of existing products',
        self::MODE_UPDATE_STOCK_PRICE_SELECTED => '[5] Update stock, price and selected attributes of existing products',
    ];
    public const CREATE_IMPORT_MODES = [
        self::MODE_CREATE_AND_UPDATE_ALL,
        self::MODE_CREATE_ALL_UPDATE_STOCK_PRICE,
        self::MODE_CREATE_ALL_UPDATE_STOCK_PRICE_SELECTED,
    ];
    public const UPDATE_ONLY_PRICE_AND_STOCK_IMPORT_MODES = [
        self::MODE_CREATE_ALL_UPDATE_STOCK_PRICE,
        self::MODE_UPDATE_STOCK_PRICE
    ];
    public const UPDATE_PRICE_AND_STOCK_AND_SELECTED_IMPORT_MODES = [
        self::MODE_CREATE_ALL_UPDATE_STOCK_PRICE_SELECTED,
        self::MODE_UPDATE_STOCK_PRICE_SELECTED,
    ];
    public const UPDATE_MEDIA_MODES = [
        self::MODE_CREATE_AND_UPDATE_ALL,
        self::MODE_CREATE_ALL_UPDATE_STOCK_PRICE_SELECTED,
        self::MODE_UPDATE_STOCK_PRICE_SELECTED,
    ];
    public const UPDATE_SELECTED_ATTRIBUTE_MODES = [
        self::MODE_CREATE_ALL_UPDATE_STOCK_PRICE_SELECTED,
        self::MODE_UPDATE_STOCK_PRICE_SELECTED,
    ];
    public const REQUIRED_ATTRIBUTES_FOR_UPDATE = [
        ImportInterface::SKU_FIELD,
        ImportInterface::PRICE_FIELD,
        '_attribute_set',
        'product_type'
    ];
    public const AVAILABLE_ATTRIBUTES_FOR_SELECTED_UPDATE = [
        'name' => 'Name',
        'description' => 'Description',
//        'ean' => 'EAN', // EAN is custom attribute in magento
//        'categories' => 'Categories',  // update of categories are not supported in this import, it needs import mode "REPLACE", which is not implemented yet.
        'manufacturer' => 'Manufacturer',
//        'supplier' => 'Supplier', // supplier cannot be updated because of our inner restrictions : single SKU is linked to Supplier that it was originally created with.
//        'product_type' => 'Product Type',  // update of product_type is not supported directly via import in Magento 2, delete product and reimport it with new type
        'visibility' => 'Visibility',
        'media_gallery' => 'Media Gallery',
        'additional_attributes' => 'Additional Attributes',
        'additional_custom_attributes' => 'Additional Custom Attributes',
    ];


    /** 📌 Description:
     * Updates existing products if they are found.
     * If the product does not exist, it creates a new one.
     * ✅ Use Case: When synchronizing products with an external system, ensuring all updates are applied while adding new entries as needed.
     */
    public const IMPORT_BEHAVIORS_ADD_UPDATE = 'add_update';

    /** 📌 Description:
     * Adds new records without modifying existing ones.
     * If a product with the same SKU already exists, it is skipped and remains unchanged.
     * ✅ Use Case: When importing entirely new products while preserving existing catalog data.
     */
    public const IMPORT_BEHAVIORS_APPEND = 'append';

    /** 📌 Description:
     * Deletes existing records and inserts new ones with the same identifier (e.g., SKU).
     * This process fully removes and recreates the product instead of modifying it.
     * ⚠️ Warning: This will erase all custom attributes, stock, media, and associated data, then create a new product from scratch.
     * ✅ Use Case: When you need to completely reset product data during import.
     */
    public const IMPORT_BEHAVIORS_REPLACE = 'replace';

    /** 📌 Description:
     * Deletes products that match the SKUs in the import data.
     * Products that are not listed in the import file remain unaffected.
     * ✅ Use Case: When removing outdated or discontinued products from the catalog.
     */
    public const IMPORT_BEHAVIORS_DELETE = 'delete';

    /** 📌 Description:
     * Creates new products only.
     * If a product with the same SKU already exists, the import will fail.
     * ✅ Use Case: When importing only new products [file contains only new products].
     */
    public const IMPORT_BEHAVIORS_ADD = 'add';

    public const IMPORT_URL_SUFFIX = '1';
    /**
     * Run importer
     *
     * @return void;
     * @throws FileSystemException|LocalizedException
     * @author CreationLabs
     */
    public function run(): void;

    /**
     * @param OutputInterface|null $output
     * @return ImportInterface
     * @author CreationLabs
     */
    public function setOutput(?OutputInterface $output): ImportInterface;
}
