<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl;

use RuntimeException;
use Throwable;

/**
 * Failed portal GraphQL request; the reason is safe to show, the message is for the log only.
 */
class PortalRequestException extends RuntimeException
{
    public const REASON_TRANSPORT = 'transport';
    public const REASON_HTTP = 'http';
    public const REASON_INVALID_JSON = 'invalid-json';
    public const REASON_GRAPHQL = 'graphql';
    public const REASON_REQUEST_LIMIT = 'request-limit';
    public const REASON_LOGIN_FORM = 'login-form';
    public const REASON_CAPTCHA = 'captcha';
    public const REASON_LOGIN = 'login-rejected';
    public const REASON_SESSION = 'session-lost';
    public const REASON_CURRENCY = 'currency';

    /** @var string */
    private $reason;

    /** @var int */
    private $httpStatus;

    /**
     * @param string $reason One of the REASON_* constants
     * @param string $message
     * @param int $httpStatus
     * @param Throwable|null $previous
     */
    public function __construct(string $reason, string $message, int $httpStatus = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->reason = $reason;
        $this->httpStatus = $httpStatus;
    }

    /**
     * Failure reason, one of the REASON_* constants.
     *
     * @return string
     */
    public function getReason(): string
    {
        return $this->reason;
    }

    /**
     * HTTP status of the response, 0 when there was none.
     *
     * @return int
     */
    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * Short reason for an admin message, for example "http 429" or "graphql".
     *
     * @return string
     */
    public function getSafeReason(): string
    {
        return $this->httpStatus > 0 && $this->reason === self::REASON_HTTP
            ? $this->reason . ' ' . $this->httpStatus
            : $this->reason;
    }
}
