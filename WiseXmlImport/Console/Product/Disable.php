<?php
namespace CreationLabs\WiseXmlImport\Console\Product;

use CreationLabs\WiseXmlImport\Model\Config;
use CreationLabs\WiseXmlImport\Api\ProductDisableInterface;
use Exception;
use Magento\Framework\Exception\LocalizedException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class Disable extends Command
{
    private ProductDisableInterface $productDisable;

    private Config $config;

    public function __construct(
        ProductDisableInterface $productDisable,
        Config $config
    ) {
        $this->productDisable = $productDisable;
        $this->config = $config;

        parent::__construct();
    }

    /**
     * @author CreationLabs
     */
    protected function configure(): void
    {
        parent::configure();

        $this->setName('wise:product:disable');
        $this->setDescription('Disable old Wise2Sync products');
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     *
     * @return int
     * @throws LocalizedException|Exception
     * @author CreationLabs
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->config->isEnabled()) {
            $output->writeln(
                sprintf(
                    '<info>Disabling Wise2Sync products that were not updated for the last %s %s</info>',
                    $this->config->getProductDisableTimeValue(),
                    $this->config->getProductDisableTimeScale()
                )
            );

            if (!$this->config->isDisableOldProducts()) {
                $output->writeln(
                    '<comment>Note: old product disabling is not enabled in the Wise2Sync Import Configuration</comment>'
                );
            }

            $this->productDisable->setOutput($output)->run();

            $output->writeln('<info>Done.</info>');
        } else {
            $output->writeln('<comment>Module is disabled.</comment>');
        }

        return 0;
    }
}
