<?php

namespace CreationLabs\WiseXmlImport\Model\Import;

use Psr\Log\LoggerInterface;
use DateTime;

class PerformanceTracker {
    private array $processes = [];
    private string $csvFilePath;
    private bool $isEnabled = true; // Set false, to disable tracking

    public function __construct(
        private readonly LoggerInterface $importLogger,
    ){
        $this->csvFilePath = sprintf(BP . '/var/log/WiseXml/Import/Performance/import_performance_%s.csv', (new DateTime())->format('Y-m-d'));
        $this->ensureCsvHeaderExists();
    }

    public function trackProcess(string $type, string $processName): void
    {
        if ($this->isEnabled === false) {
            return; // Skip tracking if disabled
        }

        if ($type === 'start') {
            $this->processes[$processName] = [
                'time' => microtime(true),
                'memory' => memory_get_usage(),
                'memory_peak' => memory_get_peak_usage(),
                'total_memory_usage_mb' => round(memory_get_usage() / 1024 / 1024, 2),
                'total_memory_peak_mb' => round(memory_get_peak_usage() / 1024 / 1024, 2),
            ];
        } else {
            $start = $this->processes[$processName] ?? null;
            if (!$start) {
                $this->importLogger->warning("No start data found for process: $processName in performance tracker.");
                return;
            }

            $endTime = microtime(true);
            $endMemory = memory_get_usage();
            $endMemoryPeak = memory_get_peak_usage();

            $data = [
                'duration_sec' => round($endTime - $start['time'], 2),
                'memory_usage_mb' => round(($endMemory - $start['memory']) / 1024 / 1024, 2),
                'memory_peak_mb' => round(($endMemoryPeak - $start['memory_peak']) / 1024 / 1024, 2),
                'total_memory_usage_mb' => round(memory_get_usage() / 1024 / 1024, 2),
                'total_memory_peak_mb' => round(memory_get_peak_usage() / 1024 / 1024, 2),
            ];

            $this->logToCsv($processName, 'total', $data);

            unset($this->processes[$processName]);
        }
    }

    private function logToCsv(string $type, string $name, array $data): void
    {
        $row = [
            date('Y-m-d H:i:s'),
            $type,
            $name,
            $data['duration_sec'] ?? '',
            $data['memory_usage_mb'] ?? '',
            $data['total_memory_usage_mb'] ?? '',
            $data['memory_peak_mb'] ?? '',
            $data['total_memory_peak_mb'] ?? '',
        ];
        file_put_contents($this->csvFilePath, implode(',', $row) . "\n", FILE_APPEND);
    }

    private function ensureCsvHeaderExists(): void
    {
        $this->ensureDirectoryExists();

        if (!file_exists($this->csvFilePath) || filesize($this->csvFilePath) === 0) {
            $header = [
                'timestamp',
                'type',
                'name',
                'duration_sec',
                'memory_usage_mb',
                'total_memory_usage_mb',
                'memory_peak_mb',
                'total_memory_peak_mb',
            ];
            file_put_contents($this->csvFilePath, implode(',', $header) . "\n");
        }
    }

    private function ensureDirectoryExists(): void
    {
        $dir = dirname($this->csvFilePath);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new \RuntimeException(sprintf('Directory "%s" was not created', $dir));
            } // recursive mkdir, 0775 for Magento write access
        }
    }
}