<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Console\Task;

use CreationLabs\WiseXml\Api\FlagManagerInterface;
use CreationLabs\WiseXmlImport\Model\Config;
use CreationLabs\WiseXmlImport\Api\ImportInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class Unflag extends Command
{
    private Config $config;
    private FlagManagerInterface $flagManager;

    public function __construct(
        Config $config,
        FlagManagerInterface $flagManager
    ) {
        $this->config = $config;
        $this->flagManager = $flagManager;

        parent::__construct();
    }

    /**
     * @author CreationLabs
     */
    protected function configure(): void
    {
        parent::configure();

        $this->setName('wise:import:unflag');
        $this->setDescription('Remove Wise2Sync import flag');
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     *
     * @return int
     * @author CreationLabs
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->config->isEnabled()) {
            $this->flagManager->setFlagFileName(ImportInterface::FLAG_FILE)->removeFlag();

            $output->writeln('<info>Done.</info>');
        } else {
            $output->writeln('<comment>Module is disabled.</comment>');
        }

        return 0;
    }
}
