<?php

namespace CreationLabs\WiseXml\Api;

interface FlagManagerInterface
{
    /**
     * Set the flag file name
     *
     * @param $flagFileName
     * @return FlagManagerInterface
     * @author CreationLabs
     */
    public function setFlagFileName($flagFileName): FlagManagerInterface;

    /**
     * Create flag file
     *
     * @author CreationLabs
     */
    public function createFlag(): void;

    /**
     * Delete flag file
     *
     * @author CreationLabs
     */
    public function removeFlag(): void;


    /**
     * Get PID from flag file
     *
     * @return int|null
     * @author CreationLabs
     */
    public function getFlagPid(): ?int;

    /**
     * Check if fagged
     *
     * @return bool
     * @author CreationLabs
     */
    public function isFlagged(): bool;
}
