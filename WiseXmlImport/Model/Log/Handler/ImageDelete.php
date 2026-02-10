<?php

namespace CreationLabs\WiseXmlImport\Model\Log\Handler;

class ImageDelete extends AbstractWiseLogHandler
{
    private const LOG_FILE_PATH_PATTERN = '/var/log/WiseXml/Import/Images/ImageDelete/%s.log';

    protected function logPathPattern(): string
    {
        return self::LOG_FILE_PATH_PATTERN;
    }
}