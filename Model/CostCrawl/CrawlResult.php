<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl;

/**
 * Outcome of a crawl: a status plus a translatable message key with parameters.
 */
class CrawlResult
{
    public const STATUS_RUNNING = 'running';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_SKIPPED = 'skipped';
    public const STATUS_ERROR = 'error';

    /** @var string */
    private $status;

    /** @var string */
    private $messageKey;

    /** @var array */
    private $messageParams;

    /** @var array */
    private $details;

    /**
     * @param string $status
     * @param string $messageKey
     * @param array $messageParams
     * @param array $details Non-secret diagnostics such as counts and price samples
     */
    public function __construct(string $status, string $messageKey, array $messageParams = [], array $details = [])
    {
        $this->status = $status;
        $this->messageKey = $messageKey;
        $this->messageParams = $messageParams;
        $this->details = $details;
    }

    /**
     * Crawl status, one of the STATUS_* constants.
     *
     * @return string
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * Translatable message key.
     *
     * @return string
     */
    public function getMessageKey(): string
    {
        return $this->messageKey;
    }

    /**
     * Parameters for the message key.
     *
     * @return array
     */
    public function getMessageParams(): array
    {
        return $this->messageParams;
    }

    /**
     * Non-secret diagnostics for logs and CLI output.
     *
     * @return array
     */
    public function getDetails(): array
    {
        return $this->details;
    }
}
