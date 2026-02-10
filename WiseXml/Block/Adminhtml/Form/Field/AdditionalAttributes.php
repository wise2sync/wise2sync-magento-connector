<?php
namespace CreationLabs\WiseXml\Block\Adminhtml\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\DataObject;

class AdditionalAttributes extends AbstractFieldArray
{

    /**
     * Prepare rendering the new field by adding all the needed columns
     *
     * @author CreationLabs
     */
    protected function _prepareToRender(): void
    {
        $this->addColumn(
            'csv_attribute',
            [
                'label' => __('Wise2Sync attribute code'),
                'class' => 'required-entry'
            ]
        );

        $this->addColumn(
            'attribute_code',
            [
                'label' => __('Magento attribute code'),
                'class' => 'required-entry'
            ]
        );

        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add');
    }

    /**
     * Prepare existing row data object
     *
     * @param DataObject $row
     *
     * @author CreationLabs
     */
    protected function _prepareArrayRow(DataObject $row): void
    {
        $options = [];

        $row->setData('option_extra_attrs', $options);
    }
}
