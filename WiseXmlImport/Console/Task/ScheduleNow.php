<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Console\Task;

use CreationLabs\WiseXml\Api\FlagManagerInterface;
use CreationLabs\WiseXmlImport\Api\ImportInterface;
use CreationLabs\WiseXmlImport\Api\TaskManagerInterface;
use CreationLabs\WiseXmlImport\Model\Config;
use Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ScheduleNow extends Command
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
            $profileId = $input->getArgument(self::PROFILE_ID_ARGUMENT);

            try {
                $this->taskManager->scheduleNow((int) $profileId);
                $output->writeln('<info>Done.</info>');
            } catch (Exception $e) {
                $output->writeln('<error>An error encountered.</error>');
                $output->writeln('<error>' . $e->getMessage() . '</error>');
                $this->flagManager->setFlagFileName(ImportInterface::FLAG_FILE)->removeFlag();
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
        $this->setName('wise:import:schedule-now');
        $this->setAliases(['w:i:sn']);
        $this->setDescription('Schedule given import profile');
        $this->setDefinition([
            new InputArgument(self::PROFILE_ID_ARGUMENT, InputArgument::REQUIRED, 'profile_id')
        ]);

        parent::configure();
    }
}
