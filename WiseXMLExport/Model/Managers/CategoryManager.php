<?php

namespace CreationLabs\WiseXMLExport\Model\Managers;

use Exception;
use Magento\Catalog\Api\CategoryRepositoryInterface;

class CategoryManager
{
    private CategoryRepositoryInterface $categoryRepository;

    public function __construct(
        CategoryRepositoryInterface $categoryRepository
    ) {
        $this->categoryRepository = $categoryRepository;
    }

    public function getCategoryLabels(array $categoryIds): array
    {
        $labels = [];

        foreach ($categoryIds as $id) {
            try {
                $categoryPathId = $this->categoryRepository->get($id);
                $labels[$id] = $categoryPathId ? $categoryPathId->getName() : '';
            } catch (Exception $e) {
                continue;
            }
        }

        return $labels;
    }

    public function getCategoryFullPaths(array $categoryIds): array
    {
        $paths = [];

        foreach ($categoryIds as $id) {
            try {
                $category = $this->categoryRepository->get($id);
                $pathIds = explode('/', $category->getPath());
                $pathNames = [];

                foreach ($pathIds as $pathId) {
                    // skip root (1) and "Default Category" (2) if you want cleaner paths
                    if (in_array($pathId, ['1', '2'], true)) {
                        continue;
                    }
                    $categoryPathId = $this->categoryRepository->get($pathId);
                    $pathNames[] = $categoryPathId ? $categoryPathId->getName() : '';
                }

                $paths[$id] = implode(' > ', $pathNames);
            } catch (Exception $e) {
                continue;
            }
        }

        return $paths;
    }
}
