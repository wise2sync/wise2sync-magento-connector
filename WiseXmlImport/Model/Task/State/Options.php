<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model\Task\State;

use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use Magento\Framework\Data\OptionSourceInterface;

class Options implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            [
                'label' => TaskInterface::STATE_LABEL[TaskInterface::STATE_RUNNING],
                'value' => TaskInterface::STATE_RUNNING
            ],
            [
                'label' => TaskInterface::STATE_LABEL[TaskInterface::STATE_FINISHED],
                'value' => TaskInterface::STATE_FINISHED
            ],
            [
                'label' => TaskInterface::STATE_LABEL[TaskInterface::STATE_PENDING],
                'value' => TaskInterface::STATE_PENDING
            ],
            [
                'label' => TaskInterface::STATE_LABEL[TaskInterface::STATE_ERROR],
                'value' => TaskInterface::STATE_ERROR
            ],
            [
                'label' => TaskInterface::STATE_LABEL[TaskInterface::STATE_SKIPPED],
                'value' => TaskInterface::STATE_SKIPPED
            ],
            [
                'label' => TaskInterface::STATE_LABEL[TaskInterface::STATE_KILLED],
                'value' => TaskInterface::STATE_KILLED
            ],
            [
                'label' => TaskInterface::STATE_LABEL[TaskInterface::STATE_INDEXING],
                'value' => TaskInterface::STATE_INDEXING
            ],
            [
                'label' => TaskInterface::STATE_LABEL[TaskInterface::STATE_CLEARING_CACHE],
                'value' => TaskInterface::STATE_CLEARING_CACHE
            ]
        ];
    }

    /**
     * @return array
     * @author CreationLabs
     */
    public function getAllStates(): array
    {
        return [
            TaskInterface::STATE_RUNNING,
            TaskInterface::STATE_FINISHED,
            TaskInterface::STATE_PENDING,
            TaskInterface::STATE_ERROR,
            TaskInterface::STATE_SKIPPED,
            TaskInterface::STATE_KILLED,
            TaskInterface::STATE_INDEXING,
            TaskInterface::STATE_CLEARING_CACHE
        ];
    }

    /**
     * @return array
     * @author CreationLabs
     */
    public function getRunningStates(): array
    {
        return [
            TaskInterface::STATE_RUNNING,
            TaskInterface::STATE_INDEXING,
            TaskInterface::STATE_CLEARING_CACHE
        ];
    }

    /**
     * @return array
     * @author CreationLabs
     */
    public function getFinishedStates(): array
    {
        return [
            TaskInterface::STATE_FINISHED,
            TaskInterface::STATE_ERROR,
            TaskInterface::STATE_SKIPPED,
            TaskInterface::STATE_KILLED
        ];
    }
}
