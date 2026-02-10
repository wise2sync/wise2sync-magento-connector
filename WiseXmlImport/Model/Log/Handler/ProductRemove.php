<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Log\Handler;

class ProductRemove extends AbstractWiseLogHandler
{
    private const LOG_FILE_PATH_PATTERN = '/var/log/WiseXml/Import/Product/ProductRemove/%s.log';

    protected function logPathPattern(): string
    {
        return self::LOG_FILE_PATH_PATTERN;
    }
}
