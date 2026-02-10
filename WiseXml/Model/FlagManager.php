<?php

namespace CreationLabs\WiseXml\Model;

use CreationLabs\WiseXml\Api\FlagManagerInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Filesystem\DirectoryList;

class FlagManager extends DataObject implements FlagManagerInterface
{
    private DirectoryList $directoryList;

    private string $flagFileLocation;

    private string $flagFile;

    public function __construct(DirectoryList $directoryList)
    {
        $this->directoryList = $directoryList;
        $this->flagFileLocation = $this->directoryList->getPath('var');
        $this->flagFile = $this->flagFileLocation . DIRECTORY_SEPARATOR . 'wisexml_import.flag';

        parent::__construct();
    }

    /**
     * Set the flag file name
     *
     * @param $flagFileName
     * @return FlagManagerInterface
     * @author CreationLabs
     */
    public function setFlagFileName($flagFileName): FlagManagerInterface
    {
        $this->flagFile = $this->flagFileLocation . DIRECTORY_SEPARATOR . $flagFileName;

        return $this;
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
     * @return int|null
     * @author CreationLabs
     */
    public function getFlagPid(): ?int
    {
        if ($this->isFlagged()) {
            $file_name = $this->flagFile;
            $file = fopen($file_name, 'r');
            $pid  = fread($file, filesize($file_name)) ?? '';
            fclose($file);

            return $pid;
        }

        return null;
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
