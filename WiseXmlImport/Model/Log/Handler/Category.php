<?php

namespace CreationLabs\WiseXmlImport\Model\Log\Handler;

class Category extends AbstractWiseLogHandler
{
    private const LOG_FILE_PATH_PATTERN = '/var/log/WiseXml/Import/Categories/%s.log';

    protected function logPathPattern(): string
    {
        return self::LOG_FILE_PATH_PATTERN;
    }
}