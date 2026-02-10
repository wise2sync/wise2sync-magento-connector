<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Block\Adminhtml\Profile\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

/**
 * Class SaveAndContinueButton
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Block\Adminhtml\Profile\Edit
 */
class SaveAndContinueButton extends GenericButton implements ButtonProviderInterface
{

    /**
     * @return array
     */
    public function getButtonData(): array
    {
        return [
            'label' => __('Save and Continue Edit'),
            'class' => 'save',
            'data_attribute' => [
                'mage-init' => [
                    'button' => [
                        'event' => 'saveAndContinueEdit'
                    ],
                ],
            ],
            'sort_order' => 80,
        ];
    }
}

