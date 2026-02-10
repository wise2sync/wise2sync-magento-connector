<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Symfony\Component\Console\Output\OutputInterface;

interface ImportManagerInterface
{
    /**
     * @param TaskInterface $task
     * @return void
     * @throws FileSystemException
     * @throws LocalizedException
     * @throws NoSuchEntityException
     * @author CreationLabs
     */
    public function run(TaskInterface $task): void;

    /**
     * @param OutputInterface|null $output
     * @return ImportManagerInterface
     * @author CreationLabs
     */
    public function setOutput(?OutputInterface $output): ImportManagerInterface;
}
