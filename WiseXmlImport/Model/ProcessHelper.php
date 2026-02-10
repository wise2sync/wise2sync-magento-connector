<?php

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\ImportInterface;
use CreationLabs\WiseXmlImport\Model\Import\ImportHelper;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Helper\ProgressBarFactory;
use Symfony\Component\Console\Output\OutputInterface;

class ProcessHelper {

    public function __construct(
        private readonly ProgressBarFactory $progressBarFactory,
        private readonly ImportHelper $importHelper,
    ){}

    /**
     * @param int $max
     * @return ProgressBar|null
     * @author CreationLabs
     */
    public function createProgressBar(int $max): ?ProgressBar
    {
        if (!$this->importHelper->getOutput()) {
            return null;
        }

        $progressBar = $this->progressBarFactory->create([
            'output' => $this->importHelper->getOutput(),
            'max' => $max
        ]);

        $progressBar->setFormat('%current%/%max% [%bar%] %percent:3s%% %elapsed% %memory:6s%' . PHP_EOL);
        $progressBar->start();

        return $progressBar;
    }
}