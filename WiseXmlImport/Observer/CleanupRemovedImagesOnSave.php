<?php
declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Observer;

use CreationLabs\WiseXmlImport\Model\Image\ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\State;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\App\ResourceConnection;
use Psr\Log\LoggerInterface;

class CleanupRemovedImagesOnSave implements ObserverInterface
{
    public function __construct(
        private readonly ResourceConnection $res,
        private readonly LoggerInterface $imageDeleteLogger,
        private readonly ImageHelper $imageHelper,
        private readonly State $appState
    ) {}

    public function execute(Observer $observer): void
    {
        /** @var Product $product */
        $product = $observer->getEvent()->getProduct();
        $sku     = (string)$product->getSku();

        // --- Strategy A: trust "removed" flags from UI payload ---
        $incomingGallery = (array)($product->getData('media_gallery')['images'] ?? []);
        $removedByFlag = [];
        foreach ($incomingGallery as $img) {
            if (!empty($img['removed'])) {
                $file = (string)($img['file'] ?? '');
                if ($file !== '') {
                    $removedByFlag[] = basename($file);
                }
            }
        }
        $removedByFlag = array_values(array_unique($removedByFlag));

        // --- Strategy B (fallback): DB vs. incoming diff (handles cases with no 'removed') ---
        $dbFiles = $this->fetchProductImagesFilenamesFromDB((int)$product->getId());
        $incomingKeep = [];
        foreach ($incomingGallery as $img) {
            if (empty($img['removed']) && !empty($img['file'])) {
                $incomingKeep[] = basename((string)$img['file']);
            }
        }
        $incomingKeep = array_values(array_unique($incomingKeep));
        $removedByDiff = array_values(array_diff($dbFiles, $incomingKeep));

        // Union of both strategies
        $toDelete = array_values(array_unique(array_merge($removedByFlag, $removedByDiff)));

        $mode = $this->appState->getMode();

        if ($mode === State::MODE_DEVELOPER) {
            $debugImageChanges = [
                'sku'           => $sku,
                'incomingKeep'  => $incomingKeep,
                'toDelete'      => $toDelete,
            ];
            $this->imageDeleteLogger->info('[WiseXmlImport] [dev] Image changes detected'. print_r($debugImageChanges,true));
        }

        foreach ($toDelete as $imgToDelete) {
            $this->removeImagesFromModule($imgToDelete, $sku);
        }

        $this->clearProductImagesInModule($incomingKeep, $sku);

    }

    /**
     * Fetch all image basenames from Magento's core media gallery for a product.
     *
     * Behavior:
     * - Queries `catalog_product_entity_media_gallery` joined with
     *   `catalog_product_entity_media_gallery_value_to_entity` to get all
     *   image `value`s linked to the given product ID.
     * - Reduces each DB entry to its basename (filename only, no directory path).
     *
     * Notes:
     * - This retrieves what Magento itself considers attached media,
     *   not what our module tracks.
     * - Returned values are lower-level raw DB results;
     *
     * @param int $productId Magento product entity ID.
     *
     * @return string[] List of image basenames currently linked to the product in core tables.
     */
    private function fetchProductImagesFilenamesFromDB(int $productId): array
    {
        $conn  = $this->res->getConnection();
        $mg    = $this->res->getTableName('catalog_product_entity_media_gallery');
        $mge   = $this->res->getTableName('catalog_product_entity_media_gallery_value_to_entity');

        $select = $conn->select()
            ->from(['mg' => $mg], ['value'])
            ->joinInner(['mge' => $mge], 'mge.value_id = mg.value_id', [])
            ->where('mge.entity_id = ?', $productId);

        $values = (array)$conn->fetchCol($select);
        return array_map(static fn($v) => basename((string)$v), $values);
    }

    /**
     * Remove specific image entries from the module table for a given SKU.
     *
     * Behavior:
     * - Normalizes the requested $imgToDelete to a lowercase basename (no extension).
     * - Iterates over all image entries in the module table for the given SKU.
     * - Compares each DB entry against the target name using ImageHelper::isNameAlike(),
     *   which handles suffix variations (e.g. "_1", "_2").
     * - If a match is found, the DB entry is deleted and recorded for logging.
     *
     * Logging:
     * - If any entries are deleted, logs a structured info message with:
     *   - SKU
     *   - List of deleted image names
     *   - Marked as "[by hand]" cleanup.
     *
     * @param string $imgToDelete  Filename of the image to delete.
     * @param string $sku          Product SKU to which the images belong.
     *
     * @return void
     */
    private function removeImagesFromModule(string $imgToDelete, string $sku): void
    {
        $collection = $this->imageHelper->getModuleImportImagesBySku($sku);
        $technicalImageToDeleteName = strtolower(pathinfo($imgToDelete, PATHINFO_FILENAME));
        $deletedImagesByHand = [];
        foreach ($collection as $imageEntry) {
            $imageName = $imageEntry->getData('name');
            $technicalImageName = strtolower(pathinfo($imageName, PATHINFO_FILENAME));

            // $technicalImageToDeleteName may have suffixes like "_1", "_2" etc.
            if ($this->imageHelper->isNameAlike($technicalImageToDeleteName, $technicalImageName)) {
                $deletedImagesByHand[] = $imageName;
                $imageEntry->delete();
            }
        }

        if (!empty($deletedImagesByHand)) {
            $this->imageDeleteLogger->info('[WiseXmlImport] Deleted image from Module table [by hand] ' . print_r([
                    'sku'   => $sku,
                    'images' => $deletedImagesByHand,
                ], true));
        }
    }

    /**
     * Remove "ghost" image records from the module table for a given SKU.
     *
     * A "ghost" image = an entry in our module's image table that no longer exists
     * in the incoming gallery payload (after normalizing filenames).
     *
     * Logic:
     *  - Normalize incoming keep list to technical basenames (lowercase, no extension).
     *  - For each DB entry (by SKU), normalize and check if ANY keep candidate
     *    matches per isCurrentImageRegisteredInModule().
     *  - If none match → delete the DB entry and record it for logging.
     *
     * @param string[] $incomingImagesToKeep Incoming filenames to keep.
     * @param string   $sku                  Product SKU.
     *
     * @return void
     */
    private function clearProductImagesInModule(array $incomingImagesToKeep, string $sku): void
    {
        $collection = $this->imageHelper->getModuleImportImagesBySku($sku);
        // Normalize keep-candidates (lowercase basename without extension)
        $keepCandidates = array_map(
            static fn(string $p) => strtolower(pathinfo($p, PATHINFO_FILENAME)),
            $incomingImagesToKeep
        );

        $ghostImages = [];
        foreach ($collection as $imageEntry) {
            $imageName = $imageEntry->getData('name');
            $hasMatch = false;

            if (!empty($keepCandidates)) {
                $technicalImageName = strtolower(pathinfo($imageName, PATHINFO_FILENAME));
                foreach ($keepCandidates as $candidate) {
                    if ($this->imageHelper->isNameAlike($candidate, $technicalImageName)) {
                        $hasMatch = true;
                        break;
                    }
                }
            }

            if (empty($incomingImagesToKeep) || $hasMatch === false) {
                $ghostImages[] = $imageName;
                $imageEntry->delete();
            }
        }

        if (!empty($ghostImages)) {
            $this->imageDeleteLogger->info('[WiseXmlImport] Deleted ghost images from Module table [auto-cleanup] ' . print_r([
                    'sku'   => $sku,
                    'images' => $ghostImages,
                ], true));
        }

    }
}
