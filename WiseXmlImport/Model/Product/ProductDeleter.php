<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Product;

use CreationLabs\WiseXmlImport\Api\ProductAttributeInterface;
use Exception;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\State;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Helper\ProgressBarFactory;

class ProductDeleter extends DataObject
{
    public const DELETE_SELECTED = 'selected';
    public const DELETE_ALL = 'all';
    private CollectionFactory $productCollectionFactory;

    private State $appState;

    private Registry $registry;

    private LoggerInterface $logger;

    private ProgressBarFactory $progressBarFactory;

    public function __construct(
        CollectionFactory $productCollectionFactory,
        State $appState,
        Registry $registry,
        LoggerInterface $logger,
        ProgressBarFactory $progressBarFactory
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->appState = $appState;
        $this->registry = $registry;
        $this->logger = $logger;
        $this->progressBarFactory = $progressBarFactory;
        $this->output = null;

        parent::__construct();
    }

    /**
     * @return null
     */
    public function getOutput()
    {
        return $this->output;
    }

    /**
     * @param null $output
     */
    public function setOutput($output): void
    {
        $this->output = $output;
    }

    /**
     * Removes products that were imported via Wise2Sync
     *
     * @param string $mode
     * @param array  $skuToDelete
     *
     * @return void
     * @throws LocalizedException
     */
    public function deleteProducts(string $mode, array $skuToDelete = []): void
    {
        $progressBar = null;
        // TODO: don't use deprecated 'registry with Magento 2.5 - it probably won't work'
        $this->registry->register('isSecureArea', true);
        $collection = $this->getProductsToDelete($mode, $skuToDelete);
        $productCount = count($collection);

        if ($productCount === 0) {
            $this->logDeletionMessage('No Wise2Sync products found', 'warning');
        } else {
            if ($this->getOutput()) {
                $progressBar = $this->progressBarFactory->create(['output' => $this->getOutput(),'max' => $productCount]);
                $progressBar->setFormat('%current%/%max% [%bar%] %percent:3s%% %elapsed% %memory:6s%' . PHP_EOL);
                $progressBar->start();
            }
            $this->appState->setAreaCode('frontend');
            $count = 0;

            foreach ($collection as $product) {
                try {
                    $sku = $product->getSku();
                    $product->delete();
                    $this->logDeletionMessage("Deleted product: $sku");
                } catch (Exception $e) {
                    $message = sprintf('Unable to delete product %s: %s',$product->getSku(),$e->getMessage());
                    $this->logDeletionMessage($message, 'warning');
                }

                $count++;

                if ($count % 100 === 0 || $count === $productCount) {
                    $percent = 100 * $count / $productCount;
                    $this->logDeletionMessage(sprintf('Progress: %s / %s [ %s ]',$count,$productCount,number_format($percent, 2) . '%'));
                }

                $progressBar?->advance();
            }
        }
    }


    /**
     * @param string $mode
     * @param array  $skuToDelete
     *
     * @return Collection
     */
    private function getProductsToDelete(string $mode, array $skuToDelete = []): Collection
    {
        $collection = $this->productCollectionFactory->create()
            ->addAttributeToSelect('*')
            ->addAttributeToFilter(ProductAttributeInterface::UPDATED_AT, ['neq' => 'NULL'])
            ->load();

        if ($mode === self::DELETE_SELECTED && !empty($skuToDelete)) {
            foreach ($collection as $product) {
                if (!in_array($product['sku'], $skuToDelete, true)) {
                    $collection->removeItemByKey($product->getId());
                }
            }
        }

        return $collection;
    }

    private function logDeletionMessage(string $message, string $type = ''): void
    {
        if ($type === 'warning'){
            $this->logger->warning($message);
            echo $message . PHP_EOL;
        }else{
            $this->logger->info($message);
        }
    }
}
