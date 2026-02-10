<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Console\Profile;

use CreationLabs\WiseXml\Api\FlagManagerInterface;
use CreationLabs\WiseXmlImport\Api\ImportInterface;
use CreationLabs\WiseXmlImport\Api\TaskManagerInterface;
use CreationLabs\WiseXmlImport\Model\Config;
use Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class RunNow extends Command
{
    public const PROFILE_ID_ARGUMENT = 'profile_id';

    private TaskManagerInterface $taskManager;

    private Config $config;

    private FlagManagerInterface $flagManager;

    public function __construct(
        TaskManagerInterface $taskManager,
        Config $config,
        FlagManagerInterface $flagManager
    ) {
        $this->taskManager = $taskManager;
        $this->config = $config;
        $this->flagManager = $flagManager;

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
            $executionTimeStart = microtime(true);
            $profileId = $input->getArgument(self::PROFILE_ID_ARGUMENT);

            try {
                $this->taskManager->setOutput($output)
                    ->runProfileById((int) $profileId);
            } catch (Exception $e) {
                $output->writeln('<error>An error encountered.</error>');
                $output->writeln('<error>' . $e->getMessage() . '</error>');
                $this->flagManager->setFlagFileName(ImportInterface::FLAG_FILE)->removeFlag();
            }

            $executionTimeEnd = microtime(true);
            $totalExecutionTime = number_format(abs($executionTimeStart - $executionTimeEnd), 3);

            $output->writeln(
                sprintf('<info>Done.</info> <comment>Execution time: %ss</comment>', $totalExecutionTime)
            );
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
        $this->setName('wise:import:profile:run');
        $this->setAliases(['w:i:pr']);
        $this->setDescription('Kill currently running tasks and run given profile');
        $this->setDefinition([
            new InputArgument(self::PROFILE_ID_ARGUMENT, InputArgument::REQUIRED, 'profile_id')
        ]);

        parent::configure();
    }
}
