<?php

namespace CreationLabs\WiseXmlImport\Model\Import;

use FilesystemIterator;
use Magento\Framework\App\State;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class Cleaner {

    public function __construct(
        private readonly State $appState
    ){

    }

    public function cleanOldLogs(): void
    {
        $base = BP . '/var/log/WiseXml/Import';
        if (!is_dir($base)) {
            return;
        }

        $mode = $this->appState->getMode();

        if ($mode === State::MODE_DEVELOPER) {
            $this->keepLast10($base);
        } else {
            $this->removeOlderThanDays($base, 10);
        }
    }

    private function keepLast10(string $baseDir): void
    {
        $dirs = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($baseDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($dirs as $node) {
            if (!$node->isDir()) {
                continue;
            }

            $files = $this->collectLogFiles($node->getPathname());

            if (count($files) > 10) {
                usort($files, static fn($a, $b) => $b['mtime'] <=> $a['mtime']); // newest first
                foreach (array_slice($files, 10) as $f) {
                    @unlink($f['path']);
                }
            }
        }
    }

    private function removeOlderThanDays(string $baseDir, int $days): void
    {
        $maxAge = $days * 86400;
        $now    = time();

        $rii = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($baseDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($rii as $fileInfo) {
            if ($fileInfo->isFile() && $this->isLogFile($fileInfo->getFilename())) {
                if (($now - $fileInfo->getMTime()) > $maxAge) {
                    @unlink($fileInfo->getPathname());
                }
            }
        }
    }

    private function collectLogFiles(string $dir): array
    {
        $files = [];
        foreach (new FilesystemIterator($dir, FilesystemIterator::SKIP_DOTS) as $fi) {
            if ($fi->isFile() && $this->isLogFile($fi->getFilename())) {
                $files[] = [
                    'path'  => $fi->getPathname(),
                    'mtime' => $fi->getMTime(),
                ];
            }
        }
        return $files;
    }

    private function isLogFile(string $filename): bool
    {
        // .log or .csv or .json, with optional rotation/compression suffix like .1, .gz, etc.
        return (bool) preg_match('/\.(?:log|csv|json)(?:\.[A-Za-z0-9_-]+)?$/i', $filename);
    }

    public function cleanOldFiles(): void
    {
        $this->cleanOldLogs();
        $this->cleanOldImportFiles();
    }

    private function cleanOldImportFiles(): void
    {
        $basePath = BP . '/var/wisexml';
        $dirs = [
            $basePath . DIRECTORY_SEPARATOR . 'create',
            $basePath . DIRECTORY_SEPARATOR . 'update',
        ];

        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }

            foreach (scandir($dir) as $file) {
                if (in_array($file, ['.', '..'], true)) {
                    continue;
                }

                $fullPath = $dir . DIRECTORY_SEPARATOR . $file;

                if (!is_file($fullPath)) {
                    continue;
                }

                $fileName = pathinfo($file, PATHINFO_FILENAME);

                if (str_contains($fileName, '_part_')) {
                    unlink($fullPath);
                }
            }
        }
    }
}