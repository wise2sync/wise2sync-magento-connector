<?php

namespace CreationLabs\WiseXmlImport\Model\Import;

use CreationLabs\WiseXmlImport\Api\AttributeManagerInterface;
use CreationLabs\WiseXmlImport\Model\Api;
use CreationLabs\WiseXmlImport\Model\ProcessHelper;
use Magento\Eav\Model\Config as EavConfig;

class ImportAttributeManager {

    private array $failedAttributes = [];
    public function __construct(
        private readonly Api $api,
        private readonly AttributeManagerInterface $attributeManager,
        private readonly ProcessHelper $processHelper,
        private readonly ImportHelper $importHelper,
        private readonly PerformanceTracker $performanceTracker,
        private readonly EavConfig $eavConfig
    )
    {}

    public function prepareImportAttributes($sourceFile): array
    {
        $this->performanceTracker->trackProcess('start', 'prepareImportAttributes');

        $productsAttributesWithValues = $this->getProductsAttributesWithValues($sourceFile);
        $this->importProductAttributes($productsAttributesWithValues);

        $this->performanceTracker->trackProcess('end', 'prepareImportAttributes');

        return $this->getFailedAttributes();

    }

    private function getProductsAttributesWithValues(string $sourceFile): array
    {
        $verifiedAttributes = [];
        $illegalAttributes = [];
        $rawAttributeNames = [];
        $additionalCustomAttributes = [];

        $csvHeaders = $this->api->getHeaders($sourceFile);
        foreach ($csvHeaders as $header) {
            if (str_starts_with($header, 'additional_custom_attributes/')) {
                $additionalCustomAttributes[] = $header;
                $rawAttributeNames[] = str_replace('additional_custom_attributes/', '', $header);
            } else {
                $rawAttributeNames[] = $header;
            }
        }

        foreach ($rawAttributeNames as $name) {
            if ($this->attributeManager->isOptionAttribute($name) && $name !== 'visibility') {
                $verifiedAttributes[] = $name;
            } else {
                $illegalAttributes[] = $name;
            }
        }

        $attributes = [];
        foreach ($this->api->getRow($sourceFile) as $productData) {
            $this->processAdditionalAttributes(
                $productData['additional_attributes'] ?? '',
                $verifiedAttributes,
                $illegalAttributes,
                $attributes
            );

            $this->processAdditionalCustomAttributes(
                $productData,
                $additionalCustomAttributes ?? [],
                $verifiedAttributes,
                $attributes
            );
        }

        return $attributes;
    }

    private function processAdditionalAttributes(
        string $attributeString,
        array &$verifiedAttributes,
        array &$illegalAttributes,
        array &$attributes
    ): void {
        foreach (explode(',', $attributeString) as $attribute) {

            if (!str_contains($attribute, '=')) {
                continue;
            }

            [$name, $value] = explode('=', $attribute, 2);
            if (empty($name) || empty($value)) {
                continue;
            }

            if (!in_array($name, $verifiedAttributes, true) && !in_array($name, $illegalAttributes, true)) {
                if ($this->attributeManager->isOptionAttribute($name)) {
                    $verifiedAttributes[] = $name;
                } else {
                    $illegalAttributes[] = $name;
                    continue;
                }
            }

            if (in_array($name, $verifiedAttributes, true)) {
                $attributes[$name][] = $value;
                $attributes[$name] = array_unique($attributes[$name]);
            }
        }
    }

    private function processAdditionalCustomAttributes(
        array $productData,
        array $customHeaders,
        array $verifiedAttributes,
        array &$attributes
    ): void {
        $attributesToSelect = array_merge($customHeaders, $verifiedAttributes);
        foreach ($attributesToSelect as $header) {

            if (empty($productData[$header])) {
                continue;
            }

            $name = str_replace('additional_custom_attributes/', '', $header);
            $value = $productData[$header];

            if (in_array($name, $verifiedAttributes, true)) {
                $attributes[$name][] = $value;
                $attributes[$name] = array_unique($attributes[$name]);
            }
        }

    }

    private function importProductAttributes(array $productsAttributesWithValues): void
    {
        $this->importHelper->outputAll('Importing attribute values: ' . implode(', ', array_keys($productsAttributesWithValues)));
        $progressBar = $this->processHelper->createProgressBar($this->getOptionAttributeValuesCount($productsAttributesWithValues));
        foreach ($productsAttributesWithValues as $attributeName => $attributeOptionValues) {
            foreach ($attributeOptionValues as $attributeOptionValue) {

                if (!$this->attributeManager->attributeOptionExists($attributeName, $attributeOptionValue)) {
                    $this->importSingleProductAttributes($attributeName, $attributeOptionValue);
                }
                unset($productsAttributesWithValues[$attributeName][$attributeOptionValue]);
                $progressBar?->advance();
            }
        }
        $this->logAboutFailedToCreatedAttributeValues($this->failedAttributes);
        $progressBar?->finish();
        $this->importHelper->outputAll('Finished importing attribute values');
    }

    private function importSingleProductAttributes($attributeCode, $attributeValue): void
    {
        try {
            if (!$this->attributeManager->importAttributeOption($attributeCode, $attributeValue)){
                $this->failedAttributes[$attributeCode][] = $attributeValue;
            }
        } catch (\Throwable $e) {
            $basicMessage = 'Error importing attribute option: [ ' . $attributeCode . ' => '. $attributeValue . ' ].';
            $this->importHelper->outputAll($basicMessage, 'error', $e->getMessage());
            $this->failedAttributes[$attributeCode][] = $attributeValue;
        }
    }


    private function logAboutFailedToCreatedAttributeValues(array $failedAttributes): void
    {
        if (empty($failedAttributes)) {
            return;
        }
        $message = '⚠️ ⚠️ ⚠️ Some attribute values could not be created due to Magento restrictions.' . PHP_EOL .
            'Products with these values will be skipped for now.' . PHP_EOL .
            'Please add the following values manually in the Admin Panel:' . PHP_EOL . PHP_EOL;

        foreach ($failedAttributes as $attributeCode => $values) {
            foreach ($values as $value) {
                $message .= " - {$attributeCode}:  {$value}" . PHP_EOL;
            }
        }

        $this->importHelper->outputAll($message);
    }

    public function getFailedAttributes(): array
    {
        return $this->failedAttributes;
    }

    private function getOptionAttributeValuesCount($productsAttributesWithValues): int
    {
        $optionsCount = 0;

        foreach ($productsAttributesWithValues as $subArray) {
            $optionsCount += count($subArray);
        }

        return $optionsCount;
    }

    public function resolveSupplierOptionId($value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return null;
            }
        }

        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return (int) $value;
        }

        $attribute = $this->eavConfig->getAttribute('catalog_product', 'supplier');
        if (!$attribute || !$attribute->getId()) {
            return null;
        }

        $optionId = (int) $attribute->getSource()->getOptionId((string) $value);

        return $optionId > 0 ? $optionId : null;
    }

}