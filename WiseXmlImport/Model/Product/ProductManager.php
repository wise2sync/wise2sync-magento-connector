<?php

namespace CreationLabs\WiseXmlImport\Model\Product;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\NoSuchEntityException;

class ProductManager {

    private AdapterInterface $connection;

    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ResourceConnection $resourceConnection
    ) {
        $this->connection = $this->resourceConnection->getConnection();
    }

    /**
     * Retrieves a product by SKU.
     *
     * @param string $sku   The product SKU.
     * @param int    $storeId
     *
     * @return ProductInterface
     *
     * @throws NoSuchEntityException If the product cannot be found.
     */
    public function getProduct(string $sku, int $storeId = 0): ProductInterface
    {
        return $this->productRepository->get($sku, false, $storeId, true);
    }

    public function productExists(string $sku): bool
    {
        $select = $this->connection->select()
            ->from($this->resourceConnection->getTableName('catalog_product_entity'), ['entity_id'])
            ->where('sku = :sku')
            ->limit(1);

        $result = $this->connection->fetchOne($select, ['sku' => $sku]);

        return $result !== false;
    }

    public function getAllSkusAndSuppliersInDatabase(): array
    {
        $skusAndSuppliers = [];

        $attributeTable = $this->resourceConnection->getTableName('eav_attribute');
        $entityTypeTable = $this->resourceConnection->getTableName('eav_entity_type');
        $productEntityTable = $this->resourceConnection->getTableName('catalog_product_entity');
        $intTable = $this->resourceConnection->getTableName('catalog_product_entity_int');
        $optionTable = $this->resourceConnection->getTableName('eav_attribute_option');
        $optionValueTable = $this->resourceConnection->getTableName('eav_attribute_option_value');

        // Get the attribute_id of 'supplier'
        $attributeId = $this->connection->fetchOne("
        SELECT ea.attribute_id
        FROM {$attributeTable} ea
        INNER JOIN {$entityTypeTable} eet ON ea.entity_type_id = eet.entity_type_id
        WHERE ea.attribute_code = 'supplier'
          AND eet.entity_type_code = 'catalog_product'
        LIMIT 1
    ");

        if (!$attributeId) {
            return $skusAndSuppliers;
        }

        $select = $this->connection->select()
            ->from(['cpe' => $productEntityTable], ['sku'])
            ->join(
                ['cpei' => $intTable],
                "cpe.entity_id = cpei.entity_id AND cpei.attribute_id = " . (int)$attributeId,
                []
            )
            ->join(
                ['ao' => $optionTable],
                'cpei.value = ao.option_id',
                []
            )
            ->join(
                ['aov' => $optionValueTable],
                'ao.option_id = aov.option_id AND aov.store_id = 0', // store_id = 0 (admin label)
                ['supplier' => 'aov.value']
            );

        $results = $this->connection->fetchAll($select);

        foreach ($results as $row) {
            $skusAndSuppliers[$row['sku']] = $row['supplier'];
        }

        return $skusAndSuppliers;
    }
}