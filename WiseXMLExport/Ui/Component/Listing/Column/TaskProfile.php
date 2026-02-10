<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Ui\Component\Listing\Column;

use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;
use CreationLabs\WiseXMLExport\Api\ProfileRepositoryInterface as ProfileRepository;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magento\Backend\Model\UrlInterface as BackendUrl;

/**
 * Class TaskProfile
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Ui\Component\Listing\Column
 */
class TaskProfile extends Column
{
    /**
     * @var ProfileRepository
     */
    private $profileRepository;

    /**
     * @var BackendUrl
     */
    private $backendUrl;

    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        ProfileRepository $profileRepository,
        BackendUrl $backendUrl,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);

        $this->profileRepository = $profileRepository;
        $this->backendUrl = $backendUrl;
    }

    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     *
     * @return array
     * @throws LocalizedException
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {

                $profile = $this->profileRepository->get($item['profile_id']);

                $item['profile_id'] = sprintf(
                    '<a href="%s">%s</a>',
                    $this->backendUrl->getUrl('creationlabs_wisexmlexport/profile/edit', ['profile_id' => $profile->getProfileId()]),
                    $profile->getName()
                );

            }
        }

        return $dataSource;
    }
}
