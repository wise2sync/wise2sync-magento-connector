<?php

declare(strict_types=1);

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXml\Api\FlagManagerInterface;
use CreationLabs\WiseXml\lib\Cron\CronExpression;
use CreationLabs\WiseXmlImport\Api\ConfigInterface;
use CreationLabs\WiseXmlImport\Api\Data\TaskInterface;
use CreationLabs\WiseXmlImport\Api\Data\TaskInterfaceFactory;
use CreationLabs\WiseXmlImport\Api\ImageDownloaderInterface;
use CreationLabs\WiseXmlImport\Api\ImportInterface;
use CreationLabs\WiseXmlImport\Api\TaskManagerInterface;
use CreationLabs\WiseXmlImport\Api\TaskRepositoryInterface as TaskRepository;
use DateTime;
use Exception;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;

class TaskManager implements TaskManagerInterface
{
    private ProfileRepository $profileRepository;

    private SearchCriteriaBuilder $searchCriteriaBuilder;

    private TaskRepository $taskRepository;

    private TaskInterfaceFactory $taskInterfaceFactory;

    private ConfigInterface $config;

    private FlagManagerInterface $flagManager;

    private ImportManager $importManager;

    private ?OutputInterface $output = null;
    private LoggerInterface $importLogger;

    public function __construct(
        ProfileRepository $profileRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        TaskRepository $taskRepository,
        TaskInterfaceFactory $taskInterfaceFactory,
        ConfigInterface $config,
        FlagManagerInterface $flagManager,
        ImportManager $importManager,
        LoggerInterface $importLogger
    ) {
        $this->profileRepository = $profileRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->taskRepository = $taskRepository;
        $this->taskInterfaceFactory = $taskInterfaceFactory;
        $this->config = $config;
        $this->flagManager = $flagManager;
        $this->importManager = $importManager;
        $this->importLogger = $importLogger;

        $this->flagManager->setFlagFileName(ImportInterface::FLAG_FILE);
    }

    /**
     * Schedule tasks according to profile settings
     *
     * @throws LocalizedException
     * @throws Exception
     * @author CreationLabs
     */
    public function scheduleTasks(): void
    {
        $now = new DateTime();
        $profiles = $this->profileRepository->getEnabled()->getItems();

        if (count($profiles) > 0) {
            foreach ($profiles as $profile) {
                $profileRunTime = $profile->getCron();

                if (CronExpression::isValidExpression($profileRunTime)) {
                    $cron = CronExpression::factory($profileRunTime);

                    // Get existing pending tasks count
                    $searchCriteria = $this->searchCriteriaBuilder
                        ->addFilter('profile_id', $profile->getProfileId(), 'eq')
                        ->addFilter('state', TaskInterface::STATE_PENDING, 'eq')
                        ->create();
                    $pendingTasks = $this->taskRepository->getList($searchCriteria)->getItems();

                    // Ensure at most 3 pending tasks
                    if (count($pendingTasks) < 3) {
                        $iteration = 0;
                        $newTasksNeeded = 3 - count($pendingTasks);
                        $scheduledTimes = array_map(static fn($task) => $task->getScheduledAt(), $pendingTasks);

                        for ($i = 0; $i < $newTasksNeeded; $i++) {
                            $nextRunDate = $cron->getNextRunDate(null, $iteration)->format('Y-m-d H:i:00');

                            // Ensure unique scheduled times
                            while (in_array($nextRunDate, $scheduledTimes)) {
                                $iteration++;
                                $nextRunDate = $cron->getNextRunDate(null, $iteration)->format('Y-m-d H:i:00');
                            }

                            try {
                                $task = $this->taskInterfaceFactory->create();
                                $task->setProfileId($profile->getProfileId());
                                $task->setScheduledAt($nextRunDate);
                                $task->setState(TaskInterface::STATE_PENDING);
                                $this->taskRepository->save($task);
                                $scheduledTimes[] = $nextRunDate; // Track the scheduled time

                            } catch (Exception $e) {
                                $this->scheduleLog("ERROR: Failed to save task! " . $e->getMessage());
                            }

                            $iteration++;
                        }
                    }
                } else {
                    $errorMsg = sprintf('ERROR: Cron format is invalid! Value: %s', $profileRunTime);
                    $this->scheduleLog($errorMsg);
                    throw new Exception($errorMsg);
                }
            }
        } else {
            $this->scheduleLog("No enabled profiles found.");
        }
    }


    /**
     * @param string $logFile
     *
     * @return void
     */
    public function scheduleLog($log): void
    {
        $logFile = BP . '/var/log/WiseXml/Schedule.log';
        $now = new DateTime();
        if (is_array($log)) {
            file_put_contents($logFile, $now->format('Y-m-d H:i') .' '. print_r($log, true) . PHP_EOL, FILE_APPEND);
        } else {
            file_put_contents($logFile, $now->format('Y-m-d H:i') .' '. $log . PHP_EOL, FILE_APPEND);
        }

    }

    /**
     * @param int $profileId
     * @param bool $isNextMinute
     * @return TaskInterface
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function scheduleNow(int $profileId, bool $isNextMinute = true): TaskInterface
    {
        $date = new DateTime();

        if ($isNextMinute) {
            $date->modify('+1 minute');
        }

        $tasks = $this->taskRepository->getScheduledAt($date)->getItems();

        if (count($tasks) > 0) {
            foreach ($tasks as $task) {
                $this->taskRepository->delete($task);
            }
        }

        $task = $this->taskInterfaceFactory->create();
        $task->setProfileId($profileId);

        if ($isNextMinute) {
            $task->setScheduledAt($date->format('Y-m-d H:i:00'));
        } else {
            $task->setScheduledAt($date->format('Y-m-d H:i:s'));
        }

        $task->setState(TaskInterface::STATE_PENDING);
        $this->taskRepository->save($task);

        return $task;
    }

    /**
     * Kill all dead running tasks
     *
     * @throws Exception
     * @author CreationLabs
     */
    public function killDeadTasks(): void
    {
        $tasks = $this->taskRepository->getRunning()->getItems();

        foreach ($tasks as $task) {
            if (
                !$this->flagManager->isFlagged()
                || $task->getPid() !== $this->flagManager->getFlagPid()
            ) {
                $this->softKillTask($task);
            }
        }
    }

    /**
     * Kill all running tasks
     *
     * @param bool $isRemoveFlag
     * @return void
     * @throws Exception
     * @author CreationLabs
     */
    public function killAllTasks(bool $isRemoveFlag = true): void
    {
        $tasks = $this->taskRepository->getRunning()->getItems();

        foreach ($tasks as $task) {
            $this->killTask($task);
        }

        if ($isRemoveFlag) {
            $this->flagManager->removeFlag();
        }
    }

    /**
     * Delete tasks that have been completed at least 10 hours ago
     *
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function cleanOldTasks(): void
    {
        if ($this->config->isTaskCleanupEnabled()) {
            $tasks = $this->taskRepository->getOld()->getItems();

            foreach ($tasks as $task) {
                $this->taskRepository->delete($task);
            }
        }
    }

    /**
     * Remove pending tasks
     *
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function cleanPendingTasks(): void
    {
        $tasks = $this->taskRepository->getPending()->getItems();

        foreach ($tasks as $task) {
            $this->taskRepository->delete($task);
        }
    }

    /**
     * @throws LocalizedException
     * @throws Exception
     * @author CreationLabs
     */
    public function runTasks(): void
    {
        $runningTasks = $this->taskRepository->getRunning()->getItems();
        $queuedTasks = $this->taskRepository->getQueued()->getItems();
        $now = new DateTime();

        if (count($queuedTasks) > 0 && count($runningTasks) > 0) {
            foreach ($queuedTasks as $queuedTask) {
                foreach ($runningTasks as $runningTask) {
                    if ($queuedTask->getProfileId() === $runningTask->getProfileId()) {
                        $this->killTask(
                            $runningTask,
                            'Task was killed because another task for this profile is scheduled to run.'
                        );

                        $this->flagManager->removeFlag();
                    } else {
                        $queuedTask->setExecutedAt($now->format('Y-m-d H:i:s'));
                        $this->skipTask($queuedTask, 'Other task is currently running. Skipping this task.');
                    }
                }

                try {
                    $this->runTask($queuedTask);
                } catch (Exception $e) {
                    $this->skipTask($queuedTask, $e->getMessage());
                }
            }
        } else {
            $firstTask = reset($queuedTasks);

            if (count($queuedTasks) > 0) {
                foreach ($queuedTasks as $queuedTask) {
                    $this->skipTask($queuedTask, 'Other task was in queue first. Skipping this task.');
                }
            }

            if ($firstTask) {
                try {
                    $this->runTask($firstTask);
                } catch (Exception $e) {
                    $this->skipTask($firstTask, $e->getMessage());
                    $this->flagManager->removeFlag();
                }
            }
        }
    }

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
    public function runTask(TaskInterface $task, bool $force = false): void
    {
        if ($force) {
            $this->killAllTasks();
        }

        $taskProfile = $this->profileRepository->get($task->getProfileId());

        $task->setExecutedAt((new DateTime())->format('Y-m-d H:i:s'))
            ->setState(TaskInterface::STATE_RUNNING);


        if (!is_object($taskProfile)) {
            throw new Exception('Could not find task profile.');
        }

        if ($this->flagManager->isFlagged()) {
            throw new Exception('Flag is present.');
        }

        $this->flagManager->createFlag();

        $task->setPid($this->flagManager->getFlagPid());
        $this->taskRepository->save($task);

        $this->importManager->setOutput($this->output)->run($task);
        $this->flagManager->removeFlag();
    }

    /**
     * Kill task process and set appropriate task state and message
     *
     * @param TaskInterface $task
     * @param string $message
     *
     * @throws Exception
     * @author CreationLabs
     */
    public function killTask(TaskInterface $task, string $message = 'Task was killed.'): void
    {
        if ($pid = $task->getPid()) {
            try {
                exec("kill -9 $pid");
                $this->softKillTask($task, $message);
            } catch (Exception $e) {
                // TODO: throw custom exception
                throw new RuntimeException(sprintf('Failed to kill task. Message: %s', $e->getMessage()));
            }

            $this->taskRepository->save($task);
        }
    }

    /**
     * Set task state to "killed" and add message
     *
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function softKillTask(TaskInterface $task, string $message = 'Task was lost. Killed.'): void
    {
        $task->setFinishedAt((new DateTime())->format('Y-m-d H:i:s'));
        $task->setState(TaskInterface::STATE_KILLED);
        $task->appendMessage($message);

        try {
            $this->taskRepository->save($task);
        } catch (LocalizedException $e) {
            // TODO: handle exception
        }

        $this->flagManager->removeFlag();
    }

    /**
     * @throws LocalizedException
     * @throws Exception
     */
    public function killTaskFromAdmin($taskId): void
    {
        $task = $this->taskRepository->get((int) $taskId);
        $this->killTask($task, 'Task was killed by admin.');
    }


    /**
     * @throws NoSuchEntityException
     * @throws LocalizedException
     * @throws FileSystemException
     */
    public function startTaskFromAdmin(int $id): void
    {
        $runningTasks = $this->taskRepository->getRunning()->getItems();

        if (count($runningTasks) > 0) {
            throw new LocalizedException(__('Another task is currently running. Cannot start new task.'));
        }

        $this->flagManager->setFlagFileName(ImportInterface::FLAG_FILE)->removeFlag();
        $this->flagManager->setFlagFileName(ImageDownloaderInterface::FLAG_FILE)->removeFlag();

        $command = sprintf('php %s/bin/magento wise:import:run %d > /dev/null 2>&1 &', BP, $id);
        exec($command);

        // Verify process exists
        $checkCommand = sprintf(
            'ps -eo pid,cmd | grep "wise:import:run %d" | grep -v grep',
            $id
        );
        exec($checkCommand, $output);

        if (!empty($output)) {
            // process is found, assume running
            preg_match('/^\s*(\d+)/', $output[0], $m);
            $pid = $m[1] ?? 'unknown';

            $this->importLogger->info(sprintf(
                'Admin started background import task #%d | PID: %s | Command: php bin/magento wise:import:run %d',
                $id,
                $pid,
                $id
            ));

            $task = $this->taskRepository->get($id);
            $task->setState('running');
            $this->taskRepository->save($task);
        } else {
            // no process found — something failed
            $this->importLogger->error(sprintf('Task %d failed to start. Command: %s', $id, $command));
            throw new LocalizedException(__('Task failed to start. Check server logs.'));
        }
    }
    /**
     * Set skipped state and message to given task
     *
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function skipTask(TaskInterface $task, string $message = 'Task was skipped.'): void
    {
        $task->setState(TaskInterface::STATE_SKIPPED);
        $task->appendMessage($message);
        $task->setFinishedAt((new DateTime())->format('Y-m-d H:i:s'));

        try {
            $this->taskRepository->save($task);
        } catch (LocalizedException $e) {
            // TODO: handle exception
        }
    }

    /**
     * Set error state and message to given task
     *
     * @param TaskInterface $task
     * @param string $message
     *
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function forceTaskError(TaskInterface $task, string $message = 'There was an error.'): void
    {
        $task->setState(TaskInterface::STATE_ERROR);
        $task->appendMessage($message);
        $task->setFinishedAt((new DateTime())->format('Y-m-d H:i:s'));
        $this->taskRepository->save($task);
    }

    /**
     * @param int $profileId
     * @return void
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function runProfileById(int $profileId): void
    {
        $task = $this->scheduleNow($profileId, false);

        $this->runTask($task, true);
    }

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
    ): TaskInterface {
        if ($statusMessage) {
            if ($messageMode === TaskManagerInterface::UPDATE_TASK_MESSAGE_MODE_APPEND) {
                $task->appendMessage($statusMessage);
            } else {
                $task->setMessage($statusMessage);
            }
        }

        if ($finish) {
            $task->setState(TaskInterface::STATE_FINISHED);
            $task->setFinishedAt((new DateTime())->format('Y-m-d H:i:s'));
        }

        $task->setProcessedAmount($processed)
            ->setImportedAmount($imported)
            ->setSkippedAmount(($processed && $imported) ? $processed - $imported : null)
            ->setDisabledAmount($disabled);

        $this->taskRepository->save($task);

        return $task;
    }

    /**
     * @param OutputInterface|null $output
     * @return TaskManagerInterface
     * @author CreationLabs
     */
    public function setOutput(?OutputInterface $output): TaskManagerInterface
    {
        $this->output = $output;

        return $this;
    }
}
