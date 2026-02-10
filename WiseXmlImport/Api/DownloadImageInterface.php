<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

use CreationLabs\WiseXmlImport\Exception\NoImageFromApi;
use Magento\Framework\Exception\FileSystemException;

interface DownloadImageInterface
{
    /**
     * Download specified image
     *
     * Returns true if image was downloaded
     * False if image was not downloaded
     * Throws exception if there was an error while downloading image or saving the image
     *
     * @param string $apiAccessToken
     * @param string $imageName
     * @param string $imageDate
     * @param string $sku
     *
     * @return bool
     * @throws NoImageFromApi|FileSystemException
     * @author CreationLabs
     */
    public function execute(
        string $apiAccessToken,
        string $imageName,
        string $imageDate,
        string $sku,
        bool $executeViaConsumer = false
    ): bool;
}
