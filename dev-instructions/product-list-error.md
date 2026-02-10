When testing and you know that catalog MUST be empty, but instead you get this error:

```Warning: Undefined array key "name" in /var/www/html/vendor/magento/module-catalog/Ui/Component/Listing/Columns/Thumbnail.php on line 91```

```Exception in /var/www/html/vendor/magento/framework/App/ErrorHandler.php:62```

go db [read all document before taking any action, and ONLY locally or on a test server]:
```
SET FOREIGN_KEY_CHECKS=0;

-- Core product EAV
TRUNCATE catalog_product_entity;
TRUNCATE catalog_product_entity_datetime;
TRUNCATE catalog_product_entity_decimal;
TRUNCATE catalog_product_entity_int;
TRUNCATE catalog_product_entity_text;
TRUNCATE catalog_product_entity_varchar;
TRUNCATE catalog_product_entity_tier_price;

-- Relations & links
TRUNCATE catalog_product_relation;
TRUNCATE catalog_product_link;
TRUNCATE catalog_product_link_attribute;
TRUNCATE catalog_product_link_attribute_decimal;
TRUNCATE catalog_product_link_attribute_int;
TRUNCATE catalog_product_link_attribute_varchar;

-- Configurable
TRUNCATE catalog_product_super_attribute;
TRUNCATE catalog_product_super_attribute_label;
TRUNCATE catalog_product_super_link;

-- Bundle (if you use bundles)
TRUNCATE catalog_product_bundle_option;
TRUNCATE catalog_product_bundle_option_value;
TRUNCATE catalog_product_bundle_selection;
TRUNCATE catalog_product_bundle_selection_price;

-- Category ↔ product mapping
TRUNCATE catalog_category_product;

-- Websites
TRUNCATE catalog_product_website;

-- Media gallery
TRUNCATE catalog_product_entity_media_gallery;
TRUNCATE catalog_product_entity_media_gallery_value;
-- present in some versions:
TRUNCATE catalog_product_entity_media_gallery_value_to_entity;

-- URL rewrites for products
DELETE FROM url_rewrite WHERE entity_type='product';
-- present in some versions:
TRUNCATE catalog_url_rewrite_product_category;

-- Inventory (legacy & MSI)
TRUNCATE cataloginventory_stock_item;
TRUNCATE cataloginventory_stock_status;
TRUNCATE inventory_reservation;
TRUNCATE inventory_source_item;

SET FOREIGN_KEY_CHECKS=1;
```

```
bin/magento cache:flush
bin/magento indexer:reindex
```

💡 Summary

This script:
 - Deletes all product entities and their EAV attribute data
 - Removes relations (configurable, bundle, linked products)
 - Clears product–category and product–website mappings
 - Erases product media references (but not files on disk unless you delete them separately)
 - Deletes product URL rewrites
 - Clears stock & inventory records

👉 After running this, Magento will have zero products in DB, categories still exist, CMS still intact.