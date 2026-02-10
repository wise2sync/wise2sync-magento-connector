<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Block\Adminhtml\Profile\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class DeleteButton extends GenericButton implements ButtonProviderInterface
{
    /**
     * @return array
     * @author CreationLabs
     */
    public function getButtonData(): array
    {
        $data = [];
        if ($this->getModelId()) {
            $data = [
                'label' => __('Delete Profile'),
                'class' => 'delete',
                'on_click' => 'deleteConfirm(\'' . __(
                    'Are you sure you want to do this?'
                ) . '\', \'' . $this->getDeleteUrl() . '\')',
                'sort_order' => 20,
            ];
        }
        return $data;
    }


    /**
     * Get URL for delete button
     *
     * @return string
     * @author CreationLabs
     */
    public function getDeleteUrl(): string
    {
        return $this->getUrl('*/*/delete', ['profile_id' => $this->getModelId()]);
    }
}

