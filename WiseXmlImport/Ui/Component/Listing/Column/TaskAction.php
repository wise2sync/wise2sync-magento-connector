<?php

namespace CreationLabs\WiseXmlImport\Ui\Component\Listing\Column;

use CreationLabs\WiseXmlImport\Api\TaskRepositoryInterface as TaskRepository;
use Magento\Backend\Model\UrlInterface as BackendUrl;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

class TaskAction extends Column
{
    private TaskRepository $taskRepository;

    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        BackendUrl $backendUrl,
        TaskRepository $taskRepository,
        array $components = [],
        array $data = []
    ) {
        $this->taskRepository = $taskRepository;
        $this->backendUrl = $backendUrl;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * Add buttons for each row
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        foreach ($dataSource['data']['items'] as & $item) {

            if (!isset($item['task_id'])) {
                continue;
            }

            $taskId = $item['task_id'];
            $task = $this->taskRepository->get((int) $taskId);
            if ($task->getState() === 'running') {
                $killUrl = $this->backendUrl->getUrl('creationlabs_wisexmlimport/task/kill', ['id' => $item['task_id']]);
                $item[$this->getData('name')] = '<a href="' . $killUrl . '" class="action-menu-item">' . __('Kill task') . '</a>';
            }elseif ($task->getState() === 'pending') {
                $startUrl = $this->backendUrl->getUrl('creationlabs_wisexmlimport/task/start', ['id' => $item['task_id']]);
                $item[$this->getData('name')] = '<a href="' . $startUrl . '" class="action-menu-item">' . __('Start now') . '</a>';
            }
        }

        return $dataSource;
    }
}