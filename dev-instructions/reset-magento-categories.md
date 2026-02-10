# Magento 2: Reset All Categories and Preserve Main Root Category

This guide explains how to **safely delete all categories** in a Magento 2 store while preserving and resetting the **main root category** (`entity_id = 1`), typically used as the store's default category.

---

## 🛑 Warning

- Always back up your database before running destructive queries.
- These steps are intended for development/testing environments or clean resets.

---

## ✅ Steps

### 1. Validate Root Category Exists

Check if the root category (`entity_id = 1`) exists and is valid:

```sql
SELECT * FROM catalog_category_entity WHERE entity_id = 1;
```

Ensure the values are:

| Field        | Expected |
|--------------|----------|
| parent_id    | 0        |
| path         | 1        |
| level        | 0        |
| position     | 0 or 1   |

---

### 2. Set Root Category for Default Store Group

Make sure Magento uses the correct root category:

```sql
UPDATE store_group SET root_category_id = 1 WHERE group_id = 1;
```

---

### 3. Delete All Categories Except the Root

```sql
DELETE FROM catalog_category_entity WHERE entity_id != 1;
```

---

### 4. Reset Metadata for Root Category

Ensure the root has correct path and children count:

```sql
UPDATE catalog_category_entity 
SET children_count = 0, path = '1' 
WHERE entity_id = 1;
```

---

### 5. (Optional) Rename Root Category to "Default Category"

Get the `attribute_id` for the `name` attribute:

```sql
SELECT attribute_id FROM eav_attribute 
WHERE attribute_code = 'name' AND entity_type_id = 3;
```

Update the name (replace `[ID]` with actual `attribute_id`):

```sql
UPDATE catalog_category_entity_varchar 
SET value = 'Default Category'
WHERE attribute_id = [ID] AND entity_id = 1;
```

---

### 6. Reindex and Flush Cache

Run the following commands:

```bash
php bin/magento indexer:reindex
php bin/magento cache:flush
```

---

## ✅ Result

- The Magento admin category page works correctly.
- You have a clean, single root category ready for new subcategories.
