<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use CreationLabs\WiseXmlImport\Model\ResourceModel\Task as TaskResourceModel;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractModel;

class Task extends AbstractModel implements IdentityInterface, TaskInterface
{
    /** @var string */
    protected $_cacheTag = 'creationlabs_wisexmlimport_task';

    /** @var string */
    protected $_eventPrefix = 'creationlabs_wisexmlimport_task';

    protected function _construct()
    {
        $this->_init(TaskResourceModel::class);
    }

    /**
     * Return unique ID(s) for each object in system
     *
     * @return array
     * @author CreationLabs
     */
    public function getIdentities(): array
    {
        return [self::CACHE_TAG . '_' . $this->getTaskId()];
    }

    /**
     * @return array
     * @author CreationLabs
     */
    public function getDefaultValues(): array
    {
        return [];
    }

    /**
     * Get task id
     *
     * @return int
     * @author CreationLabs
     */
    public function getTaskId(): int
    {
        return (int) $this->_getData(self::ID);
    }

    /**
     * @param int $taskId
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setTaskId(int $taskId): TaskInterface
    {
        return $this->setData(self::ID, $taskId);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getMessage(): string
    {
        return $this->getData(self::MESSAGE) ?? '';
    }

    /**
     * @param string|null $message
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setMessage(?string $message = null): TaskInterface
    {
        return $this->setData(self::MESSAGE, $message);
    }

    /**
     * @param string|null $message
     * @return TaskInterface
     * @author CreationLabs
     */
    public function appendMessage(?string $message): TaskInterface
    {
        if (!$message) {
            return $this;
        }

        if ($this->getMessage()) {
            return $this->setData(
                self::MESSAGE,
                implode(' || ', [trim($this->getMessage()), trim($message)])
            );
        }

        return $this->setMessage($message);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getProcessedAmount(): int
    {
        return (int) $this->getData(self::PROCESSED_AMOUNT);
    }

    /**
     * @param int $processedAmount
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setProcessedAmount(int $processedAmount): TaskInterface
    {
        return $this->setData(self::PROCESSED_AMOUNT, $processedAmount);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getImportedAmount(): int
    {
        return (int) $this->getData(self::IMPORTED_AMOUNT);
    }

    /**
     * @param int $importedAmount
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setImportedAmount(int $importedAmount): TaskInterface
    {
        return $this->setData(self::IMPORTED_AMOUNT, $importedAmount);
    }

    /**
     * @return int|null
     * @author CreationLabs
     */
    public function getSkippedAmount(): ?int
    {
        return (int) $this->getData(self::SKIPPED_AMOUNT);
    }

    /**
     * @param int|null $skippedAmount
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setSkippedAmount(?int $skippedAmount): TaskInterface
    {
        return $this->setData(self::SKIPPED_AMOUNT, $skippedAmount);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getDisabledAmount(): int
    {
        return (int) $this->getData(self::DISABLED_AMOUNT);
    }

    /**
     * @param int $disabledAmount
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setDisabledAmount(int $disabledAmount): TaskInterface
    {
        return $this->setData(self::DISABLED_AMOUNT, $disabledAmount);
    }

    /**
     * @return int|null
     * @author CreationLabs
     */
    public function getPid(): ?int
    {
        if ($this->getData(self::PID)) {
            return (int) $this->getData(self::PID);
        }

        return null;
    }

    /**
     * @param int|null $pid
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setPid(?int $pid): TaskInterface
    {
        return $this->setData(self::PID, $pid);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getExecutedAt(): string
    {
        return $this->getData(self::EXECUTED_AT);
    }

    /**
     * @param string $executedAt
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setExecutedAt(string $executedAt): TaskInterface
    {
        return $this->setData(self::EXECUTED_AT, $executedAt);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getFinishedAt(): string
    {
        return $this->getData(self::FINISHED_AT);
    }

    /**
     * @param string $finishedAt
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setFinishedAt(string $finishedAt): TaskInterface
    {
        return $this->setData(self::FINISHED_AT, $finishedAt);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getState(): string
    {
        return $this->getData(self::STATE);
    }

    /**
     * @param string $state
     *
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setState(string $state): TaskInterface
    {
        return $this->setData(self::STATE, $state);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getProfileId(): int
    {
        return (int) $this->getData(self::PROFILE_ID);
    }

    /**
     * @param int $profileId
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setProfileId(int $profileId): TaskInterface
    {
        return $this->setData(self::PROFILE_ID, $profileId);
    }

    /**
     * @return string
     * @author CreationLabs
     */
    public function getScheduledAt(): string
    {
        return $this->getData(self::SCHEDULED_AT);
    }

    /**
     * @param string $scheduledAt
     * @return TaskInterface
     * @author CreationLabs
     */
    public function setScheduledAt(string $scheduledAt): TaskInterface
    {
        return $this->setData(self::SCHEDULED_AT, $scheduledAt);
    }
}
