<?php

namespace CreationLabs\WiseXMLExport\Model;

use CreationLabs\WiseXMLExport\Api\Data\ProfileInterface;
use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;
use CreationLabs\WiseXMLExport\Api\ExportInterface;
use CreationLabs\WiseXMLExport\Api\ProfileRepositoryInterface as ProfileRepository;
use CreationLabs\WiseXMLExport\Api\TaskRepositoryInterface;
use CreationLabs\WiseXMLExport\Logger\Logger;
use CreationLabs\WiseXMLExport\Model\Managers\AttributeManager;
use CreationLabs\WiseXMLExport\Model\Managers\CategoryManager;
use Generator;
use http\Exception;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface as ProductRepository;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface as SearchCriteria;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\DataObject;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface as StoreManager;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable as ConfigurableProductType;
use Magento\GroupedProduct\Model\Product\Type\Grouped as GroupedProductType;
use Throwable;

/**
 * Class Export
 *
 * @package CreationLabs\WiseXMLExport\Model
 */
class Export extends DataObject implements ExportInterface
{
    public Flag $flag;
    private TaskInterface $task;
    private ProfileInterface $profile;
    private Config $config;
    private Logger $logger;
    private DateTime $date;
    private TaskRepositoryInterface $taskRepository;
    private StoreManager $storeManager;
    private ProductRepository $productRepository;
    private SearchCriteriaBuilder $searchCriteriaBuilder;
    private ProfileRepository $profileRepository;
    private CategoryManager $categoryManager;

    public array $exportTypes;
    private array $exportProductData;
    private array $parentProductTypes;
    private array $storeData = [];
    private int $processedItemCount = 0;
    private int $exportedItemCount = 0;
    private array $excludedCategories;


    /**
     * Export constructor
     */
    public function __construct(
        Config $config,
        Flag $flag,
        Logger $logger,
        DateTime $date,
        TaskRepositoryInterface $taskRepository,
        StoreManager $storeManager,
        ProductRepository $productRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        ProfileRepository $profileRepository,
        ConfigurableProductType $configurableProductType,
        GroupedProductType $groupedProductType,
        CategoryManager $categoryManager,
        AttributeManager $attributeManager,
        array $exportTypes = [],
        array $excludedCategories = []
    ) {
        $this->config = $config;
        $this->flag = $flag;
        $this->logger = $logger;
        $this->date = $date;
        $this->taskRepository = $taskRepository;
        $this->storeManager = $storeManager;
        $this->productRepository = $productRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->profileRepository = $profileRepository;
        $this->categoryManager = $categoryManager;
        $this->attributeManager = $attributeManager;

        $this->exportTypes = $exportTypes;
        $this->excludedCategories = $excludedCategories;

        $this->parentProductTypes = [
            $configurableProductType,
            $groupedProductType,
        ];

        foreach ($storeManager->getStores() as $store) {
            $this->storeData[$store->getStoreId()] = $store;
        }

        $this->flag->setFlagFileName(ExportInterface::FLAG_FILE);

        parent::__construct();
    }

    /**
     * @inheritDoc
     * @throws LocalizedException
     */
    public function run(TaskInterface $task): void
    {
        $this->task = $task;
        $this->profile = $this->profileRepository->get($task->getProfileId());

        $this->storeAttributeCodes = explode(',', $this->profile->getExportMultistoreAttributes());
        $this->exportStores = explode(',', $this->profile->getExportMultistoreStores());

        $this->generateHash($this->profile);

        $this->flag->createFlag();

        $this->task->setPid($this->flag->getFlagPid())
            ->setExecutedAt($this->date->gmtDate())
            ->setFinishedAt('')
            ->setState($this->task::STATE_RUNNING);

        $message = __('Running export.');
        $this->logger->info($message);

        $this->_updateTask($this->task, $message);


        try {
            $this->deletePreviousExportFile();
            $this->processProductData();

            foreach ($this->exportTypes as $exportType) {
                if (in_array($exportType['code'], $this->config->getExportFormat(), true)) {
                    if (method_exists($exportType['object'], 'finalizeExport')) {
                        $exportType['object']->finalizeExport($this->profile->getHash());
                    }
                }
            }

            $statusMessage = __('Export finished');
            $this->logger->info($statusMessage);

            $this->_updateTask($this->task, $statusMessage, true);
        } catch (Exception $e) {
            $this->logger->error($e->getMessage());
            $this->task->setMessage($e->getMessage());
            $this->taskRepository->save($this->task);
            $this->unflag();
            return;
        } catch (NoSuchEntityException $e) {
            $this->logger->error($e->getMessage());
            $this->task->setMessage($e->getMessage());
            $this->taskRepository->save($this->task);
            $this->unflag();
            return;
        } catch (LocalizedException $e) {
            $this->logger->error($e->getMessage());
            $this->task->setMessage($e->getMessage());
            $this->taskRepository->save($this->task);
            $this->unflag();
            return;
        }
    }

    /**
     * @param            $product
     * @param array      $filter
     * @param array|null $attributesToExtractValues
     * @param bool       $isMediaSelected
     *
     * @return array|null
     * @throws NoSuchEntityException
     */
    public function prepareSingleProduct($product, array $filter, ?array $attributesToExtractValues, bool $isMediaSelected): ?array
    {
        $productData = $this->attributeManager->getProductDataIfMatchesFilter($product, $filter);
        if (!is_array($productData)) {
            $this->logger->info('Product skipped. Reason: '.$productData);
            return null;
        }

        $productData['entity_id'] = $product->getId();
        $productData = $this->getProductParentData($product, $productData);
        $productData = $this->getProductCategories($product, $productData);

        $collectedProductData = $this->attributeManager->collectProductAttributeValues($product, $attributesToExtractValues);
        $productData += $collectedProductData;
        if ($isMediaSelected) {
            $productData['images'] = $this->getMediaGallery($product);
        }

        return $productData;
    }

    private function getProducts(): Generator
    {
        $currentPage = 1;
        $maxProducts = $this->profile->getAdvancedTestProductAmount();
        $fetchedTotal = 0;

        $baseFilters = [
            ['field' => 'status', 'value' => explode(',', $this->profile->getFilterStatus()), 'condition_type' => 'in'],
            ['field' => 'visibility', 'value' => explode(',', $this->profile->getFilterVisibility()), 'condition_type' => 'in'],
            ['field' => 'type_id', 'value' => explode(',', $this->profile->getFilterProductType()), 'condition_type' => 'in'],
            ['field' => 'website_id', 'value' => $this->profile->getFilterWebsite(), 'condition_type' => 'eq']
        ];

        if ($testSku = $this->profile->getAdvancedTestProductSku()) {
            $baseFilters = [
                ['field' => 'sku', 'value' => $testSku, 'condition_type' => 'eq']
            ];
        }

        while (true) {
            /** @var \Magento\Framework\Api\SearchCriteriaBuilder $builder */
            $builder = $this->searchCriteriaBuilder;
            $builder->setPageSize(ExportInterface::BATCH_SIZE);
            $builder->setCurrentPage($currentPage);

            foreach ($baseFilters as $filter) {
                $builder->addFilter($filter['field'], $filter['value'], $filter['condition_type']);
            }

            $searchCriteria = $builder->create();
            $result = $this->productRepository->getList($searchCriteria);
            $items = $result->getItems();
            $count = count($items);

            if ($count === 0) {
                break;
            }

            foreach ($items as $product) {
                yield $product;
                $fetchedTotal++;

                if ($fetchedTotal >= $maxProducts && $maxProducts !== null) {
                    $this->logger->info("Reached export cap of {$maxProducts} products, stopping query.");
                    return;
                }
            }

            $currentPage++;
            unset($items, $result);
            gc_collect_cycles();

            $this->searchCriteriaBuilder->setFilterGroups([]);
        }
    }

    /**
     * Remove exporter flag
     *
     * @author CreationLabs
     */
    public function unflag(): void
    {
        $this->flag->removeFlag();
    }

    /**
     * @param ProductInterface $product
     * @param array            $productData
     *
     * @return array
     */
    public function getProductCategories(ProductInterface $product, array $productData): array
    {
        $productCategoryIds = array_diff($product->getCategoryIds(), $this->excludedCategories);

        $productData['categories_ids'] = $productCategoryIds;
        $productData['categories_labels'] = $this->categoryManager->getCategoryLabels($productCategoryIds);
        $productData['categories_full_paths'] = array_values($this->categoryManager->getCategoryFullPaths($productCategoryIds));

        return $productData;
    }

    /**
     * Process the product data
     *
     * @throws NoSuchEntityException|LocalizedException
     * @author CreationLabs
     */
    private function processProductData(): void
    {
        $this->storeManager->setCurrentStore($this->profile->getExportMultistoreDefaultStore());

        $userSelectedAttributes = explode(',', $this->profile->getExportAttributes());
        [$userSelectedAttributes, $isMediaSelected] = $this->extractMediaAttributeFlag($userSelectedAttributes);

        $attributesToExtractValues = $this->attributeManager->prepareAttributesList($userSelectedAttributes);
        $filter = $this->getFilterData();

        foreach ($this->getProducts() as $product) {
            $this->processedItemCount++;

            $productData = $this->prepareSingleProduct($product, $filter, $attributesToExtractValues, $isMediaSelected);
            if (!$productData){
                continue;
            }

            $this->exportedItemCount++;
            $this->exportProductData[] = $productData; // so i here still collect all 250k ? i need to write down to file every 1000 so i wont waste memory

            if ($this->processedItemCount % ExportInterface::BATCH_SIZE === 0) {
                $message = sprintf('Exporting items: %s', $this->processedItemCount);
                $this->_updateTask($this->task, $message);
                $this->logger->info($message);
                $this->flushExportBatch();
            }

            unset($productData);
        }

        if (!empty($this->exportProductData)) {
            $this->flushExportBatch();
        }
    }

    private function extractMediaAttributeFlag(array $attributes): array
    {
        $isMediaSelected = false;

        foreach ($attributes as $key => $attribute) {
            if ($attribute === 'media_gallery') {
                $isMediaSelected = true;
                unset($attributes[$key]);
            }
        }

        return [$attributes, $isMediaSelected];
    }

    private function flushExportBatch(): void
    {
        foreach ($this->exportTypes as $exportType) {
            if (in_array($exportType['code'], $this->config->getExportFormat(), true)) {
                $this->logger->info('appending ' . count($this->exportProductData));
                $exportType['object']->appendBatch($this->exportProductData, $this->profile->getHash());
            }
        }

        $this->logger->info(sprintf('Flushed batch of %d items to export file.', count($this->exportProductData)));

        $this->exportProductData = [];
        gc_collect_cycles();
    }


    /**
     * Get parent product if exists
     * @param ProductInterface $product
     * @param array            $productData
     *
     * @return array
     */
    public function getProductParentData(ProductInterface $product, array $productData): array
    {
        $parentProduct = $this->getParentProduct($product);
        $productData['parent_sku'] = $parentProduct ? $parentProduct->getSku() : null;
        if ($parentProduct) {
            unset($parentProduct);
        }

        return $productData;
    }

    /**
     * @return array
     */
    public function getFilterData(): array
    {
        return [
            'website_id'  => $this->profile->getFilterWebsite(),
            'status'      => $this->profile->getFilterStatus(),
            'visibility'  => explode(',', $this->profile->getFilterVisibility()),
            'productType' => explode(',', $this->profile->getFilterProductType()),
            'price'       => [
                'minPrice' => $this->profile->getFilterPriceMin(),
                'maxPrice' => $this->profile->getFilterPriceMax(),
            ],
            'stock'       => [
                'minStock' => $this->profile->getFilterStockMin(),
                'maxStock' => $this->profile->getFilterStockMax(),
            ]
        ];
    }


    /**
     * Get product URL from given store
     *
     * @param ProductInterface $product
     * @param int $storeId
     *
     * @return string
     * @author CreationLabs
     */
    private function getProductUrl(ProductInterface $product, int $storeId): string
    {
        if ($storeId) {
            $product->setStoreId($storeId);
        }

        if ($urlModel = $product->getUrlModel()) {
            return strtok($urlModel->getUrl($product), '?');
        }

        return '';
    }

    /**
     * @param $imagePath
     * @param $product
     *
     * @return string
     * @throws NoSuchEntityException
     * @author CreationLabs
     */
    private function getImageAttributeValue($imagePath, $product): string
    {
        return $this->storeManager
            ->getStore($product->getStore())
            ->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . 'catalog/product/' . ltrim($imagePath, '/');
    }

    /**
     * @param TaskInterface $task
     * @param string|null $statusMessage
     * @param bool $finish
     *
     * @author CreationLabs
     */
    private function _updateTask(TaskInterface $task, ?string $statusMessage = null, bool $finish = false): void
    {
        if ($statusMessage) {
            $task->setMessage($statusMessage);
        }

        if ($finish) {
            $task->setState($task::STATE_FINISHED);
            $task->setFinishedAt($this->date->gmtDate());
        }

        $task->setProcessedAmount($this->processedItemCount);
        $task->setExportedAmount($this->exportedItemCount);
        $task->setSkippedAmount($this->processedItemCount - $this->exportedItemCount);

        $this->taskRepository->save($task);
    }

    /**
     * @param $product
     *
     * @return mixed
     * @throws NoSuchEntityException
     * @author CreationLabs
     */
    private function getMediaGallery($product)
    {
        $images = [];

        foreach (($product->getMediaGallery())['images'] as $image) {
            if ($this->config->getIsRemovePubFromMediaUrls()) {
                $images[] = str_replace('/pub/media/', '/media/', $this->getImageAttributeValue($image['file'], $product));
            } else {
                $images[] = $this->getImageAttributeValue($image['file'], $product);
            }
        }

        return $images;
    }

    /**
     * Creates new export hash if it does not exist yet
     *
     * @param ProfileInterface $profile
     *
     * @throws LocalizedException
     * @author CreationLabs
     */
    private function generateHash(ProfileInterface $profile): void
    {
        if (!$profile->getHash()) {
            $profile->setHash(md5(time()));
            $this->profileRepository->save($profile);
        }
    }


    /**
     * Get parent product from child
     *
     * @param ProductInterface $product
     *
     * @return ProductInterface|null
     * @author CreationLabs
     */
    private function getParentProduct(ProductInterface $product): ?ProductInterface
    {
        foreach ($this->parentProductTypes as $parentProductType) {
            $parentIds = $parentProductType->getParentIdsByChild($product->getId());

            if (count($parentIds)) {
                try {
                    return $this->productRepository->getById(reset($parentIds));
                } catch (NoSuchEntityException $e) {
                    return null;
                }
            }
        }

        return null;
    }

    private function deletePreviousExportFile(): void
    {
        foreach ($this->exportTypes as $exportType) {
            if (in_array($exportType['code'], $this->config->getExportFormat(), true)) {
                if (method_exists($exportType['object'], 'removeFile')) {
                    $exportType['object']->removeFile($this->profile->getHash());
                }
            }
        }
    }
}
