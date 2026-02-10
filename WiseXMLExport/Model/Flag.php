<?php

namespace CreationLabs\WiseXMLExport\Model;

use Magento\Framework\DataObject;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem\DirectoryList;

class Flag extends DataObject
{
    /**
     * @var DirectoryList
     */
    private $directoryList;

    /**
     * @var string
     */
    private $flagFileLocation;

    /**
     * @var string
     */
    private $flagFile;

    /**
     * constructor
     *
     * @param DirectoryList $directoryList
     *
     * @throws FileSystemException
     * @author CreationLabs
     */
    public function __construct(DirectoryList $directoryList)
    {
        $this->directoryList    = $directoryList;
        $this->flagFileLocation = $this->directoryList->getPath('var');
        $this->flagFile         = $this->flagFileLocation . DIRECTORY_SEPARATOR . 'wisexml_export.flag';
        parent::__construct();
    }

    /**
     * Set the flag file name
     *
     * @param $flagFileName
     * @author CreationLabs
     */
    public function setFlagFileName($flagFileName): void
    {
        $this->flagFile = $this->flagFileLocation . DIRECTORY_SEPARATOR . $flagFileName;
    }

    /**
     * Create flag file
     *
     * @author CreationLabs
     */
    public function createFlag(): void
    {
        // create flag file
        if (!$this->isFlagged()) {
            $file_name = $this->flagFile;
            $file = fopen($file_name, 'w');
            fwrite($file, getmypid());
            fclose($file);
        }
    }

    /**
     * Delete flag file
     *
     * @author CreationLabs
     */
    public function removeFlag(): void
    {
        if ($this->isFlagged()) {
            unlink($this->flagFile);
        }
    }


    /**
     * Get PID from flag file
     *
     * @return string
     * @author CreationLabs
     */
    public function getFlagPid(): string
    {
        if ($this->isFlagged()) {
            $file_name = $this->flagFile;
            $file = fopen($file_name, 'r');
            $pid  = fread($file, filesize($file_name)) ?? '';
            fclose($file);

            return $pid;
        }

        return '';
    }

    /**
     * Check if fagged
     *
     * @return bool
     * @author CreationLabs
     */
    public function isFlagged(): bool
    {
        return file_exists($this->flagFile);
    }
}
