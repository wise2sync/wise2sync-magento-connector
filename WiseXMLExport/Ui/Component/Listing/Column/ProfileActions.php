<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Class ProfileActions
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Ui\Component\Listing\Column
 */
class ProfileActions extends Column
{

    public const URL_PATH_EDIT = 'creationlabs_wisexmlexport/profile/edit';

    public const URL_PATH_DELETE = 'creationlabs_wisexmlexport/profile/delete';

    public const URL_PATH_SCHEDULE = 'creationlabs_wisexmlexport/profile/schedule';

    protected $urlBuilder;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        array $components = [],
        array $data = []
    ) {
        $this->urlBuilder = $urlBuilder;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource)
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                if (isset($item['profile_id'])) {
                    $item[$this->getData('name')] = sprintf(
                        '<a href="%s">%s</a> <a href="%s">️%s</a> <a href="%s">%s</a>',
                        $this->urlBuilder->getUrl(static::URL_PATH_SCHEDULE, ['profile_id' => $item['profile_id']]),
                        __('Schedule'),
                        $this->urlBuilder->getUrl(static::URL_PATH_EDIT, ['profile_id' => $item['profile_id']]),
                        __('Edit'),
                        $this->urlBuilder->getUrl(static::URL_PATH_DELETE, ['profile_id' => $item['profile_id']]),
                        __('Delete')
                    );
                }
            }
        }

        return $dataSource;
    }
}

