<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model\Profile;

use CreationLabs\WiseXMLExport\Model\ResourceModel\Profile\CollectionFactory;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;

/**
 * Class DataProvider
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model\Profile
 */
class DataProvider extends AbstractDataProvider
{

    protected $collection;

    protected $dataPersistor;

    protected $loadedData;

    /**
     * Constructor
     *
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param CollectionFactory $collectionFactory
     * @param DataPersistorInterface $dataPersistor
     * @param array $meta
     * @param array $data
     */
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
     * Get data
     *
     * @return array
     */
    public function getData()
    {
        if (isset($this->loadedData)) {
            return $this->loadedData;
        }
        $items = $this->collection->getItems();
        foreach ($items as $model) {
            $data = $model->getData();

            if ($data['filter_website']) {
                $data['filter_website'] = explode(',', $data['filter_website']);
            }

            if ($data['filter_status']) {
                $data['filter_status'] = explode(',', $data['filter_status']);
            }

            if ($data['filter_visibility']) {
                $data['filter_visibility'] = explode(',', $data['filter_visibility']);
            }

            if ($data['filter_product_type']) {
                $data['filter_product_type'] = explode(',', $data['filter_product_type']);
            }

            if ($data['export_attributes']) {
                $data['export_attributes'] = explode(',', $data['export_attributes']);
            }

            if ($data['export_multistore_stores']) {
                $data['export_multistore_stores'] = explode(',', $data['export_multistore_stores']);
            }

            if ($data['export_multistore_attributes']) {
                $data['export_multistore_attributes'] = explode(',', $data['export_multistore_attributes']);
            }

            $this->loadedData[$model->getId()] = $data;
        }
        $data = $this->dataPersistor->get('creationlabs_wisexmlexport_profile');

        if (!empty($data)) {
            $model = $this->collection->getNewEmptyItem();
            $model->setData($data);
            $this->loadedData[$model->getId()] = $model->getData();
            $this->dataPersistor->clear('creationlabs_wisexmlexport_profile');
        }

        return $this->loadedData;
    }
}

