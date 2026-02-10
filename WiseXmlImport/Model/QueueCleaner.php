<?php

namespace CreationLabs\WiseXmlImport\Model;

use CreationLabs\WiseXmlImport\Model\Import\ImportHelper;
use Magento\Framework\App\ResourceConnection;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use DateTime;

class QueueCleaner
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ImportHelper $importHelper,
    ) {
    }

    /**
     * Cleans failed download image messages from the queue.
     *
     * Deletes all messages with status = 4 (failure) for topic 'wisexmlimport.downloadimages'
     * in batches, up to the given deletion limit.
     *
     * @param int $deletionLimit Max number of messages to delete. 0 means no limit.
     * @param int $batchSize     number of messages to process per batch
     *
     * @return int total number of deleted messages
     */
    public function cleanFailedDownloadImageMessages(int $deletionLimit = 0, int $batchSize = 5000): int
    {
        return $this->deleteMessages(['status' => 4], $deletionLimit, $batchSize);
    }

    /**
     * Cleans old download image messages created before the given date.
     *
     * If no date is provided, it defaults to messages older than 3 days from now.
     *
     * @param int    $deletionLimit Max number of messages to delete. 0 means no limit.
     * @param string $olderThan     Optional date string (e.g., '2024-01-01'). If empty, defaults to 3 days ago.
     * @param int    $batchSize     number of messages to process per batch
     *
     * @return int total number of deleted messages
     */
    public function cleanOldDownloadImageMessages(int $deletionLimit = 0, ?string $olderThan = null, int $batchSize = 5000): int
    {
        if (empty($olderThan)) {
            $olderThan = (new \DateTime())->modify('-3 days')->format('Y-m-d H:i:s');
        } else {
            $date = \DateTime::createFromFormat('Y-m-d H:i:s', $olderThan);
            if (!$date || $date->format('Y-m-d H:i:s') !== $olderThan) {
                throw new \InvalidArgumentException("Invalid date format for 'olderThan'. Expected format: Y-m-d H:i:s");
            }
        }

        return $this->deleteMessages(['olderThan' => $olderThan], $deletionLimit, $batchSize);
    }

    /**
     * Retrieves a batch of message IDs to delete based on filters.
     *
     * @param array $filters   Supported keys:
     *                         - 'status' (int): Filter by queue_message_status.status.
     *                         - 'olderThan' (string): Filter by queue_message.created_at.
     * @param int   $batchSize maximum number of message IDs to return
     *
     * @return array list of message IDs
     */
    public function getMessagesToDelete(array $filters = [], int $batchSize = 5000): array
    {
        $connection = $this->resource->getConnection();
        $messageTable = $this->resource->getTableName('queue_message');
        $statusTable = $this->resource->getTableName('queue_message_status');

        $select = $connection->select()
            ->from(['qms' => $statusTable], ['qms.message_id'])
            ->join(['qm' => $messageTable], 'qms.message_id = qm.id', [])
            ->where('qm.topic_name = ?', 'wisexmlimport.downloadimages')
        ;

        if (isset($filters['status']) && is_numeric($filters['status'])) {
            $select->where('qms.status = ?', (int) $filters['status']);
        }

        if (isset($filters['olderThan']) && !empty($filters['olderThan'])) {
            $select->where('qms.updated_at < ?', $filters['olderThan']);
        }

        $select->limit($batchSize);

        return $connection->fetchCol($select);
    }

    /**
     * Deletes messages and their statuses from the queue in batches.
     *
     * @param array $filters       filters passed to getMessagesToDelete()
     * @param int   $deletionLimit Maximum number of messages to delete. 0 = unlimited.
     * @param int   $batchSize     number of messages to delete per batch
     *
     * @return int total number of deleted messages
     */
    public function deleteMessages(array $filters = [], int $deletionLimit = 0, int $batchSize = 5000): int
    {
        $this->importHelper->outputAll('Cleaning queue messages with filters: ' . json_encode($filters), 'info');
        $connection = $this->resource->getConnection();
        $messageTable = $this->resource->getTableName('queue_message');
        $statusTable = $this->resource->getTableName('queue_message_status');
        $logger = $this->cleanerLogger();

        $totalDeleted = 0;
        $totalDeletedStatuses = 0;

        do {
            $messageIds = $this->getMessagesToDelete($filters, $batchSize);

            if (empty($messageIds)) {
                break;
            }

            $totalDeletedStatuses += $connection->delete($statusTable, ['message_id IN (?)' => $messageIds]);
            $totalDeleted += $connection->delete($messageTable, ['id IN (?)' => $messageIds]);

            $logger->info(sprintf(
                'Deleted %s messages and %s statuses.',
                number_format($totalDeleted),
                number_format($totalDeletedStatuses)
            ));

            if ($this->hasReachedCleanLimit($deletionLimit, $totalDeleted)) {
                return $totalDeleted;
            }

        } while (!empty($messageIds));

        return $totalDeleted;
    }

    /**
     * Creates and returns a logger for queue cleaning operations.
     *
     * Log files are saved under /var/log/WiseXml/Import/Import/ with a daily file name.
     */
    private function cleanerLogger(): Logger
    {
        $customLogger = new Logger('queue_cleaner');
        $path = sprintf('/var/log/WiseXml/Import/Import/%s.log', (new DateTime())->format('Y-m-d'));
        $customLogger->pushHandler(new StreamHandler(BP . $path, Logger::INFO));
        return $customLogger;
    }

    /**
     * Checks if the configured deletion limit has been reached.
     *
     * @param int $limit        maximum number of deletions allowed
     * @param int $totalDeleted current total number of deleted messages
     *
     * @return bool true if limit is reached, false otherwise
     */
    private function hasReachedCleanLimit(int $limit, int $totalDeleted): bool
    {
        return $limit !== 0 && $totalDeleted >= $limit;
    }
}
