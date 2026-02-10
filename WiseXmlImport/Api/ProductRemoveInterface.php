<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

use Magento\Framework\Exception\LocalizedException;

interface ProductRemoveInterface
{
    /**
     * Removes products that were imported via Wise2Sync
     *
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function run(): void;
}
