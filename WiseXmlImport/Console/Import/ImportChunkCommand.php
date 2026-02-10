<?php

namespace CreationLabs\WiseXmlImport\Console\Import;

use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use CreationLabs\WiseXmlImport\Model\ImportRunner;

class ImportChunkCommand extends Command
{
    public function __construct(
        private readonly State $appState,
        private readonly ImportRunner $importRunner
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName('wise:import:chunk')
            ->setDescription('Run product import for a single file chunk')
            ->addOption('profileId', null, InputOption::VALUE_REQUIRED, 'Import profile ID')
            ->addOption('taskId', null, InputOption::VALUE_REQUIRED, 'Import task ID')
            ->addOption('file', null, InputOption::VALUE_REQUIRED, 'Path to CSV chunk file')
            ->addOption('iterationNo', null, InputOption::VALUE_REQUIRED, 'Iteration number')
            ->addOption('totalIterationsCount', null, InputOption::VALUE_REQUIRED, 'Total number of iterations');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->appState->setAreaCode('adminhtml');

        $file = $input->getOption('file');
        $iterationNo = $input->getOption('iterationNo');
        $totalIterationsCount = (int)$input->getOption('totalIterationsCount');
        $profileId = (int)$input->getOption('profileId');
        $taskId = (int)$input->getOption('taskId');

        if($this->validateInput($output, $file, $iterationNo, $totalIterationsCount, $profileId, $taskId) === false){
            return Cli::RETURN_FAILURE;
        }

        try {
            $this->importRunner->loadProfileById($profileId);
            $this->importRunner->loadTaskById($taskId);
            $this->importRunner->runSingleFile($file, $iterationNo, $totalIterationsCount, $output);
            $output->writeln('<success>Import finished</success>');
            return Cli::RETURN_SUCCESS;
        } catch (\Throwable $e) {
            $output->writeln('<error>Import failed: ' . $e->getMessage() . '</error>');
            return Cli::RETURN_FAILURE;
        }
    }

    private function validateInput(OutputInterface $output, $file, $iterationNo, $totalIterationsCount, $profileId, $taskId): bool
    {
        if (!$file || !file_exists($file)) {
            $output->writeln('<error>Missing or invalid --file path</error>');
            return false;
        }
        if ($iterationNo === null || $iterationNo === '') {
            $output->writeln('<error>Missing or invalid --iterationNo</error>');
            return false;
        }
        if (!$totalIterationsCount){
            $output->writeln('<error>Missing or invalid --totalIterationsCount</error>');
            return false;
        }
        if (!$profileId){
            $output->writeln('<error>Missing or invalid --profileId</error>');
            return false;
        }
        if (!$taskId){
            $output->writeln('<error>Missing or invalid --taskId</error>');
            return false;
        }
        return true;
    }
}