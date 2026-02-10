<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

use Exception;
use Symfony\Component\Console\Output\OutputInterface;

interface ProductDisableInterface
{
    /**
     * Disable old products that were not updated recently
     *
     * @return int
     * @throws Exception
     * @author CreationLabs
     */
    public function run(): int;

    /**
     * @param OutputInterface|null $output
     * @return ProductDisableInterface
     * @author CreationLabs
     */
    public function setOutput(?OutputInterface $output): ProductDisableInterface;

    public function setSkusForDisabling(array $skus);
}
