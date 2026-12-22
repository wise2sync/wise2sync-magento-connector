<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Api;

use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use Exception;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Symfony\Component\Console\Output\OutputInterface;

interface TaskManagerInterface
{
    public const UPDATE_TASK_MESSAGE_MODE_SET = 'SET';

    public const UPDATE_TASK_MESSAGE_MODE_APPEND = 'APPEND';

    /**
     * Schedule tasks according to profile settings
     *
     * @throws LocalizedException
     * @throws Exception
     * @author CreationLabs
     */
    public function scheduleTasks(): void;

    /**
     * @param int $profileId
     * @param bool $isNextMinute
     * @return TaskInterface
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function scheduleNow(int $profileId, bool $isNextMinute = true): TaskInterface;

    /**
     * Kill all dead running tasks
     *
     * @throws Exception
     * @author CreationLabs
     */
    public function killDeadTasks(): void;

    /**
     * Kill all running tasks
     *
     * @param bool $isRemoveFlag
     * @return void
     * @throws Exception
     * @author CreationLabs
     */
    public function killAllTasks(bool $isRemoveFlag = true): void;

    /**
     * Delete tasks that have been completed at least 10 hours ago
     *
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function cleanOldTasks(): void;

    /**
     * Remove pending tasks
     *
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function cleanPendingTasks(): void;

    /**
     * @throws LocalizedException
     * @throws Exception
     * @author CreationLabs
     */
    public function runTasks(): void;

    /**
     * Run given task
     *
     * @param TaskInterface $task
     * @param bool $force
     * @throws LocalizedException
     * @throws NoSuchEntityException
     * @throws FileSystemException
     * @throws Exception
     * @author CreationLabs
     */
    public function runTask(TaskInterface $task, bool $force = false): void;

    /**
     * Kill task process and set appropriate task state and message
     *
     * @param TaskInterface $task
     * @param string $message
     *
     * @throws Exception
     * @author CreationLabs
     */
    public function killTask(TaskInterface $task, string $message = 'Task was killed.'): void;

    /**
     * Set task state to "killed" and add message
     *
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function softKillTask(TaskInterface $task, string $message = 'Task was lost. Killed.'): void;

    /**
     * Set skipped state and message to given task
     *
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function skipTask(TaskInterface $task, string $message = 'Task was skipped.'): void;

    /**
     * Set error state and message to given task
     *
     * @param TaskInterface $task
     * @param string $message
     *
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function forceTaskError(TaskInterface $task, string $message = 'There was an error.'): void;

    /**
     * @param int $profileId
     * @return void
     * @author CreationLabs
     */
    public function runProfileById(int $profileId): void;

    /**
     * @param TaskInterface $task
     * @param string|null $statusMessage
     * @param string $messageMode
     * @param bool $finish
     * @param int|null $processed
     * @param int|null $imported
     * @param int|null $disabled
     * @return TaskInterface
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function update(
        TaskInterface $task,
        ?string $statusMessage = null,
        string $messageMode = TaskManagerInterface::UPDATE_TASK_MESSAGE_MODE_SET,
        bool $finish = false,
        ?int $processed = null,
        ?int $imported = null,
        ?int $disabled = null
    ): TaskInterface;

    /**
     * @param OutputInterface|null $output
     * @return TaskManagerInterface
     * @author CreationLabs
     */
    public function setOutput(?OutputInterface $output): TaskManagerInterface;
}
