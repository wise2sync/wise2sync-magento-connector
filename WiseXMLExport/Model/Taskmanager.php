<?php

declare(strict_types=1);

namespace CreationLabs\WiseXMLExport\Model;

use CreationLabs\WiseXml\lib\Cron\CronExpression;
use CreationLabs\WiseXMLExport\Api\Data\TaskInterface;
use CreationLabs\WiseXMLExport\Api\Data\TaskInterfaceFactory;
use CreationLabs\WiseXMLExport\Api\ProfileRepositoryInterface as ProfileRepository;
use CreationLabs\WiseXMLExport\Api\TaskmanagerInterface;
use CreationLabs\WiseXMLExport\Api\TaskRepositoryInterface as TaskRepository;
use CreationLabs\WiseXMLExport\Logger\Logger;
use CreationLabs\WiseXMLExport\Model\Task\State\Options as TaskStateOptions;
use DateTime;
use Exception;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use RuntimeException;

/**
 * Class Taskmanager
 *
 * @author CreationLabs
 * @package CreationLabs\WiseXMLExport\Model
 */
class Taskmanager implements TaskmanagerInterface
{
    private ProfileRepository $profileRepository;

    private SearchCriteriaBuilder $searchCriteriaBuilder;

    private SortOrderBuilder $sortOrderBuilder;

    private TaskRepository $taskRepository;

    private TaskInterfaceFactory $taskInterfaceFactory;

    private TaskStateOptions $taskStateOptions;

    private Export $export;

    private Config $config;
    private Logger $logger;

    /**
     * Taskmanager constructor.
     *
     * @param ProfileRepository $profileRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param SortOrderBuilder $sortOrderBuilder
     * @param TaskRepository $taskRepository
     * @param TaskInterfaceFactory $taskInterfaceFactory
     * @param TaskStateOptions $taskStateOptions
     * @param Export $export
     * @param Config $config
     */
    public function __construct(
        ProfileRepository $profileRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        SortOrderBuilder $sortOrderBuilder,
        TaskRepository $taskRepository,
        TaskInterfaceFactory $taskInterfaceFactory,
        TaskStateOptions $taskStateOptions,
        Export $export,
        Config $config,
        Logger $logger
    ) {
        $this->profileRepository = $profileRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->sortOrderBuilder = $sortOrderBuilder;
        $this->taskRepository = $taskRepository;
        $this->taskInterfaceFactory = $taskInterfaceFactory;
        $this->taskStateOptions = $taskStateOptions;
        $this->export = $export;
        $this->config = $config;
        $this->logger = $logger;
    }

    /**
     * TODO: should be in profile repository
     * @return array
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function getEnabledProfiles(): array
    {
        $profiles = $this->profileRepository->getList($this->searchCriteriaBuilder
            ->addFilter('status', 1, 'eq')
            ->setSortOrders(
                [
                    $this->sortOrderBuilder
                        ->setField('priority')
                        ->setDirection('ASC')
                        ->create()
                ]
            )
            ->create());

        return $profiles->getItems();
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
                                $this->logger->error("ERROR: Failed to save task! " . $e->getMessage());
                            }

                            $iteration++;
                        }
                    }
                } else {
                    $errorMsg = sprintf('ERROR: Cron format is invalid! Value: %s', $profileRunTime);
                    $this->logger->error($errorMsg);
                    throw new Exception($errorMsg);
                }
            }
        } else {
            $this->logger->error("No enabled profiles found.");
        }
    }

    /**
     * Schedule task now (+1 minute)
     *
     * @param $profileId
     *
     * @return TaskInterface
     * @throws LocalizedException
     * @throws CouldNotSaveException
     * @author CreationLabs
     */
    public function scheduleNow($profileId): TaskInterface
    {
        $date = new DateTime();
        $date->modify('+1 minute');

        $tasks = $this->taskRepository->getList($this->searchCriteriaBuilder
            ->addFilter('scheduled_at', $date->format('Y-m-d H:i:00'), 'eq')
            ->create())
            ->getItems();

        if (count($tasks) > 0) {
            foreach ($tasks as $task) {
                $this->taskRepository->delete($task);
            }
        }

        $task = $this->taskInterfaceFactory->create();
        $task->setProfileId((int) $profileId);
        $task->setScheduledAt($date->format('Y-m-d H:i:00'));
        $task->setState($task::STATE_PENDING);

        return $this->taskRepository->save($task);
    }

    /**
     * Kill all dead running tasks
     * @throws Exception
     * @author CreationLabs
     */
    public function killDeadTasks(): void
    {
        $tasks = $this->getRunningTasks();

        foreach ($tasks as $task) {
            if (
                !$this->export->flag->isFlagged()
                || (int)$task->getPid() !== (int)$this->export->flag->getFlagPid()
            ) {
                $this->softKillTask($task);
            }
        }
    }

    /**
     * Kill all running tasks
     *
     * @throws Exception
     * @author CreationLabs
     */
    public function killAllTasks(): void
    {
        $tasks = $this->getRunningTasks();

        foreach ($tasks as $task) {
            $this->killTask($task);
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
            $oldTaskDate = (new DateTime())->modify('-10 hours')->format('Y-m-d H:i:s');

            $oldTasks = $this->taskRepository->getList(
                $this->searchCriteriaBuilder
                    ->addFilter('scheduled_at', $oldTaskDate, 'lt')->create()
                    ->setSortOrders(
                        [
                            $this->sortOrderBuilder
                                ->setField('scheduled_at')
                                ->setDirection('DESC')
                                ->create()
                        ]
                    )
            )->getItems();

            if (count($oldTasks) > 0) {
                foreach ($oldTasks as $oldTask) {
                    $this->taskRepository->delete($oldTask);
                }
            }
        }
    }

    /**
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function cleanPendingTasks(): void
    {
        $tasks = $this->getPendingTasks();

        foreach ($tasks as $task) {
            $this->taskRepository->delete($task);
        }
    }


    /**
     * @return array
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function getRunningTasks(): array
    {
        return $this->taskRepository->getList(
            $this->searchCriteriaBuilder
                ->addFilter(
                    'state',
                    $this->taskStateOptions->getRunningStates(),
                    'in'
                )
            ->create()
        )->getItems();
    }

    /**
     * @return array
     * @throws LocalizedException
     * @author CreationLabs
     */
    public function getPendingTasks(): array
    {
        return $this->taskRepository->getList(
            $this->searchCriteriaBuilder
                ->addFilter(
                    'state',
                    TaskInterface::STATE_PENDING,
                    'eq'
                )
                ->create()
        )->getItems();
    }

    /**
     * @throws LocalizedException
     * @throws Exception
     * @author CreationLabs
     */
    public function runTasks(): void
    {
        $runningTasks = $this->getRunningTasks();
        $now          = (new DateTime())->format('Y-m-d H:i:s');
        $pendingTasks = $this->taskRepository->getList(
            $this->searchCriteriaBuilder
                ->addFilter(
                    'state',
                    TaskInterface::STATE_PENDING,
                    'eq'
                )
                ->addFilter(
                    'scheduled_at',
                    $now,
                    'lteq'
                )
                ->setSortOrders(
                    [
                        $this->sortOrderBuilder
                            ->setField('scheduled_at')
                            ->setDirection('DESC')
                            ->create()
                    ]
                )
                ->create()
        )->getItems();

        if (count($pendingTasks) > 0 && count($runningTasks) > 0) {
            foreach ($pendingTasks as $pendingTask) {
                foreach ($runningTasks as $runningTask) {
                    if ($pendingTask->getProfileId() == $runningTask->getProfileId()) {
                        $this->killTask(
                            $runningTask,
                            'Task was killed because another task for this profile is scheduled to run.'
                        );

                        $this->export->unflag();
                    } else {
                        $pendingTask->setExecutedAt($now);
                        $this->skipTask($pendingTask, 'Other task is currently running. Skipping this task.');
                    }
                }

                try {
                    $this->runTask($pendingTask);
                } catch (Exception $e) {
                    $this->skipTask($pendingTask, $e->getMessage());
                }
            }
        } else {
            $firstTask = reset($pendingTasks);

            if (count($pendingTasks) > 0) {
                foreach ($pendingTasks as $pendingTask) {
                    $this->skipTask($pendingTask, 'Other task was in queue first. Skipping this task.');
                }
            }

            if ($firstTask) {
                try {
                    $this->runTask($firstTask);
                } catch (Exception $e) {
                    $this->skipTask($firstTask, $e->getMessage());
                    $this->export->unflag();
                }
            }
        }

    }

    /**
     * Run given task
     *
     * @param $task
     *
     * @throws LocalizedException
     * @throws Exception
     * @author CreationLabs
     */
    public function runTask(TaskInterface $task): void
    {
        $taskProfile = $this->profileRepository->get($task->getProfileId());

        $task->setExecutedAt((new DateTime())->format('Y-m-d H:i:s'));
        $this->taskRepository->save($task);

        if (!is_object($taskProfile)) {
            throw new Exception('Could not find task profile.');
        }

        if ($this->export->flag->isFlagged()) {
            throw new Exception('Flag is present.');
        }

        $this->export->flag->createFlag();
        $this->export->run($task);
        $this->export->flag->removeFlag();
    }

    /**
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
                throw new RuntimeException(new Phrase(sprintf('Failed to kill task. Message: %s', $e->getMessage())));
            }

            $this->taskRepository->save($task);
        }
    }

    /**
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function softKillTask(TaskInterface $task, string $message = 'Task was lost. Killed.'): void
    {
        $task->setFinishedAt((new DateTime())->format('Y-m-d H:i:s'));
        $task->setState($task::STATE_KILLED);

        $task->setMessage($this->appendMessage($task->getMessage(), $message));

        $this->taskRepository->save($task);

        $this->export->flag->removeFlag();
    }

    /**
     * Set skipped state and message to given task
     *
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function skipTask(TaskInterface $task, $message = 'Task was skipped.'): void
    {
        $task->setState($task::STATE_SKIPPED);
        $task->setMessage($this->appendMessage($task->getMessage(), $message));
        $task->setFinishedAt((new DateTime())->format('Y-m-d H:i:s'));
        $this->taskRepository->save($task);
    }

    /**
     * Set error state and message to given task
     *
     * @param TaskInterface $task
     * @param string $message
     *
     * @author CreationLabs
     */
    public function forceTaskError(TaskInterface $task, $message = 'There was an error.'): void
    {
        $task->setState($task::STATE_ERROR);
        $task->setMessage($this->appendMessage($task->getMessage(), $message));
        $task->setFinishedAt((new DateTime())->format('Y-m-d H:i:s'));
        $this->taskRepository->save($task);
    }

    /**
     * @param string|null $message
     * @param string $append
     *
     * @return string
     * @author CreationLabs
     */
    private function appendMessage(?string $message, string $append): string
    {
        if (!$message) {
            return $append;
        }

        return implode(' || ', [$message, $append]);
    }
}
