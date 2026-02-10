<?php

declare(strict_types = 1);

namespace CreationLabs\WiseXmlImport\Plugin\Magento\CatalogImportExport\Model\Import;

use Magento\CatalogImportExport\Model\Import\Uploader;

class UploaderPlugin
{
    /**
     * @param Uploader $subject
     * @param $fileName
     * @return array
     */
    public function beforeMove(Uploader $subject, $fileName): array
    {
        return [$fileName, true];
    }
}
