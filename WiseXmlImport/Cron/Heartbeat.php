<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Cron;

use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Api\TaskManagerInterface;
use Exception;
use Magento\Framework\Exception\LocalizedException;

class Heartbeat
{
    private ConfigInterface $config;

    private TaskManagerInterface $taskManager;

    public function __construct(
        ConfigInterface $config,
        TaskManagerInterface $taskManager
    ) {
        $this->config = $config;
        $this->taskManager = $taskManager;
    }

    public function execute(): void
    {
        if ($this->config->isEnabled()) {
            try {
                $this->taskManager->cleanOldTasks();
                $this->taskManager->killDeadTasks();
                $this->taskManager->scheduleTasks();
                $this->taskManager->runTasks();
            } catch (LocalizedException|Exception $e) {

            }
        }
    }
}
