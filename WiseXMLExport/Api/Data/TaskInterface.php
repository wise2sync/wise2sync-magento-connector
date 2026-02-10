<?php

namespace CreationLabs\WiseXMLExport\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * Interface TaskInterface
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Api
 */
interface TaskInterface extends ExtensibleDataInterface
{
    public const CACHE_TAG = 'creationlabs_wisexmlexport_task';

    /**#@+
     * Task state values
     */

    public const STATE_RUNNING = 'running';

    public const STATE_FINISHED = 'finished';

    public const STATE_PENDING = 'pending';

    public const STATE_ERROR = 'error';

    public const STATE_SKIPPED = 'skipped';

    public const STATE_KILLED = 'killed';

    public const STATE_INDEXING = 'indexing';

    public const STATE_CLEARING_CACHE = 'clearing_cache';

    /**#@-*/

    public const STATE_COLOR = [
        self::STATE_PENDING        => '#8c8c8c',
        self::STATE_RUNNING        => '#ffdc6c',
        self::STATE_FINISHED       => '#81e273',
        self::STATE_ERROR          => '#ff5858',
        self::STATE_SKIPPED        => '#356a9c',
        self::STATE_KILLED         => '#545454',
        self::STATE_INDEXING       => '#ffa14a',
        self::STATE_CLEARING_CACHE => '#b56eac',
    ];

    public const STATE_LABEL = [
        self::STATE_PENDING        => 'Pending',
        self::STATE_RUNNING        => 'Running',
        self::STATE_FINISHED       => 'Finished',
        self::STATE_ERROR          => 'Error',
        self::STATE_SKIPPED        => 'Skipped',
        self::STATE_KILLED         => 'Killed',
        self::STATE_INDEXING       => 'Indexing',
        self::STATE_CLEARING_CACHE => 'Clearing cache',
    ];

    public const ID = 'task_id';

    public const MESSAGE = 'message';

    public const PROCESSED_AMOUNT = 'processed_amount';

    public const EXPORTED_AMOUNT = 'exported_amount';

    public const SKIPPED_AMOUNT = 'skipped_amount';

    public const PID = 'pid';

    public const SCHEDULED_AT = 'scheduled_at';

    public const EXECUTED_AT = 'executed_at';

    public const FINISHED_AT = 'finished_at';

    public const STATE = 'state';

    public const PROFILE_ID = 'profile_id';

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getTaskId(): ?string;

    /**
     * @param int $taskId
     *
     * @return $this
     * @author CreationLabs
     */
    public function setTaskId($taskId);

    /**
     * @return int|null
     * @author CreationLabs
     */
    public function getProfileId(): ?int;

    /**
     * @param int $profileId
     *
     * @return $this
     * @author CreationLabs
     */
    public function setProfileId($profileId);

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getMessage(): ?string;

    /**
     * @param $message
     *
     * @return $this
     * @author CreationLabs
     */
    public function setMessage($message);

    /**
     * @return int
     * @author CreationLabs
     */
    public function getProcessedAmount(): int;

    /**
     * @param $processedAmount
     *
     * @return $this
     * @author CreationLabs
     */
    public function setProcessedAmount($processedAmount);

    /**
     * @return int
     * @author CreationLabs
     */
    public function getExportedAmount(): int;

    /**
     * @param $exportedAmount
     *
     * @return $this
     * @author CreationLabs
     */
    public function setExportedAmount($exportedAmount);

    /**
     * @return int
     * @author CreationLabs
     */
    public function getSkippedAmount(): int;

    /**
     * @param $skippedAmount
     *
     * @return $this
     * @author CreationLabs
     */
    public function setSkippedAmount($skippedAmount);

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getPid(): ?string;

    /**
     * @param int $pid
     *
     * @return $this
     * @author CreationLabs
     */
    public function setPid($pid);

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getExecutedAt(): ?string;

    /**
     * @param string $scheduledAt
     *
     * @return $this
     * @author CreationLabs
     */
    public function setScheduledAt($scheduledAt);

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getScheduledAt(): ?string;

    /**
     * @param string $executedAt
     *
     * @return $this
     * @author CreationLabs
     */
    public function setExecutedAt($executedAt);

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getFinishedAt(): ?string;

    /**
     * @param string $finishedAt
     *
     * @return $this
     * @author CreationLabs
     */
    public function setFinishedAt($finishedAt);

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getState(): ?string;

    /**
     * @param $state
     *
     * @return $this
     * @author CreationLabs
     */
    public function setState($state);


    /**
     * Retrieve existing extension attributes object or create a new one.
     * @return \CreationLabs\WiseXMLExport\Api\Data\TaskExtensionInterface|null
     */
    public function getExtensionAttributes();

    /**
     * Set an extension attributes object.
     * @param \CreationLabs\WiseXMLExport\Api\Data\TaskExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(
        \CreationLabs\WiseXMLExport\Api\Data\TaskExtensionInterface $extensionAttributes
    );
}
