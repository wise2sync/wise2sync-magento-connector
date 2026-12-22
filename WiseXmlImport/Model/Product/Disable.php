<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Product;

use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Api\ProductDisableInterface;
use CreationLabs\WiseXmlImport\Api\ProductAttributeInterface;
use CreationLabs\WiseXmlImport\Model\Import\PerformanceTracker;
use Exception;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\DataObject;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Helper\ProgressBarFactory;
use Symfony\Component\Console\Output\OutputInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Catalog\Model\Product\Action as ProductAction;
use Magento\InventoryApi\Api\GetSourceItemsBySkuInterface;
use Magento\InventoryApi\Api\SourceItemsSaveInterface;
use Magento\InventoryApi\Api\Data\SourceItemInterface;
use Throwable;

class Disable extends DataObject implements ProductDisableInterface
{
    private int $disabledItemCount = 0;
    private string $timeStart;
    private ?OutputInterface $output = null;
    private ?array $skusForDisabling = null;

    /**
     * @throws Exception
     */
    public function __construct(
       private readonly ConfigInterface $config,
       private readonly CollectionFactory $productCollectionFactory,
       private readonly LoggerInterface $logger,
       private readonly LoggerInterface $importLogger,
       private readonly ProgressBarFactory $progressBarFactory,
       private readonly StoreManagerInterface $storeManager,
       private readonly ProductAction $productAction,
       private readonly GetSourceItemsBySkuInterface $getSourceItemsBySku,
       private readonly SourceItemsSaveInterface $sourceItemsSave,
       private readonly PerformanceTracker $performanceTracker
    ) {
        $this->timeStart = date(
            'Y-m-d H:i:s',
            strtotime(
                sprintf(
                    '-%s %s',
                    $this->config->getProductDisableTimeValue(),
                    $this->config->getProductDisableTimeScale()
                )
            )
        );

        parent::__construct();
    }

    /**
     * Disable old products that were not updated recently
     *
     * @return int
     * @throws Exception
     * @author CreationLabs
     */
    public function run(): int
    {
        $timeNumber = $this->config->getProductDisableTimeValue();
        $timeScale = $this->config->getProductDisableTimeScale();

        $this->logger->info(
            sprintf('Disabling Wise2Sync products that were not updated for the last %s %s', $timeNumber, $timeScale)
        );

        if (is_numeric($timeNumber) && $timeScale) {
            $collection = $this->getProductCollection();
            $ids  = $collection->getAllIds();
            $skus = $collection->getColumnValues('sku');

            if (!$ids) {
                $this->outputAll('No products found to disable.', 'comment');
                return 0;
            }

            if($this->config->isDisableOldProducts()){
                // 1) DISABLE status in ALL store views
                $this->productAction->updateAttributes($ids, ['status' => Status::STATUS_DISABLED], 0); // admin store
                foreach ($this->storeManager->getStores() as $store) {
                    $this->productAction->updateAttributes($ids, ['status' => Status::STATUS_DISABLED], (int)$store->getId());
                }
            }

            if($this->config->enableOutOfStocking()){
                // 2) Set qty=0 and OUT_OF_STOCK for ALL sources (MSI)
                $progressBar = null;
                if ($this->output) {
                    $progressBar = $this->progressBarFactory->create(['output' => $this->output, 'max' => count($skus)]);
                    $progressBar->setFormat('%current%/%max% [%bar%] %percent:3s%% %elapsed% %memory:6s%'.PHP_EOL);
                    $progressBar->start();
                }

                foreach ($skus as $sku) {
                    try {
                        // Fetch all source items for SKU (Default + any custom sources)
                        $sourceItems = $this->getSourceItemsBySku->execute($sku);

                        if (!$sourceItems) {
                            $this->logger->info(sprintf('[%s] No source items found; skipping qty update', $sku));
                            $progressBar?->advance();
                            continue;
                        }

                        foreach ($sourceItems as $sourceItem) {
                            /** @var SourceItemInterface $sourceItem */
                            $sourceItem->setQuantity(0.0);
                            $sourceItem->setStatus(SourceItemInterface::STATUS_OUT_OF_STOCK); // 0
                        }
                        $this->sourceItemsSave->execute($sourceItems);

                        $this->disabledItemCount++;
                        $this->logger->info(sprintf('Disabled & zeroed qty for %s', $sku));
                    } catch (\Throwable $e) {
                        $this->logger->error(sprintf('Failed to zero qty for %s: %s', $sku, $e->getMessage()));
                    }
                    $progressBar?->advance();
                }

                $progressBar?->finish();
            }
        }

        if($this->config->isDisableOldProducts()){
            return $this->disabledItemCount;
        }
        return 0;
    }

    /**
     * @param OutputInterface|null $output
     * @return ProductDisableInterface
     * @author CreationLabs
     */
    public function setOutput(?OutputInterface $output): ProductDisableInterface
    {
        $this->output = $output;

        return $this;
    }

    /**
     * Get product collection
     * TODO: use repository
     *
     * @return Collection
     * @author CreationLabs
     */
    private function getProductCollection(): Collection
    {
        $collection = $this->productCollectionFactory->create();
        /** Force default store scope */
        $collection->setStoreId(0);
        $collection->addAttributeToSelect(['sku', 'status']);

        /** Only enabled products [1 - enabled, 2 - disabled] */
        $collection->addAttributeToFilter('status', ['eq' => 1]);

        /** Only products that were imported via Wise2Sync */
        $collection->addAttributeToFilter(ProductAttributeInterface::UPDATED_AT, ['neq' => 'NULL']);

        if ($this->getSkusForDisabling() !== null) {
            /** Only products with specified SKUs */
            $collection->addAttributeToFilter('sku', ['in' => $this->getSkusForDisabling()]);
        }else{
            /** Only products that were not updated recently */
            $collection->addAttributeToFilter(ProductAttributeInterface::UPDATED_AT, ['lteq' => $this->timeStart]);
        }

        return $collection;
    }

    /**
     * Disable old products
     *
     * @param array|null $skus
     *
     * @return int
     * @throws Exception
     * @author CreationLabs
     */
    public function disableProducts(?array $skus = null): int
    {
        if ($skus) {
            $this->setSkusForDisabling($skus);
        }
        return $this->run();
    }

    /**
     * @throws Exception
     */
    public function disableOldProductsIfNeeded(): int
    {
        $disabledItemCount = 0;
        $this->performanceTracker->trackProcess('start', 'disableOldProductsIfNeeded');
        if ($this->config->isDisableOldProducts() || $this->config->enableOutOfStocking()) {
            $this->outputAll('Disabling old products');
            try {
                $disabledItemCount = $this->disableProducts();
            } catch (Throwable $e) {
                $errorMessage = $e->getMessage();
                if (stripos($errorMessage, 'Deadlock') !== false) {
                    $message = "Database deadlock occurred while disabling old products.";
                }else{
                    $message = "Error disabling old products.";
                }
                $this->outputAll($message, 'error', $errorMessage);
            }
        }
        $this->performanceTracker->trackProcess('end', 'disableOldProductsIfNeeded');
        return $disabledItemCount;
    }

    /**
     * Disable products with no price or no qty - immediate disabling
     * @throws Exception
     */
    public function disableImmediately($skus): int
    {
        $disabledItemCount = 0;
        $this->performanceTracker->trackProcess('start', 'disableImmediatelyProductsThatHasNoPriceNoQTY');
        if (!empty($skus)) {
            $this->outputAll('Disabling products with no price or no qty - immediate disabling');
            $disabledItemCount = $this->disableProducts($skus);
        }
        $this->performanceTracker->trackProcess('end', 'disableImmediatelyProductsThatHasNoPriceNoQTY');
        return $disabledItemCount;
    }


    public function setSkusForDisabling(array $skus): ProductDisableInterface
    {
        $this->skusForDisabling = $skus;
        return $this;
    }

    private function getSkusForDisabling(): ?array
    {
        return $this->skusForDisabling;
    }

    /**
     * @param string $message
     * @param string $outputTag
     * @return void
     * @author CreationLabs
     */
    private function outputAll(string $message, string $outputTag = 'info'): void
    {
        $method = method_exists($this->importLogger, $outputTag) ? $outputTag : 'info';
        $this->importLogger->$method($message);
        $this->output?->writeln(sprintf('<%1$s>%2$s</%1$s>', $outputTag, OutputFormatter::escape($message)));
    }
}
