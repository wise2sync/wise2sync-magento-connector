<?php
namespace CreationLabs\WiseXMLExport\Console;

use CreationLabs\WiseXMLExport\Api\ExportInterface;
use CreationLabs\WiseXMLExport\Model\Config;
use Magento\Framework\Exception\FileSystemException;
use Magento\Setup\Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class Export
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Console
 */
class Export extends Command
{
    /**
     * @var ExportInterface
     */
    private $export;

    /**
     * @var Config
     */
    private $config;

    /**
     * @param ExportInterface $export
     * @param Config $config
     *
     * @author CreationLabs
     */
    public function __construct(
        ExportInterface $export,
        Config $config
    ) {
        parent::__construct();

        $this->export = $export;
        $this->config = $config;
    }

    /**
     * @author CreationLabs
     */
    protected function configure(): void
    {
        parent::configure();

        $this->setName('wise:export:run');
        $this->setDescription('Run WiseXML export');
    }

    /**
     * Executes the current command.
     * This method is not abstract because you can use this class
     * as a concrete class. In this case, instead of defining the
     * execute() method, you set the code to execute by passing
     * a Closure to the setCode() method.
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     *
     * @return void null or 0 if everything went fine, or an error code
     * @throws FileSystemException
     * @see setCode()
     * @author CreationLabs
     */
    protected function execute(InputInterface $input, OutputInterface $output): void
    {
        if ($this->config->isEnabled()) {
            try {
                // TODO: fix this
                $this->export->run();
            } catch (Exception $e) {
                $output->writeln('Error encountered:');
                $output->writeln($e->getMessage());
                $this->export->unflag();
            }
        } else {
            $output->writeln('Module is disabled');
        }
    }
}
