<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api\Data;

interface TaskInterface
{
    public const STATE_RUNNING = 'running';

    public const STATE_FINISHED = 'finished';

    public const STATE_PENDING = 'pending';

    public const STATE_ERROR = 'error';

    public const STATE_SKIPPED = 'skipped';

    public const STATE_KILLED = 'killed';

    public const STATE_INDEXING = 'indexing';

    public const STATE_CLEARING_CACHE = 'clearing_cache';

    public const STATE_COLOR = [
        self::STATE_PENDING => '#8c8c8c',
        self::STATE_RUNNING => '#ffc107',
        self::STATE_FINISHED => '#4dbd74',
        self::STATE_ERROR => '#ff5858',
        self::STATE_SKIPPED => '#356a9c',
        self::STATE_KILLED => '#545454',
        self::STATE_INDEXING => '#ffa14a',
        self::STATE_CLEARING_CACHE => '#b56eac',
    ];

    public const STATE_LABEL = [
        self::STATE_PENDING => 'Pending',
        self::STATE_RUNNING => 'Running',
        self::STATE_FINISHED => 'Finished',
        self::STATE_ERROR => 'Error',
        self::STATE_SKIPPED => 'Skipped',
        self::STATE_KILLED => 'Killed',
        self::STATE_INDEXING => 'Indexing',
        self::STATE_CLEARING_CACHE => 'Clearing cache',
    ];

    public const CACHE_TAG = 'creationlabs_wisexmlimport_task';

    public const ID = 'task_id';

    public const MESSAGE = 'message';

    public const PROCESSED_AMOUNT = 'processed_amount';

    public const IMPORTED_AMOUNT = 'imported_amount';

    public const SKIPPED_AMOUNT = 'skipped_amount';

    public const DISABLED_AMOUNT = 'disabled_amount';

    public const PID = 'pid';

    public const PROFILE_ID = 'profile_id';

    public const STATE = 'state';

    public const SCHEDULED_AT = 'scheduled_at';

    public const EXECUTED_AT = 'executed_at';

    public const FINISHED_AT = 'finished_at';

    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = 'updated_at';


    /**
     * @return int
     * @author CreationLabs
     */
    public function getTaskId(): int;

    /**
     * @param int $taskId
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setTaskId(int $taskId): TaskInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getMessage(): string;

    /**
     * @param string|null $message
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setMessage(?string $message = null): TaskInterface;

    /**
     * @param string|null $message
     * @return TaskInterface
     * @author CreationLabs
     */
    public function appendMessage(?string $message): TaskInterface;

    /**
     * @return int
     * @author CreationLabs
     */
    public function getProcessedAmount(): int;

    /**
     * @param int $processedAmount
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setProcessedAmount(int $processedAmount): TaskInterface;

    /**
     * @return int
     * @author CreationLabs
     */
    public function getImportedAmount(): int;

    /**
     * @param int $importedAmount
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setImportedAmount(int $importedAmount): TaskInterface;

    /**
     * @return int|null
     * @author CreationLabs
     */
    public function getSkippedAmount(): ?int;

    /**
     * @param int|null $skippedAmount
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setSkippedAmount(?int $skippedAmount): TaskInterface;

    /**
     * @return int
     * @author CreationLabs
     */
    public function getDisabledAmount(): int;

    /**
     * @param int $disabledAmount
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setDisabledAmount(int $disabledAmount): TaskInterface;

    /**
     * @return int|null
     * @author CreationLabs
     */
    public function getPid(): ?int;

    /**
     * @param int|null $pid
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setPid(?int $pid): TaskInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getExecutedAt(): string;

    /**
     * @param string $executedAt
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setExecutedAt(string $executedAt): TaskInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getFinishedAt(): string;

    /**
     * @param string $finishedAt
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setFinishedAt(string $finishedAt): TaskInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getState(): string;

    /**
     * @param string $state
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setState(string $state): TaskInterface;

    /**
     * @return int
     * @author CreationLabs
     */
    public function getProfileId(): int;

    /**
     * @param int $profileId
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setProfileId(int $profileId): TaskInterface;

    /**
     * @return string
     * @author CreationLabs
     */
    public function getScheduledAt(): string;

    /**
     * @param string $scheduledAt
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setScheduledAt(string $scheduledAt): TaskInterface;
}
