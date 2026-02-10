<?php
declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use Magento\Framework\Model\AbstractModel;

class ImageQueue extends AbstractModel
{
    protected function _construct(): void
    {
        $this->_init(ResourceModel\ImageQueue::class);
    }

    public function getId(): ?int
    {
        return (int) $this->getData('queue_id') ?: null;
    }

    public function getSku(): string
    {
        return (string) $this->getData('sku');
    }

    public function setSku(string $sku): self
    {
        return $this->setData('sku', $sku);
    }

    public function getImageListRaw(): string
    {
        return (string) $this->getData('image_list');
    }

    public function setImageListRaw(string $json): self
    {
        return $this->setData('image_list', $json);
    }
}
