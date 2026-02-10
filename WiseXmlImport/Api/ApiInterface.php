<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

use Magento\Framework\Exception\FileSystemException;
use Generator;

interface ApiInterface
{
    /**
     * @param $sourceFile
     *
     * @return ApiInterface
     * @author CreationLabs
     */
    public function setSourceFile($sourceFile): ApiInterface;

    /**
     * Download source file from given URL
     *
     * @param $url
     *
     * @return ApiInterface
     * @throws FileSystemException
     * @author CreationLabs
     */
    public function downloadImageFromApi($url): ApiInterface;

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
    public function isJson($string): bool;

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
    public function getRow($dataSource): Generator;

    /**
     * @param $dataSource
     *
     * @return string[]
     * @author CreationLabs
     */
    public function getHeaders($dataSource): array;
}
