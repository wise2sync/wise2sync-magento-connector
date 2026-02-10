<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Ui\Component\Listing\Column;

use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use CreationLabs\WiseXmlImport\Model\Task\State\Options;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

class TaskState extends Column
{
    private Options $stateOptions;

    public function __construct(
        Options $stateOptions,
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        array $components = [],
        array $data = []
    ) {
        $this->stateOptions = $stateOptions;

        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * @param array $dataSource
     * @return array
     * @author CreationLabs
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (isset($dataSource['data']['items'])) {
            $allStates = $this->stateOptions->getAllStates();

            foreach ($dataSource['data']['items'] as &$item) {
                foreach ($allStates as $state) {
                    if ($item['state'] === $state) {
                        $item['state'] = sprintf(
                            '<div style="background: %s;
                                color: #fff;
                                text-transform: uppercase;
                                width: %s;
                                padding: 1px;
                                text-align: center;
                                font-size: 12px;">
                                <span>%s</span>
                            </div>',
                            TaskInterface::STATE_COLOR[$state],
                            '100%',
                            TaskInterface::STATE_LABEL[$state]
                        );
                    }
                }
            }
        }

        return $dataSource;
    }
}
