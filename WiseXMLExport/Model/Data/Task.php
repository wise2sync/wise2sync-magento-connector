<?php

declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model\Data;

use CreationLabs\WiseXMLExport\Api\Data\TaskExtensionInterface;
use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;
use CreationLabs\WiseXMLExport\Model\ResourceModel\Task as TaskResourceModel;
use Magento\Framework\Model\AbstractExtensibleModel;

class Task extends AbstractExtensibleModel implements TaskInterface
{
    /**
     * @author CreationLabs
     */
    protected function _construct()
    {
        $this->_init(TaskResourceModel::class);
    }

    /**
     * Return unique ID(s) for each object in system
     *
     * @return array
     */
    public function getIdentities(): array
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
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
     * @return string|null
     */
    public function getTaskId(): ?string
    {
        return $this->_getData(self::ID);
    }

    /**
     * @param int $taskId
     *
     * @return $this
     * @author CreationLabs
     */
    public function setTaskId($taskId)
    {
        return $this->setData(self::ID, $taskId);
    }

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getMessage(): ?string
    {
        return $this->_getData(self::MESSAGE);
    }

    /**
     * @param $message
     *
     * @return $this
     * @author CreationLabs
     */
    public function setMessage($message)
    {
        return $this->setData(self::MESSAGE, $message);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getProcessedAmount(): int
    {
        return (int) $this->_getData(self::PROCESSED_AMOUNT);
    }

    /**
     * @param $processedAmount
     *
     * @return $this
     * @author CreationLabs
     */
    public function setProcessedAmount($processedAmount)
    {
        return $this->setData(self::PROCESSED_AMOUNT, $processedAmount);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getExportedAmount(): int
    {
        return (int) $this->_getData(self::EXPORTED_AMOUNT);
    }

    /**
     * @param $exportedAmmount
     *
     * @return $this
     * @author CreationLabs
     */
    public function setExportedAmount($exportedAmmount)
    {
        return $this->setData(self::EXPORTED_AMOUNT, $exportedAmmount);
    }

    /**
     * @return int
     * @author CreationLabs
     */
    public function getSkippedAmount(): int
    {
        return (int) $this->_getData(self::SKIPPED_AMOUNT);
    }

    /**
     * @param $skippedAmount
     *
     * @return $this
     * @author CreationLabs
     */
    public function setSkippedAmount($skippedAmount)
    {
        return $this->setData(self::SKIPPED_AMOUNT, $skippedAmount);
    }

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getPid(): ?string
    {
        return $this->_getData(self::PID);
    }

    /**
     * @param int $pid
     *
     * @return $this
     * @author CreationLabs
     */
    public function setPid($pid)
    {
        return $this->setData(self::PID, $pid);
    }

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getScheduledAt(): ?string
    {
        return $this->_getData(self::SCHEDULED_AT);
    }

    /**
     * @param string $scheduledAt
     *
     * @return $this
     * @author CreationLabs
     */
    public function setScheduledAt($scheduledAt)
    {
        return $this->setData(self::SCHEDULED_AT, $scheduledAt);
    }

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getExecutedAt(): ?string
    {
        return $this->_getData(self::EXECUTED_AT);
    }

    /**
     * @param string $executedAt
     *
     * @return $this
     * @author CreationLabs
     */
    public function setExecutedAt($executedAt)
    {
        return $this->setData(self::EXECUTED_AT, $executedAt);
    }

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getFinishedAt(): ?string
    {
        return $this->_getData(self::FINISHED_AT);
    }

    /**
     * @param string $finishedAt
     *
     * @return $this
     * @author CreationLabs
     */
    public function setFinishedAt($finishedAt)
    {
        return $this->setData(self::FINISHED_AT, $finishedAt);
    }

    /**
     * @return string|null
     * @author CreationLabs
     */
    public function getState(): ?string
    {
        return $this->_getData(self::STATE);
    }

    /**
     * @param $state
     *
     * @return $this
     * @author CreationLabs
     */
    public function setState($state)
    {
        return $this->setData(self::STATE, $state);
    }

    /**
     * @return int|null
     * @author CreationLabs
     */
    public function getProfileId(): ?int
    {
        return $this->_getData(self::PROFILE_ID) ? (int) $this->_getData(self::PROFILE_ID) : null;
    }

    /**
     * @param int $profileId
     *
     * @return $this
     * @author CreationLabs
     */
    public function setProfileId($profileId)
    {
        return $this->setData(self::PROFILE_ID, $profileId);
    }

    /**
     * Retrieve existing extension attributes object or create a new one.
     * @return TaskExtensionInterface|null
     */
    public function getExtensionAttributes()
    {
        return $this->_getExtensionAttributes();
    }

    /**
     * Set an extension attributes object.
     * @param TaskExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(
        TaskExtensionInterface $extensionAttributes
    ) {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
