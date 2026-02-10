<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Block\Adminhtml\Profile\Edit;

use Magento\Backend\Block\Widget\Context;

abstract class GenericButton
{
    protected Context $context;

    public function __construct(Context $context)
    {
        $this->context = $context;
    }

    /**
     * Return model ID
     *
     * @return int|null
     * @author CreationLabs
     */
    public function getModelId(): ?int
    {
        if ($profileId = $this->context->getRequest()->getParam('profile_id')) {
            return (int) $profileId;
        }

        return null;
    }

    /**
     * Generate url by route and parameters
     *
     * @param string $route
     * @param array $params
     * @return string
     * @author CreationLabs
     */
    public function getUrl(string $route = '', array $params = []): string
    {
        return $this->context->getUrlBuilder()->getUrl($route, $params);
    }
}

