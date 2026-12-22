<?php

declare(strict_types = 1);

namespace CreationLabs\WiseXmlImport\Plugin\Magento\ImportExport\Model\Import\ErrorProcessing;

use CreationLabs\WiseXmlImport\Model\Import\SkipErrorsMode;
use Magento\ImportExport\Model\Import\ErrorProcessing\ProcessingErrorAggregatorInterface;

/**
 * During the module's own product import, a row error must not stop the import of the other rows.
 * Outside of it (admin import, other modules) Magento's behaviour is unchanged.
 */
class ProcessingErrorAggregatorPlugin
{
    private SkipErrorsMode $skipErrorsMode;

    public function __construct(SkipErrorsMode $skipErrorsMode)
    {
        $this->skipErrorsMode = $skipErrorsMode;
    }

    /**
     * @param ProcessingErrorAggregatorInterface $subject
     * @param bool $result
     * @return bool
     */
    public function afterHasToBeTerminated(ProcessingErrorAggregatorInterface $subject, $result): bool
    {
        if ($this->skipErrorsMode->isEnabled()) {
            return false;
        }

        return (bool) $result;
    }
}
