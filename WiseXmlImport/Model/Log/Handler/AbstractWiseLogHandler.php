<?php

namespace CreationLabs\WiseXmlImport\Model\Log\Handler;

use DateTimeImmutable;
use Magento\Framework\App\State;
use Magento\Framework\Filesystem\DriverInterface;
use Magento\Framework\Logger\Handler\Base;

abstract class AbstractWiseLogHandler extends Base
{
    private const DEV_TIME_OFFSET = '+3 hours';

    protected State $appState;
    public function __construct(
        DriverInterface $filesystem,
        State $appState,
        ?string $filePath = null
    ) {
        $this->appState = $appState;
        $fileName = $this->buildFilename();
        parent::__construct($filesystem, $filePath, $fileName);
    }

    abstract protected function logPathPattern(): string;

    private function buildFilename(): string
    {
        $date = new DateTimeImmutable();
        $isDev = $this->appState->getMode() === State::MODE_DEVELOPER;

        $date   = $isDev ? $date->modify(self::DEV_TIME_OFFSET) : $date;
        $format = $isDev ? 'Y-m-d H' : 'Y-m-d';

        return sprintf($this->logPathPattern(), $date->format($format));
    }
}