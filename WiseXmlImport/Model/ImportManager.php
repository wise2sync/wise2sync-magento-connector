<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use CreationLabs\WiseXmlImport\Api\ImportInterfaceFactory;
use CreationLabs\WiseXmlImport\Api\ImportManagerInterface;
use CreationLabs\WiseXmlImport\Api\ProfileRepositoryInterface;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Symfony\Component\Console\Output\OutputInterface;

class ImportManager implements ImportManagerInterface
{
    private ImportInterfaceFactory $importInterfaceFactory;

    private ProfileRepositoryInterface $profileRepository;

    private ?OutputInterface $output = null;

    public function __construct(
        ImportInterfaceFactory $importInterfaceFactory,
        ProfileRepositoryInterface $profileRepository
    ) {
        $this->importInterfaceFactory = $importInterfaceFactory;
        $this->profileRepository = $profileRepository;
    }


    /**
     * @param TaskInterface $task
     * @return void
     * @throws FileSystemException
     * @throws LocalizedException
     * @throws NoSuchEntityException
     * @author CreationLabs
     */
    public function run(TaskInterface $task): void
    {
        $profile = $this->profileRepository->get($task->getProfileId());

        $import = $this->importInterfaceFactory->create(
            [
                'task' => $task,
                'profile' => $profile
            ]
        );

        $import->setOutput($this->output)->run();
    }

    /**
     * @param OutputInterface|null $output
     * @return ImportManagerInterface
     * @author CreationLabs
     */
    public function setOutput(?OutputInterface $output): ImportManagerInterface
    {
        $this->output = $output;

        return $this;
    }
}
