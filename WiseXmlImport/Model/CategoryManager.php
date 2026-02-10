<?php

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Model\Import\ImportHelper;
use Exception;
use Magento\Catalog\Api\CategoryListInterface;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Api\CategoryLinkManagementInterface;
use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Psr\Log\LoggerInterface;

class CategoryManager
{
    public const DEFAULT_STORE_ID = 0;

    public function __construct(
        private readonly CategoryFactory $categoryFactory,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly CategoryListInterface $categoryList,
        private readonly CategoryLinkManagementInterface $categoryLinkManagement,
        private readonly StoreManagerInterface $storeManager,
        private readonly ImportHelper $importHelper,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly LoggerInterface $categoryLogger,
    ) {}

    /**
     * Ensures that the full category path exists in the Magento catalog.
     *
     * For each segment in the given category path (e.g., "Default Category/Furniture/Beds"),
     * it checks whether a category with the given name and parent exists.
     * If not, it creates the category under the current parent.
     *
     * It also handles URL key uniqueness per parent and skips "Default Category" as a virtual root.
     *
     * @param string $categoryPath Category path string (e.g., "Default Category/Furniture/Beds")
     * @return void
     * @throws CouldNotSaveException
     * @throws NoSuchEntityException
     */
    public function ensureCategoryPathAndGetId(string $categoryPath): void
    {
        $magentoCategories = $this->getAllMagentoCategories();

        foreach ($magentoCategories as $category) {
            if (str_ends_with($category['category_path'], $categoryPath)) {
                return;
            }
        }

        $categoryNames = array_map('trim', explode('/', $categoryPath));
        $firstCategorySegment = trim($categoryNames[0]);

        [$rootCategoryId, $categoryNames] = $this->findRootCategoryId($firstCategorySegment, $categoryNames);

        $this->createMissingCategory($rootCategoryId, $categoryNames);
    }

    private function findCategoryByNameAndParent(string $name, int $parentId, int $storeId = self::DEFAULT_STORE_ID): ?CategoryInterface
    {
        $collection = $this->categoryFactory->create()->getCollection()
            ->setStoreId($storeId)
            ->addAttributeToSelect('*')
            ->addAttributeToFilter('name', $name)
            ->addAttributeToFilter('parent_id', $parentId)
            ->setPageSize(1);

        return $collection->getFirstItem()->getId() ? $collection->getFirstItem() : null;
    }

    /**
     * Generates a unique, SEO-friendly URL key for a category.
     *
     * Magento requires each category's `url_key` to be unique *within the same parent*.
     * However, due to bugs or modules (like Webkul, Magefan, etc.), duplicate `url_key`s can cause save failures
     * — even if parents differ. This method ensures the generated `url_key` does not conflict globally.
     *
     * It normalizes the name (lowercase, hyphenated) and appends `-1`, `-2`, etc. if needed to ensure uniqueness.
     *
     * @param string $name The category name to base the URL key on (e.g. "Traaditangid")
     * @return string A safe, unique URL key for use in category creation
     */
    private function generateUrlKey(string $name): string
    {
        $maxLength = 180; // safe for Magento rewrites
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        $base = substr($base, 0, $maxLength);

        $urlKey = $base;
        $i = 1;

        // existing keys (global/admin)
        $collection = $this->categoryFactory->create()->getCollection()
            ->addAttributeToSelect('url_key')
            ->addAttributeToFilter('url_key', ['like' => $base . '%'])
            ->setStoreId(self::DEFAULT_STORE_ID);

        $existingKeys = $collection->getColumnValues('url_key');

        // Ensure uniqueness
        while (in_array($urlKey, $existingKeys)) {
            $suffix = '-' . $i++;
            $trimmedBase = substr($base, 0, $maxLength - strlen($suffix)); // ensure final length never exceeds max
            $urlKey = $trimmedBase . $suffix;
        }

        return $urlKey;
    }

    public function getAllMagentoCategories(): array
    {
        $categoryList = $this->getAllMagentoCategoriesForStore();

        $categoryIdPaths = [];

        foreach ($categoryList as $category) {
            $categoryIdPaths[] = $category['path'];
        }
        $result = [];
        foreach ($categoryIdPaths as $categoryIdPath) {
            $categoryNamesPath = [];

            $categoryIds = explode('/', $categoryIdPath);
            foreach ($categoryIds as $categoryId) {
                if (isset($categoryList[$categoryId])) {
                    $categoryNamesPath[] = $categoryList[$categoryId]['name'];
                }
            }

            $categoryNamesPath = implode('/', $categoryNamesPath);
            $result[] = [
                'category_path' => $categoryNamesPath,
                'category_id_path' => $categoryIdPath,
            ];
        }

        return $result;
    }

    public function getAllMagentoCategoriesForStore(int $storeId = self::DEFAULT_STORE_ID): array
    {
        $searchCriteria = $this->searchCriteriaBuilder->create();
        $items = $this->categoryList->getList($searchCriteria)->getItems();

        $result = [];

        foreach ($items as $item) {
            $category = $this->categoryRepository->get($item->getId(), $storeId);
            $categoryId = $category->getId();
            $result[$categoryId] = [
                'id'        => $categoryId,
                'name'      => $category->getName(),
                'parent_id' => $category->getParentId(),
                'level'     => $category->getLevel(),
                'path'      => $category->getPath(),
                'active'    => $category->getIsActive(),
            ];
        }

        return $result;
    }

    /**
     * @param int   $rootCategoryId
     * @param array $categoryNames
     *
     * @return void
     */
    public function createMissingCategory(int $rootCategoryId, array $categoryNames): void
    {
        $parentId = $rootCategoryId;
        foreach ($categoryNames as $categoryName) {
            $category = $this->findCategoryByNameAndParent($categoryName, $parentId);

            if (!$category) {
                $category = $this->createChildCategory($categoryName, $parentId);
            }

            $parentId = $category->getId();
        }
    }/**
 * @param string $firstCategorySegment
 * @param array  $categoryNames
 *
 * @return array
 * @throws NoSuchEntityException
 */
    public function findRootCategoryId(string $firstCategorySegment, array $categoryNames): array
    {
        try {
            $rootCategory = $this->findCategoryByNameAndParent($firstCategorySegment, 1); // Look under Magento's system root

            if ($rootCategory) {
                $rootCategoryId = (int)$rootCategory->getId();
                array_shift($categoryNames);
            } else {
                throw new \RuntimeException("Root category [$firstCategorySegment] not found.");
            }
        } catch (Exception $e) {
            $rootCategoryId = (int)$this->storeManager->getStore()->getRootCategoryId();

            try {
                $category = $this->categoryRepository->get($rootCategoryId);
                $rootCategoryName = $category->getName();
            } catch (Exception $ex) {
                $rootCategoryName = 'Unknown';
            }

            $basicMessage = "Error finding given root category, switching to store root category [ID: $rootCategoryId, Name: $rootCategoryName].";
            $this->importHelper->outputAll($basicMessage, 'error', $e->getMessage());
        }

        return [
            $rootCategoryId,
            $categoryNames
        ];
    }

    public function moveProductsFromOneParentalCategoryToAnother(
        int $categoryIdFrom,
        int $categoryIdTo
    ): void {
        $fromCategory = $this->categoryRepository->get($categoryIdFrom, self::DEFAULT_STORE_ID);
        $toCategory   = $this->categoryRepository->get($categoryIdTo, self::DEFAULT_STORE_ID);

        $fromChildren = $this->extractChildrenCategories($fromCategory);
        $toChildren   = $this->extractChildrenCategories($toCategory);

        // 1) FIRST move children
        if (!empty($fromChildren)) {
            $connected = $this->findConnectedCategoriesByNames($fromChildren, $toChildren);
            foreach ($connected as $pair) {
                $this->moveProductsFromOneParentalCategoryToAnother($pair['from_id'], $pair['to_id']);
            }

            // Handle children that exist in FROM but missing in TO
            foreach ($fromChildren as $fromChildId => $name) {
                $found = false;

                foreach ($connected as $pair) {
                    if ($pair['from_id'] === $fromChildId) {
                        $found = true;
                        break;
                    }
                }

                if (!$found) {
                    $newCategory = $this->createChildCategory($name, $categoryIdTo);      // create missing child in destination
                    $this->moveProductsFromOneParentalCategoryToAnother($fromChildId, (int)$newCategory->getId());
                }
            }
        }

        // 2) AFTER children are clean → move parent products
        $this->moveProductsFromOneCategoryToAnother($categoryIdFrom, $categoryIdTo);
    }

    public function moveProductsFromOneCategoryToAnother(
        int $categoryIdFrom,
        int $categoryIdTo
    ): void {
        $fromCategory = $this->categoryRepository->get($categoryIdFrom, self::DEFAULT_STORE_ID);
        $productIds   = $fromCategory->getProductCollection()->getAllIds();

        if (!$productIds) {
            return;
        }
        $movedSkus = [];

        foreach ($productIds as $productId) {
            $product = $this->productRepository->getById($productId);
            $sku = $product->getSku();
            $movedSkus[] = $sku;

            $currentCategoryIds = $product->getCategoryIds();
            $newCategoryIds = $currentCategoryIds;

            $newCategoryIds[] = $categoryIdTo;

            $newCategoryIds = array_unique($newCategoryIds);
            $newCategoryIds = array_diff($newCategoryIds, [$categoryIdFrom]);
            $newCategoryIds = array_values($newCategoryIds);

            $this->categoryLinkManagement->assignProductToCategories($sku, $newCategoryIds);
        }

        $this->logCategoryMove($categoryIdFrom, $categoryIdTo, $movedSkus);
    }

    private function extractChildrenCategories(CategoryInterface $parent): array
    {
        $parent->setStoreId(self::DEFAULT_STORE_ID);
        $children = $parent->getChildrenCategories()->getItems();

        $output = [];
        foreach ($children as $child) {
            $child->setStoreId(self::DEFAULT_STORE_ID);
            $output[$child->getId()] = $child->getName();
        }
        return $output;
    }

    private function findConnectedCategoriesByNames(array $initialChildrenCategories, array $destinationChildrenCategories): array
    {
        $connectedCategories = [];
        foreach ($initialChildrenCategories as $initialCategoryId => $initialCategoryName) {
            foreach ($destinationChildrenCategories as $destinationCategoryId => $destinationCategoryName) {
                if ($initialCategoryName === $destinationCategoryName) {
                    $connectedCategories[] = [
                        'name' => $initialCategoryName,
                        'from_id' => $initialCategoryId,
                        'to_id' => $destinationCategoryId
                    ];
                }
            }
        }
        return $connectedCategories;
    }

    private function createChildCategory(string $name, int $parentId): CategoryInterface
    {
        $new = $this->categoryFactory->create();
        $new
            ->setName($name)
            ->setIsActive(true)
            ->setParentId($parentId)
            ->setIncludeInMenu(true)
            ->setCustomAttributes([
                'is_anchor' => 1,
                'url_key' => $this->generateUrlKey($name),
            ]);

        return $this->categoryRepository->save($new);
    }

    private function getCategoryFullPath(int $categoryId): string
    {
        $cat = $this->categoryRepository->get($categoryId, self::DEFAULT_STORE_ID);

        $ids = explode('/', $cat->getPath());
        $names = [];

        foreach ($ids as $id) {
            if ($id == 1) { continue; } // ignore root
            try {
                $c = $this->categoryRepository->get($id, self::DEFAULT_STORE_ID);
                $names[] = "{$c->getName()} (ID:{$id})";
            } catch (Exception $e) {
                $this->categoryLogger->error($e->getMessage());
            }
        }

        return implode(' > ', $names);
    }

    private function logCategoryMove(int $fromId, int $toId, array $skus): void
    {
        $fromPath = $this->getCategoryFullPath($fromId);
        $toPath   = $this->getCategoryFullPath($toId);

        $log = [
            'CATEGORY MIGRATION' =>[
                'FROM' => $fromPath,
                'TO' => $toPath,
                'Moved SKUs count' => count($skus),
                'Moved SKUs' => implode('; ', $skus),
            ]

        ];

        $this->categoryLogger->info(print_r($log, true));
    }
}