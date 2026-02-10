<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Log\Handler;

class ImageDownloadConsumer extends AbstractWiseLogHandler
{
    private const LOG_FILE_PATH_PATTERN = '/var/log/WiseXml/Import/Images/ImageDownloadConsumer/%s.log';

    protected function logPathPattern(): string
    {
        return self::LOG_FILE_PATH_PATTERN;
    }
}
