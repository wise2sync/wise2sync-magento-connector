<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Ui\Component\Listing\Column;

use CreationLabs\WiseXmlImport\Api\ProfileRepositoryInterface as ProfileRepository;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magento\Backend\Model\UrlInterface as BackendUrl;

class TaskProfile extends Column
{
    private ProfileRepository $profileRepository;

    private BackendUrl $backendUrl;

    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        ProfileRepository $profileRepository,
        BackendUrl $backendUrl,
        array $components = [],
        array $data = []
    ) {
        $this->profileRepository = $profileRepository;
        $this->backendUrl = $backendUrl;

        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * @param array $dataSource
     * @return array
     * @throws NoSuchEntityException
     * @author CreationLabs
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {

                $profile = $this->profileRepository->get($item['profile_id']);

                $item['profile_id'] = sprintf(
                    '<a href="%s">%s</a>',
                    $this->backendUrl->getUrl('creationlabs_wisexmlimport/profile/edit', ['profile_id' => $profile->getProfileId()]),
                    $profile->getName()
                );

            }
        }

        return $dataSource;
    }
}
