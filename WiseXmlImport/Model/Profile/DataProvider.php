<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Profile;

use CreationLabs\WiseXmlImport\Api\Data\ProfileInterface;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Profile\CollectionFactory;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;

class DataProvider extends AbstractDataProvider
{
    protected DataPersistorInterface $dataPersistor;

    protected $loadedData;

    protected $collection;

    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collectionFactory,
        DataPersistorInterface $dataPersistor,
        array $meta = [],
        array $data = []
    ) {
        $this->collection = $collectionFactory->create();
        $this->dataPersistor = $dataPersistor;

        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * @return array|null
     * @author CreationLabs
     */
    public function getData(): ?array
    {
        if (isset($this->loadedData)) {
            return $this->loadedData;
        }

        $items = $this->collection->getItems();

        foreach ($items as $model) {
            $data = $model->getData();

            if ($data[ProfileInterface::IMPORT_WEBSITES_LIST]) {
                $data[ProfileInterface::IMPORT_WEBSITES_LIST] = explode(
                    ',',
                    $data[ProfileInterface::IMPORT_WEBSITES_LIST]
                );
            }

            if ($data[ProfileInterface::IMPORT_ATTRIBUTES]) {
                $data[ProfileInterface::IMPORT_ATTRIBUTES] = explode(
                    ',',
                    $data[ProfileInterface::IMPORT_ATTRIBUTES]
                );
            }

            if ($data[ProfileInterface::SOURCES_TO_RESET]) {
                $data[ProfileInterface::SOURCES_TO_RESET] = explode(
                    ',',
                    $data[ProfileInterface::SOURCES_TO_RESET]
                );
            }

            $this->loadedData[$model->getId()] = $data;
        }

        $data = $this->dataPersistor->get('creationlabs_wisexmlimport_profile');

        if (!empty($data)) {
            $model = $this->collection->getNewEmptyItem();
            $model->setData($data);
            $this->loadedData[$model->getId()] = $model->getData();
            $this->dataPersistor->clear('creationlabs_wisexmlimport_profile');
        }

        return $this->loadedData;
    }
}

