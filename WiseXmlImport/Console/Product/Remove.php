<?php
namespace CreationLabs\WiseXmlImport\Console\Product;

use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Model\Product\ProductDeleter;
use Magento\Framework\Exception\LocalizedException;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Component\Console\Question\Question;

class Remove extends Command
{
    private ProductDeleter $deleter;

    private ConfigInterface $config;

    public function __construct(
        ProductDeleter $deleter,
        ConfigInterface $config
    ) {
        $this->deleter = $deleter;
        $this->config = $config;

        parent::__construct();
    }

    /**
     * @author CreationLabs
     */
    protected function configure(): void
    {
        parent::configure();

        $this->setName('wise:product:remove');
        $this->setDescription('Remove Wise2Sync products');
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @return int
     * @throws LocalizedException
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->config->isEnabled()) {
            $output->writeln('<comment>Module is disabled.</comment>');
            return 0;
        }

        $helper = $this->getHelper('question');
        $confirmAllQ = new ConfirmationQuestion(
            '<question>Do you wish to delete ALL Wise2Sync products? (y/N)</question> ',
            false
        );

        if ($helper->ask($input, $output, $confirmAllQ)) {
            $output->writeln('<info>Removing all products imported via Wise2Sync…</info>');
            $this->deleter->setOutput($output);
            $this->deleter->deleteProducts($this->deleter::DELETE_ALL);
            $output->writeln('<info>Done.</info>');
            return 0;
        }

        $skuQ = new Question(
            "<question>Enter SKUs to delete (comma-separated, no spaces).</question>\n> "
        );
        $skuQ->setValidator(function (?string $answer) {
            if ($answer === null || trim($answer) === '') {
                throw new RuntimeException('You must provide at least one SKU or abort with Ctrl+C.');
            }
            return $answer;
        });
        $skuQ->setMaxAttempts(3);

        $skus = $this->extractSkusFromInput($helper->ask($input, $output, $skuQ));

        if (empty($skus)) {
            $output->writeln('<comment>No SKUs parsed. Aborted.</comment>');
            return 0;
        }

        $output->writeln('<info>SKUs to delete:</info>');
        $output->writeln(print_r($skus, true));

        $confirmDeleteQ = new ConfirmationQuestion(
            sprintf('<question>Are you sure you want to delete these %d SKU(s)? (y/N)</question> ', count($skus)),
            false
        );

        if ($helper->ask($input, $output, $confirmDeleteQ)) {
            $output->writeln("<info>Removing all products imported via Wise2Sync with selected SKU's</info>");
            $this->deleter->setOutput($output);
            $this->deleter->deleteProducts($this->deleter::DELETE_SELECTED, $skus);
        }

        $output->writeln('<info>Done.</info>');
        return 0;
    }

    private function extractSkusFromInput($rawSkus): array
    {
        $normalizedSkus = preg_replace('/\s+/', '', $rawSkus ?? '');
        return array_values(array_filter(array_unique(explode(',', $normalizedSkus)), 'strlen'));
    }
}
