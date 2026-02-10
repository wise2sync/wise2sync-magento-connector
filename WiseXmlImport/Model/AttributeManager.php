<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\AttributeManagerInterface;
use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use Magento\Catalog\Model\Product;
use Magento\Eav\Api\AttributeOptionManagementInterface;
use Magento\Eav\Api\Data\AttributeOptionInterfaceFactory;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity as EntityModel;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\StateException;
use Psr\Log\LoggerInterface;

class AttributeManager extends DataObject implements AttributeManagerInterface
{
    private AttributeOptionInterfaceFactory $attributeOptionFactory;

    private AttributeOptionManagementInterface $optionManagement;

    private ?int $entityTypeId = null;

    private EntityModel $entity;

    private EavConfig $eavConfig;

    private LoggerInterface $logger;

    public function __construct(
        AttributeOptionInterfaceFactory $attributeOptionFactory,
        AttributeOptionManagementInterface $attributeOptionManagement,
        EntityModel $entity,
        EavConfig $eavConfig,
        LoggerInterface $logger,
        ConfigInterface $config
    ) {
        $this->attributeOptionFactory = $attributeOptionFactory;
        $this->optionManagement = $attributeOptionManagement;
        $this->entity = $entity;
        $this->eavConfig = $eavConfig;
        $this->logger = $logger;
        $this->config = $config;

        parent::__construct();
    }

    /**
     * @param string $attributeCode
     * @param string $attributeValue
     *
     * @return bool
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function importAttributeOption(string $attributeCode, string $attributeValue): bool
    {
        $attribute = $this->eavConfig->getAttribute('catalog_product', $attributeCode);
        $attributeType = $attribute->getFrontendInput();

        if ($attributeType == 'select' && ($attributeSource = $attribute->getSource())) {
            /**
             * Check if attribute option exists. If so, add to skip list
             */
            if ($this->labelExistsInOptions($attributeSource->getAllOptions(), $attributeValue)) {
                return false;
            }

            $option = $this->attributeOptionFactory->create();

            $option->setLabel($attributeValue);

            $entityTypeId = $this->getEntityTypeId(Product::ENTITY);

            try {
                $this->optionManagement->add($entityTypeId, $attributeCode, $option);

                $this->log(sprintf('Imported new attribute [ %s ] option [ %s ]', $attributeCode, $attributeValue));

                return true;
            } catch (InputException|StateException $e) {
                $errorMessage = sprintf('Failed to import attribute [ %s ] option [ %s ]', $attributeCode, $attributeValue);
                $this->log($errorMessage . ' ' . $e->getMessage(), 'error');
                return false;
            }
        }

        return false;
    }

    /**
     * @param $attributeCode
     *
     * @return bool
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function isOptionAttribute($attributeCode): bool
    {
        $attribute = $this->eavConfig->getAttribute('catalog_product', $attributeCode);
        $attributeType = $attribute->getFrontendInput();

        return match ($attributeType) {
            'select', 'multiselect' => true,
            default => false,
        };
    }

    /**
     * Check if a specific option value exists for a product attribute.
     *
     * Uses Magento's EAV config to load the attribute and its source model,
     * then compares the provided label (case-insensitive) with existing options.
     *
     * @param string $attributeCode The product attribute code (e.g., 'color', 'size').
     * @param string $valueToCheck  The label to check for existence (e.g., 'Red').
     *
     * @return bool True if the option exists, false otherwise.
     * @throws LocalizedException
     */
    public function attributeOptionExists(string $attributeCode, string $valueToCheck, int $storeId = 0): bool
    {
        $attribute = $this->eavConfig->getAttribute('catalog_product', $attributeCode);

        if (!$attribute || !$attribute->getId() || !$attribute->usesSource()) {
            return false; // not a select/multiselect or not found
        }

        $attribute->setStoreId($storeId);

        foreach ($attribute->getSource()->getAllOptions(false) as $option) {
            $label = (string)($option['label'] ?? '');
            if ($label !== '' && strcasecmp($label, $valueToCheck) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $entityTypeCode
     * @return int
     * @author CreationLabs
     */
    private function getEntityTypeId(string $entityTypeCode): int
    {
        if (!$this->entityTypeId) {
            $connection = $this->entity->getConnection();
            $select = $connection->select()
                ->from($connection->getTableName('eav_entity_type'), 'entity_type_id')
                ->where('entity_type_code' . ' =?', $entityTypeCode);

            $this->entityTypeId = (int) $connection->fetchOne($select);
        }

        return $this->entityTypeId;
    }

    /**
     * Check if a given label exists in a pre-fetched list of attribute options.
     *
     * Useful when you've already retrieved all options for an attribute
     * and want to avoid calling Magento's EAV config repeatedly.
     *
     * @param array $attributeOptions List of attribute options (from ->getAllOptions()).
     * @param string $attributeLabel The label to match against (strict comparison).
     * @return bool True if the label exists in the list, false otherwise.
     * @author CreationLabs
     */
    private function labelExistsInOptions($attributeOptions, $attributeLabel): bool
    {
        foreach ($attributeOptions as $option) {
            // Option value can be scalar or array, normalize it
            $label = is_array($option['label']) ? $option['label']['0'] ?? '' : $option['label'];

            if ((string)$label === (string)$attributeLabel) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $message
     * @param string $type
     * @return void
     * @author CreationLabs
     */
    private function log(string $message, string $type = 'debug'): void
    {
        if ($this->config->isLogAttributes()) {
            $this->logger->{$type}($message);
        }
    }
}
