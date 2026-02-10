<?php

namespace CreationLabs\WiseXmlImport\Model\Import;

use CreationLabs\WiseXmlImport\Api\ImportInterface;
use CreationLabs\WiseXmlImport\Model\Config;
use Magento\Store\Model\ResourceModel\Website\CollectionFactory as WebsiteCollectionFactory;
use Symfony\Component\Console\Output\OutputInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

class ImportHelper {
    private ?OutputInterface $output = null;

    public function __construct(
        private readonly Config $config,
        private readonly WebsiteCollectionFactory $websiteCollectionFactory,
        private readonly LoggerInterface $importLogger
    ){}

    public function setOutput(?OutputInterface $output): void
    {
        $this->output = $output;
    }

    public function getOutput(): ?OutputInterface
    {
        return $this->output;
    }

    /**
     * @param string $message
     * @param string $outputTag
     * @return void
     * @author CreationLabs
     */
    public function outputAll(string $basicMessage, string $outputTag = 'info', string $errorMessage = ''): void
    {
        switch ($outputTag) {
            case 'error':
                $this->importLogger->error($basicMessage);
                if ($errorMessage !== '') {
                    $basicMessage .= ' Please check logs.';
                    $this->importLogger->error($errorMessage);
                }
                break;

            case 'warning':
                $this->importLogger->warning($basicMessage);
                break;

            default:
                $this->importLogger->info($basicMessage);
        }

        $this->output?->writeln("<$outputTag>$basicMessage</$outputTag>");
    }

    /**
     * @param $string
     * @param array $replace
     * @param string $delimiter
     * @return string
     * @throws RuntimeException
     * @author CreationLabs
     */
    public function slugify($string, array $replace = [], string $delimiter = '-'): string
    {
        if (!extension_loaded('iconv')) {
            throw new RuntimeException('iconv module not loaded');
        }

        // Save the old locale and set the new locale to UTF-8
        $oldLocale = setlocale(LC_ALL, '0');
        setlocale(LC_ALL, 'en_US.UTF-8');
        $clean = iconv('UTF-8', 'ASCII//TRANSLIT', $string);

        if (!empty($replace)) {
            $clean = str_replace((array) $replace, ' ', $clean);
        }

        $clean = preg_replace("/[^a-zA-Z0-9\/_|+ -]/", '', $clean);
        $clean = strtolower($clean);
        $clean = preg_replace("/[\/_|+ -]+/", $delimiter, $clean);
        $clean = trim($clean, $delimiter);
        // Revert back to the old locale
        setlocale(LC_ALL, $oldLocale);

        return $clean;
    }

    /**
     * Get website codes by their IDs.
     * Website codes (e.g. "base", "fr", "b2b") are unique string identifiers
     * used in Magento for configuration, integrations, and multi-store logic.
     */
    public function getWebsiteCodesByIds(array $websiteIds): string
    {
        $collection = $this->websiteCollectionFactory->create()
            ->addFieldToFilter('website_id', ['in' => $websiteIds]);

        if (count($collection) === 1) {
            return $collection->getFirstItem()->getCode();
        }

        if (count($collection) > 1) {
            $websiteCodes = [];

            foreach ($collection as $website) {
                $websiteCodes[] = $website->getCode();
            }

            return implode(',', $websiteCodes);
        }

        return 'base';
    }

    public function getCurrentImportGroup(string $sourceFile):string
    {
        if (str_contains($sourceFile, '/create/')) {
            return ImportInterface::IMPORT_GROUP_CREATE;
        }
        return ImportInterface::IMPORT_GROUP_UPDATE;
    }

    public function prepareSinglePrice(string $value): string
    {
        $prices = explode(';', $value);
        sort($prices, SORT_NUMERIC);
        return $prices[0];
    }

    public function getFileLineCount(array $selectedAttributesToUpdate): int
    {
        return in_array('media_gallery', $selectedAttributesToUpdate, true) ?
            (int)$this->config->getMinFileLineCount() : (int)$this->config->getMaxFileLineCount();
    }
}