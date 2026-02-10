<?php

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Model\ResourceModel\Image as ImageResourceModel;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractModel;

class Image extends AbstractModel implements IdentityInterface
{
    public const CACHE_TAG = 'creationlabs_wisexml_image';

    /**
     * @var string
     */
    protected $_cacheTag = 'creationlabs_wisexml_image';

    /**
     * @var string
     */
    protected $_eventPrefix = 'creationlabs_wisexml_image';

    /**
     * @author CreationLabs
     */
    protected function _construct()
    {
        $this->_init(ImageResourceModel::class);
    }

    /**
     * Return unique ID(s) for each object in system
     *
     * @return array
     * @author CreationLabs
     */
    public function getIdentities(): array
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    /**
     * @return array
     * @author CreationLabs
     */
    public function getDefaultValues(): array
    {
        return [];
    }

    public function getProductSku(): ?string
    {
        return $this->getData('product_sku');
    }

    public function setProductSku(string $sku): self
    {
        return $this->setData('product_sku', $sku);
    }

}
