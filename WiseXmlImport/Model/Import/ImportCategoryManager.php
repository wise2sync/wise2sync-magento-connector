<?php

namespace CreationLabs\WiseXmlImport\Model\Import;

use CreationLabs\WiseXmlImport\Model\Api;
use CreationLabs\WiseXmlImport\Model\CategoryManager;
use CreationLabs\WiseXmlImport\Model\ProcessHelper;
use Throwable;

class ImportCategoryManager {

    private array $failedCategories = [];
    public function __construct(
        private readonly Api $api,
        private readonly ProcessHelper $processHelper,
        private readonly ImportHelper $importHelper,
        private readonly CategoryManager $categoryManager,
        private readonly PerformanceTracker $performanceTracker
    )
    {}

    public function prepareImportCategories($sourceFile): array
    {
        $this->performanceTracker->trackProcess('start', 'prepareImportCategories');
        $incomingCategories = $this->getIncomingCategories($sourceFile);

        $this->importHelper->outputAll('Importing categories');

        foreach ($incomingCategories as $category) {
            try {
                $this->categoryManager->ensureCategoryPathAndGetId((string)$category);
            } catch (Throwable $e) {
                $this->importHelper->outputAll('Error while importing categories.', 'error', $e->getMessage());
                $this->failedCategories[] = $category;
            }
        }

        $this->logAboutFailedToCreateCategories();

        $this->importHelper->outputAll('Categories import - finished');

        $this->performanceTracker->trackProcess('end', 'prepareImportCategories');

        return $this->failedCategories;
    }

    private function logAboutFailedToCreateCategories(): void
    {
        if (empty($this->failedCategories)) {
            return;
        }

        $message = '⚠️ Some categories could not be created due to Magento restrictions.' . PHP_EOL .
            'Please try to add the following categories manually in the Admin Panel:' . PHP_EOL . PHP_EOL;
        foreach ($this->failedCategories as $category) {
            $message .= " - {$category}" . PHP_EOL;
        }

        $this->importHelper->outputAll($message);
    }

    /**
     * @param       $sourceFile
     *
     * @return array
     */
    public function getIncomingCategories($sourceFile): array
    {
        $incomingCategories = [];

        foreach ($this->api->getRow($sourceFile) as $productData) {
            foreach ($productData as $attributeName => $attributeValue) {
                if (($attributeName === 'categories') && !empty($attributeValue)) {
                    if (!in_array($attributeValue, $incomingCategories, true)) {
                        $incomingCategories[] = $attributeValue;
                    }
                }
            }
        }

        return $incomingCategories;
    }

    public function fixCategoriesAfterDuplicatesRemoval(): void
    {
        $from = 2271;
        $to = 265;
        dump('are you sure?');
        dump("from : $from");
        dump("to : $to");
        die(); //uncomment if sure
        $this->categoryManager->moveProductsFromOneParentalCategoryToAnother($from, $to);
    }
}