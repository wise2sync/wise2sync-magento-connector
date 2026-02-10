<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

use Magento\Framework\Exception\LocalizedException;

interface AttributeManagerInterface
{
    /**
     * @param string $attributeCode
     * @param string $attributeValue
     *
     * @return bool
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function importAttributeOption(string $attributeCode, string $attributeValue): bool;

    /**
     * @param $attributeCode
     *
     * @return bool
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function isOptionAttribute($attributeCode): bool;
}
