<?php

namespace CreationLabs\WiseXMLExport\Api;

/**
 * Interface ExportTypeInterface
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Api
 */
interface ExportTypeInterface
{
    /**
     * Execute export type processor
     *
     * @param string|null $hash
     *
     * @return void;
     * @author CreationLabs
     */
    public function export(?string $hash = null): void;

    /**
     * @param array $productData
     *
     * @return void
     * @author CreationLabs
     */
    public function setProductData(array $productData): void;

    /**
     * Returns full path of export file
     *
     * @param String $hash
     *
     * @return string
     * @author CreationLabs
     */
    public function getFullFilePath(string $hash): string;
}
