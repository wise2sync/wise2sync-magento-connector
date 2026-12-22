<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Api\ApiInterface;
use Generator;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem\DirectoryList;
use Magento\Framework\HTTP\ClientInterface as CurlInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

class Api extends DataObject implements ApiInterface
{
    private string $sourceFile = '';

    private DirectoryList $directoryList;

    private ConfigInterface $config;

    private LoggerInterface $logger;

    private CurlInterface $curl;

    public function __construct(
        Config $config,
        DirectoryList $directoryList,
        LoggerInterface $logger,
        CurlInterface $curl
    ) {
        $this->config = $config;
        $this->directoryList = $directoryList;
        $this->logger = $logger;
        $this->curl = $curl;

        parent::__construct();
    }

    /**
     * @param $sourceFile
     *
     * @return ApiInterface
     * @author CreationLabs
     */
    public function setSourceFile($sourceFile): ApiInterface
    {
        $this->sourceFile = $sourceFile;

        return $this;
    }

    /**
     * Download source file from given URL
     *
     * @param $url
     *
     * @return ApiInterface
     * @throws FileSystemException
     * @author CreationLabs
     */
    public function downloadImageFromApi($url): ApiInterface
    {
        if (!$url) {
            $this->logger->warning('No call URL was given.');
            throw new RuntimeException('No call URL was given.', 1);
        }

        $this->logger->info(sprintf('Downloading image file form %s', $url));

        $this->curl->setOption(CURLOPT_FOLLOWLOCATION, true);
        $this->curl->setTimeout(300);
        $this->curl->get($url);

        $curlData = $this->curl->getBody();
        $curlStatus = $this->curl->getStatus();

        if (!$curlStatus) {
            $this->logger->error('No response from API.');
            throw new RuntimeException('No response from API', 1);
        }

        if ($curlStatus >= 200 && $curlStatus <= 302) {
            if ($this->isJson($curlData)) {
                $json = json_decode($curlData, true);

                if (array_key_exists('error', $json)) {
                    $this->logger->error(sprintf('Error from API: %s', $json['error_description']));
                    throw new RuntimeException(sprintf('Error from API: %s', $json['error_description']), 1);
                }

                if (array_key_exists('code', $json) && $json['code'] == 400) {
                    $this->logger->error(sprintf('Error from API: %s', $json['message']));
                    throw new RuntimeException(sprintf('Error from API: %s', $json['message']), 1);
                }

                $summary = mb_substr($curlData, 0, 200);

                $this->logger->error('Unknown error from API', ['summary' => $summary]);
                throw new \RuntimeException('Unknown error from API. See logs for details.', 1);
            }

        } else {
            $this->logger->error(sprintf('Error connecting to API. Code: %s', $curlStatus));
            throw new RuntimeException(sprintf('Error connecting to API. Code: %s', $curlStatus), 1);
        }

        return $this;
    }

    public function downloadImportFileFromApi($url): ApiInterface
    {
        if (!$url) {
            $this->logger->warning('No call URL was given.');
            throw new \RuntimeException('No call URL was given.', 1);
        }

        $this->logger->info(sprintf('Downloading source file from %s', $url));

        $this->_createFolders();

        if (file_exists($this->sourceFile)) {
            if ($this->config->isKeepCSV()) {
                $this->logger->info('Keeping current CSV file');
                return $this;
            }

            unlink($this->sourceFile);
        }

        // Stream response directly to file
        $fileHandle = fopen($this->sourceFile, 'w+');
        if (!$fileHandle) {
            throw new \RuntimeException('Could not open file for writing: ' . $this->sourceFile);
        }

        $this->curl->setOption(CURLOPT_FILE, $fileHandle);
        $this->curl->setOption(CURLOPT_FOLLOWLOCATION, true);
        $this->curl->setTimeout(0);
        $this->curl->setOption(CURLOPT_CONNECTTIMEOUT, 60);
        $this->curl->get($url);
        fclose($fileHandle);

        //reset curl options to default
        $this->curl->setOption(CURLOPT_FILE, null); // Reset to default (memory)
        $this->curl->setOptions([]);
        $this->curl->removeCookies();
        $this->curl->setOption(CURLOPT_FILE, null);
        $this->curl->setOption(CURLOPT_RETURNTRANSFER, true);

        $curlStatus = $this->curl->getStatus();

        if (!$curlStatus) {
            $this->logger->error('No response from API.');
            throw new \RuntimeException('No response from API', 1);
        }

        if ($curlStatus >= 400) {
            $this->logger->error(sprintf('Error connecting to API. Code: %s', $curlStatus));
            throw new \RuntimeException(sprintf('Error connecting to API. Code: %s', $curlStatus), 1);
        }

        $this->logger->info('Source file download finished');

        return $this;
    }

    /**
     * Check if a given string is formatted in JSON
     *
     * TODO: should be in a utility class
     *
     * @param $string
     *
     * @return bool
     * @author CreationLabs
     */
    public function isJson($string): bool
    {
        json_decode($string);
        return (json_last_error() == JSON_ERROR_NONE);
    }

    /**
     * Get next row from given CSV
     *
     * TODO: should not be here
     *
     * @param $dataSource
     *
     * @return Generator
     * @author CreationLabs
     */
    public function getRow($dataSource): Generator
    {
        $file = fopen($dataSource, 'r');
        $headers = array_map(
            static function ($string) {
                return trim((string) $string);
            },
            (array)fgetcsv($file, null, ',', '"', '\\')
        );

        while (!feof($file)) {
            $row = fgetcsv($file, null, ',', '"', '\\');

            // End of file or a blank line ([null]): nothing to import
            if ($row === false || $row === [null]) {
                continue;
            }

            $row = array_map(static fn($value) => trim((string) $value), $row);

            if (count($headers) !== count($row)) {
                continue;
            }

            yield array_combine($headers, $row);
        }

        fclose($file);
    }

    /**
     * @param $dataSource
     *
     * @return string[]
     * @author CreationLabs
     */
    public function getHeaders($dataSource): array
    {
        $file = fopen($dataSource, 'r');
        $headers = (array)fgetcsv($file, null, ',', '"', '\\');
        fclose($file);

        return array_map(
            static function ($string) {
                return trim((string) $string);
            },
            $headers
        );
    }

    /**
     * Create var/import/images and var/import folders
     *
     * @throws FileSystemException
     * @author CreationLabs
     */
    private function _createFolders(): void
    {
        if (
            !file_exists($this->directoryList->getPath('var') . DIRECTORY_SEPARATOR . 'wisexml')
            && !mkdir(
                $concurrentDirectory = $this->directoryList->getPath('var') . DIRECTORY_SEPARATOR . 'wisexml',
                0777,
                true
            )
            && !is_dir($concurrentDirectory)
        ) {
            throw new RuntimeException(sprintf('Directory "%s" was not created', $concurrentDirectory));
        }

        if (
            !file_exists(
                $this->directoryList->getPath('var') . DIRECTORY_SEPARATOR . 'import' .
                DIRECTORY_SEPARATOR . 'images'
            )
            && !mkdir(
                $concurrentDirectory = $this->directoryList->getPath('var') . DIRECTORY_SEPARATOR . 'import' .
                    DIRECTORY_SEPARATOR . 'images',
                0777,
                true
            )
            && !is_dir($concurrentDirectory)
        ) {
            throw new RuntimeException(sprintf('Directory "%s" was not created', $concurrentDirectory));
        }
    }
}
