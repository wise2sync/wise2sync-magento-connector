<?php

declare(strict_types = 1);

namespace CreationLabs\WiseXmlImport\Model\Import;

/**
 * Process-wide switch: while enabled, Magento's import does not stop at the first row with an error.
 *
 * The module saves raw rows into importexport_importdata and runs the product import directly, without
 * Magento's validation step (which in the admin import keeps only valid rows). With Magento's default
 * error aggregator ("stop on error", 0 allowed errors; any error on a new SKU is critical) the first
 * faulty row would make Magento skip every following row. While this mode is on, faulty rows are
 * skipped one by one (Magento's validateRow() still rejects them) and the other rows are imported.
 *
 * Enabled only around the module's own product import (see ImportRunner::doActualImport()).
 */
class SkipErrorsMode
{
    private bool $enabled = false;

    public function enable(): void
    {
        $this->enabled = true;
    }

    public function disable(): void
    {
        $this->enabled = false;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}
