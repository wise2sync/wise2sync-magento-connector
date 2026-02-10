<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Console\Task;

use CreationLabs\WiseXmlImport\Api\TaskManagerInterface;
use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ScheduleAll extends Command
{
    private TaskManagerInterface $taskManager;

    private ConfigInterface $config;

    public function __construct(
        TaskManagerInterface $taskManager,
        ConfigInterface $config,
    ) {
        $this->taskManager = $taskManager;
        $this->config = $config;

        parent::__construct();
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     * @author CreationLabs
     */
    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        if ($this->config->isEnabled()) {
            try {
                $this->taskManager->scheduleTasks();
                $output->writeln('<info>Done.</info>');
            } catch (Exception $e) {
                $output->writeln('<error>An error encountered.</error>');
                $output->writeln('<error>' . $e->getMessage() . '</error>');
            }
        } else {
            $output->writeln('<comment>Module is disabled.</comment>');
        }

        return 0;
    }

    /**
     * @return void
     * @author CreationLabs
     */
    protected function configure(): void
    {
        $this->setName('wise:import:schedule');
        $this->setAliases(['w:i:s']);
        $this->setDescription('Schedule all import tasks');

        parent::configure();
    }
}
