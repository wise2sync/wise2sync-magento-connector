<?php

namespace CreationLabs\WiseXmlImport\Api;

interface ImageDownloaderInterface
{
    /** Flag file name */
    public const FLAG_FILE = 'wisexml_images.flag';

    /**
     * Run image downloader
     *
     * @param int $exporterId
     * @return void
     * @author CreationLabs
     */
    public function run(int $exporterId): void;

    /**
     * Clean image storage
     *
     * @return void
     * @author CreationLabs
     */
    public function clearImageStorage(): void;
}
