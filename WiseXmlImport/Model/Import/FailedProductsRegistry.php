<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Import;

use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem\DirectoryList;

/**
 * Products that were not imported during one import task, with the reason.
 *
 * Every file chunk is imported in its own process (wise:import:chunk), so the list is kept in a JSON file per task:
 * var/log/WiseXml/Import/FailedProducts/failed_products_task_<taskId>.json. The main import process reads it at the
 * end to list the skipped products in the task message.
 */
class FailedProductsRegistry
{
    private const DIRECTORY = '/log/WiseXml/Import/FailedProducts';
    private const PRODUCTS_IN_SUMMARY = 20;

    public function __construct(
        private readonly DirectoryList $directoryList,
    ) {
    }

    /**
     * Adds products to the task's list. The first reason given for a SKU is kept.
     *
     * @param array<string, string> $failedProducts SKU => reason
     * @throws FileSystemException
     */
    public function add(int $taskId, array $failedProducts): void
    {
        if (empty($failedProducts)) {
            return;
        }

        $filePath = $this->getFilePath($taskId);
        $dirPath = dirname($filePath);

        if (!is_dir($dirPath) && !mkdir($dirPath, 0775, true) && !is_dir($dirPath)) {
            throw new \RuntimeException(sprintf('Cannot create directory: %s', $dirPath));
        }

        $handle = fopen($filePath, 'c+');
        if ($handle === false) {
            throw new \RuntimeException(sprintf('Cannot open file: %s', $filePath));
        }

        try {
            flock($handle, LOCK_EX);
            $content = stream_get_contents($handle);
            $existing = $content ? (json_decode($content, true) ?: []) : [];

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($existing + $failedProducts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            fflush($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @return array<string, string> SKU => reason
     * @throws FileSystemException
     */
    public function get(int $taskId): array
    {
        $filePath = $this->getFilePath($taskId);

        if (!is_file($filePath)) {
            return [];
        }

        $content = file_get_contents($filePath);

        return $content ? (json_decode($content, true) ?: []) : [];
    }

    /**
     * Short list for the import task message, empty when nothing failed.
     *
     * @throws FileSystemException
     */
    public function getSummary(int $taskId): string
    {
        $failedProducts = $this->get($taskId);

        if (empty($failedProducts)) {
            return '';
        }

        $lines = [];
        foreach (array_slice($failedProducts, 0, self::PRODUCTS_IN_SUMMARY, true) as $sku => $reason) {
            $lines[] = $sku . ': ' . $reason;
        }

        $more = count($failedProducts) - count($lines);

        return sprintf(
            "\nSkipped %d product(s):\n%s%s\nFull list: var%s/%s",
            count($failedProducts),
            implode("\n", $lines),
            $more > 0 ? "\n... and " . $more . ' more' : '',
            self::DIRECTORY,
            basename($this->getFilePath($taskId))
        );
    }

    /**
     * @throws FileSystemException
     */
    private function getFilePath(int $taskId): string
    {
        return rtrim($this->directoryList->getPath('var'), DIRECTORY_SEPARATOR)
            . self::DIRECTORY
            . '/failed_products_task_' . $taskId . '.json';
    }
}
