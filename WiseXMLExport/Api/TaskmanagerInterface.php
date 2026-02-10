<?php
declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Api;

use CreationLabs\WiseXMLExport\Api\Data\ProfileInterface;
use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;
use Magento\Framework\Exception\LocalizedException;
use \Exception;

/**
 * Interface TaskmanagerInterface
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Api
 */
interface TaskmanagerInterface
{
    /**
     * @return array
     * @author CreationLabs
     */
    public function getEnabledProfiles(): array;

    /**
     * Schedule tasks
     *
     * @author CreationLabs
     */
    public function scheduleTasks(): void;

    /**
     * Schedule given task
     *
     * @param $profileId
     *
     * @author CreationLabs
     */
    public function scheduleNow($profileId): TaskInterface;

    /**
     * Kill all dead running tasks
     *
     * @author CreationLabs
     */
    public function killDeadTasks(): void;

    /**
     * Kill all running tasks
     *
     * @return mixed
     * @author CreationLabs
     */
    public function killAllTasks();

    /**
     * Delete tasks that have been completed at least 10 hours ago
     *
     * @author CreationLabs
     */
    public function cleanOldTasks();

    /**
     * Delete all pending tasks
     *
     * @author CreationLabs
     */
    public function cleanPendingTasks();

    /**
     * Get all currently running tasks
     *
     * @author CreationLabs
     */
    public function getRunningTasks();

    /**
     * Run next scheduled task if it's time has come
     *
     * @author CreationLabs
     */
    public function runTasks();

    /**
     * Run given task
     *
     * @param $task
     *
     * @throws LocalizedException
     * @throws Exception
     * @author CreationLabs
     */
    public function runTask(TaskInterface $task): void;

    /**
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function killTask(TaskInterface $task, string $message);

    /**
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function softKillTask(TaskInterface $task, string $message): void;

    /**
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function skipTask(TaskInterface $task, $message = 'Task was skipped.'): void;

    /**
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function forceTaskError(TaskInterface $task, $message = 'There was an error.'): void;

}
