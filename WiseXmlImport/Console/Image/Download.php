<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Console\Image;

use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Api\ImageDownloaderInterface;
use CreationLabs\WiseXmlImport\Api\ProfileRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class Download extends Command
{
    const PROFILE_IDS_ARGUMENT = 'profile_ids';

    private ConfigInterface $config;

    private ImageDownloaderInterface $imageDownloader;

    private ProfileRepositoryInterface $profileRepository;

    public function __construct(
        ImageDownloaderInterface $imageDownloader,
        ConfigInterface $config,
        ProfileRepositoryInterface $profileRepository
    ) {
        $this->imageDownloader = $imageDownloader;
        $this->config = $config;
        $this->profileRepository = $profileRepository;

        parent::__construct();
    }

    /**
     * @author CreationLabs
     */
    protected function configure(): void
    {
        $this->setName('wise:image:run');
        $this->setDescription('Run Wise2Sync image downloader for the given exporter IDs');

        $this->addArgument(
            'profile_ids',
            InputArgument::OPTIONAL,
            (string) __('Comma (\',\') separated list of Import Profile IDs'),
        );

        parent::configure();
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
            $argument = $input->getArgument(self::PROFILE_IDS_ARGUMENT);
            $profiles = [];

            if ($argument) {
                $profileIds = array_unique(explode(',', $argument));

                foreach ($profileIds as $profileId) {
                    try {
                        $profiles[] = $this->profileRepository->get($profileId);
                    } catch (NoSuchEntityException $e) {
                        $output->writeln(sprintf('No profile with id %s was found. Skipping.', $profileId));

                        continue;
                    }
                }
            } else {
                $profiles = $this->profileRepository->getEnabled()->getItems();
            }

            foreach ($profiles as $profile) {
                if ($exporterId = $profile->getExporterId()) {
                    $output->writeln(
                        sprintf(
                            '<info>Downloading images for profile "%s" (ID: %s)</info>',
                            $profile->getName(),
                            $profile->getProfileId()
                        )
                    );

                    $this->imageDownloader->setOutput($output);

                    $this->imageDownloader->run($exporterId);
                    $output->writeln('<info>Done.</info>');
                }
            }
        } else {
            $output->writeln('<comment>Module is disabled.</comment>');
        }

        return 0;
    }
}
