<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Console\Task;

use CreationLabs\WiseXmlImport\Api\TaskManagerInterface;
use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Model\TaskRepository;
use Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Input\InputOption;

class RunTask extends Command
{
    public const TASK_ID_ARGUMENT = 'task_id';

    public const FORCE_OPTION = 'force';

    private TaskManagerInterface $taskManager;

    private ConfigInterface $config;

    private TaskRepository $taskRepository;

    public function __construct(
        TaskManagerInterface $taskManager,
        ConfigInterface $config,
        TaskRepository $taskRepository
    ) {
        $this->taskManager = $taskManager;
        $this->config = $config;
        $this->taskRepository = $taskRepository;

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
            $taskId = $input->getArgument(self::TASK_ID_ARGUMENT);
            $isForce = $input->getOption(self::FORCE_OPTION);

            try {
                $task = $this->taskRepository->get((int) $taskId);
                $this->taskManager->runTask($task, $isForce);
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
        $this->setName('wise:import:run');
        $this->setAliases(['w:i:r']);
        $this->setDescription('Run scheduled import task by ID');
        $this->setDefinition([
            new InputArgument(self::TASK_ID_ARGUMENT, InputArgument::REQUIRED, 'task_id'),
            new InputOption(self::FORCE_OPTION, '--f', InputOption::VALUE_NONE, 'Force task run')
        ]);

        parent::configure();
    }
}
