<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl\Http;

use FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl\PortalRequestException;

/**
 * Per crawl request settings and budget: user agent, timeouts, pacing, 429 retries and a request cap.
 */
class PortalRequestPolicy
{
    /** @var string */
    private $userAgent;

    /** @var int */
    private $timeout;

    /** @var int */
    private $connectTimeout;

    /** @var int */
    private $delayMs;

    /** @var int */
    private $maxRequests;

    /** @var int */
    private $maxRetries;

    /** @var int */
    private $maxRetryAfter;

    /** @var int */
    private $requestCount = 0;

    /**
     * @param string $userAgent
     * @param int $timeout Seconds per request
     * @param int $connectTimeout Seconds
     * @param int $delayMs Pause before every request after the first
     * @param int $maxRequests Hard cap per crawl, 0 for none
     * @param int $maxRetries Retries after HTTP 429
     * @param int $maxRetryAfter Longest honoured Retry-After in seconds
     */
    public function __construct(
        string $userAgent,
        int $timeout = 60,
        int $connectTimeout = 10,
        int $delayMs = 0,
        int $maxRequests = 0,
        int $maxRetries = 3,
        int $maxRetryAfter = 120
    ) {
        $this->userAgent = $userAgent;
        $this->timeout = $timeout;
        $this->connectTimeout = $connectTimeout;
        $this->delayMs = max(0, $delayMs);
        $this->maxRequests = max(0, $maxRequests);
        $this->maxRetries = max(0, $maxRetries);
        $this->maxRetryAfter = max(0, $maxRetryAfter);
    }

    /**
     * Count one request against the cap and return the pause to take before it.
     *
     * @return int Milliseconds
     * @throws PortalRequestException When the cap is reached
     */
    public function consume(): int
    {
        if ($this->maxRequests > 0 && $this->requestCount >= $this->maxRequests) {
            throw new PortalRequestException(
                PortalRequestException::REASON_REQUEST_LIMIT,
                sprintf('Request cap of %d reached', $this->maxRequests)
            );
        }
        $this->requestCount++;

        return $this->requestCount > 1 ? $this->delayMs : 0;
    }

    /**
     * Requests sent so far.
     *
     * @return int
     */
    public function getRequestCount(): int
    {
        return $this->requestCount;
    }

    /**
     * User-Agent header value, empty for the client default.
     *
     * @return string
     */
    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    /**
     * Request timeout in seconds.
     *
     * @return int
     */
    public function getTimeout(): int
    {
        return $this->timeout;
    }

    /**
     * Connect timeout in seconds.
     *
     * @return int
     */
    public function getConnectTimeout(): int
    {
        return $this->connectTimeout;
    }

    /**
     * Retries after HTTP 429.
     *
     * @return int
     */
    public function getMaxRetries(): int
    {
        return $this->maxRetries;
    }

    /**
     * Longest honoured Retry-After in seconds.
     *
     * @return int
     */
    public function getMaxRetryAfter(): int
    {
        return $this->maxRetryAfter;
    }
}
