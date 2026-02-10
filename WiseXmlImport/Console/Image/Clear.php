<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Console\Image;

use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Api\ImageDownloaderInterface as Downloader;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class Clear extends Command
{
    private Downloader $downloader;

    private ConfigInterface $config;

    public function __construct(
        Downloader $downloader,
        ConfigInterface $config
    ) {
        $this->downloader = $downloader;
        $this->config = $config;

        parent::__construct();
    }

    /**
     * @author CreationLabs
     */
    protected function configure(): void
    {
        parent::configure();

        $this->setName('wise:image:clear');
        $this->setDescription(
            'Remove Wise2Sync images for import from "creationlabs_wisexml_images" table and media/import'
        );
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
            $this->downloader->clearImageStorage();
            $output->writeln('<info>Done.</info>');
        } else {
            $output->writeln('<comment>Module is disabled.</comment>');
        }

        return 0;
    }
}
