<?php

namespace CreationLabs\WiseXmlImport\Model\Product;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Framework\App\ResourceConnection;
use Magento\Catalog\Model\Product\Action as ProductAction;
use Magento\Eav\Api\AttributeRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use RuntimeException;
use Throwable;

class ProductEnabler {

    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly ProductAction $productAction,
        private readonly AttributeRepositoryInterface $attributeRepo,
        private readonly StoreManagerInterface $storeManager
    ) {}

    public function enableEverywhere($skus): void
    {
        if (!$skus) {
            return;
        }

        $conn = $this->resourceConnection->getConnection();
        $catalogProductEntityTable = $this->resourceConnection->getTableName('catalog_product_entity');
        $placeholders = implode(',', array_fill(0, count($skus), '?'));
        $productIds = $conn->fetchCol(
            "SELECT entity_id FROM {$catalogProductEntityTable} WHERE sku IN ({$placeholders})",
            $skus
        );

        if (!$productIds) {
            return;
        }

        $conn->query('SET SESSION innodb_lock_wait_timeout = 3'); //fail fast when DB is locked

        // 1) Set default-scope status = Enabled
        foreach (array_chunk($productIds, 50) as $chunkOfProductIds) {
            $this->runWithLockRetry(function () use ($chunkOfProductIds) {
                $this->productAction->updateAttributes(
                    $chunkOfProductIds,
                    ['status' => Status::STATUS_ENABLED],
                    0 // default scope
                );
            }, 'update default-scope product status (Enabled)');
        }

        // 2) Remove store-view overrides so views inherit default
        $catalogProductEntityIntTable = $this->resourceConnection->getTableName('catalog_product_entity_int');
        $attr      = $this->attributeRepo->get('catalog_product', 'status');
        $attrId    = (int)$attr->getAttributeId();

        $storeIds = array_map('intval', array_keys($this->storeManager->getStores()));
        $storeIds = array_values(array_filter($storeIds, fn($id) => $id !== 0));

        if (!$storeIds) {
            return;
        }

        foreach (array_chunk($productIds, 50) as $chunkOfProductIds) {
            $this->runWithLockRetry(function () use ($conn, $catalogProductEntityIntTable, $attrId, $storeIds, $chunkOfProductIds) {
                $conn->delete($catalogProductEntityIntTable, [
                    'attribute_id = ?' => $attrId,
                    'store_id IN (?)'  => $storeIds,
                    'entity_id IN (?)' => $chunkOfProductIds,
                ]);
            }, 'remove store-view status overrides (inherit default)');
        }
    }


    /**
     * @throws Throwable
     */
    private function runWithLockRetry(callable $fn, string $actionMessage, int $maxAttempts = 10): void
    {
        $baseSleepUs = 250_000; // 0.25s
        $maxSleepUs = 5_000_000; // 5s

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $fn();
                return;
            } catch (Throwable $e) {
                $code = (int)$e->getCode();
                $msg  = $e->getMessage();

                $isLockTimeout = ($code === 1205) || str_contains($msg, '1205') || str_contains($msg, 'Lock wait timeout');
                $isDeadlock    = ($code === 1213) || str_contains($msg, '1213') || str_contains($msg, 'Deadlock');

                if (!$isLockTimeout && !$isDeadlock) {
                    throw $e; // not a transient lock issue
                }

                if ($attempt === $maxAttempts) {
                    throw new RuntimeException(
                        sprintf(
                            'After %d attempts, failed to %s due to DB lock (last code: %d). Last error: %s',
                            $maxAttempts,
                            $actionMessage,
                            $code,
                            $e->getMessage()
                        ),
                        $code,
                        $e
                    );
                }

                // exponential backoff + jitter
                $sleep = min($maxSleepUs, (int)($baseSleepUs * (2 ** ($attempt - 1))));
                $sleep += random_int(0, 200_000);
                usleep($sleep);
            }
        }
    }
}