<?php
namespace CreationLabs\WiseXMLExport\Console;

use CreationLabs\WiseXMLExport\Api\ExportInterface;
use CreationLabs\WiseXMLExport\Model\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class Unflag
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Console
 */
class Unflag extends Command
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

        $this->setName('wise:export:unflag');
        $this->setDescription('Remove WiseXML export flag');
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
     * @author CreationLabs
     * @see setCode()
     */
    protected function execute(InputInterface $input, OutputInterface $output): void
    {
        if ($this->config->isEnabled()) {
            $this->export->unflag();
        } else {
            $output->writeln('Module is disabled');
        }
    }
}
