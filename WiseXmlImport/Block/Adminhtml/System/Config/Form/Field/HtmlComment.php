<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Block\Adminhtml\System\Config\Form\Field;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

class HtmlComment extends Field
{
    protected function getCommentHtml(AbstractElement $element): string
    {
        $comment = (string)$element->getComment();
        if ($comment === '') {
            return '';
        }

        // Safety: allow only basic tags you need
        $comment = strip_tags($comment, '<br><b><strong><i><em><ul><ol><li><p><a>');

        return '<p class="note"><span>'.$comment.'</span></p>';
    }
}
