<?php

namespace CreationLabs\WiseXmlImport\Model\Log\Handler;

use Magento\Framework\App\State;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Logger;

class ThrowOnError extends AbstractProcessingHandler
{
    public function __construct(private readonly State $appState)
    {
        parent::__construct(Logger::ERROR, true);
    }

    protected function write(array $record): void
    {
        if ($this->appState->getMode() === State::MODE_DEVELOPER) {
            $msg = (string)($record['formatted'] ?? $record['message']);

            echo "\033[30;43m$msg\033[0m\033[0K\n";

//            die(1); // for testing purposes
        }
    }
}