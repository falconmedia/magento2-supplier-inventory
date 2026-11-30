<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl\Http;

use FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl\PortalRequestException;
use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Sends portal requests without following redirects, with pacing, a request cap and HTTP 429 back-off.
 */
class PortalTransport
{
    private const HTTP_TOO_MANY_REQUESTS = 429;
    private const BACKOFF_BASE_SECONDS = 5;

    /** @var Client */
    private $client;

    /** @var Sleeper */
    private $sleeper;

    /**
     * @param Client $client
     * @param Sleeper $sleeper
     */
    public function __construct(Client $client, Sleeper $sleeper)
    {
        $this->client = $client;
        $this->sleeper = $sleeper;
    }

    /**
     * Send a request; any status except 429 is returned to the caller.
     *
     * @param string $method
     * @param string $url
     * @param array $options Guzzle request options such as headers, cookies, form_params or body
     * @param PortalRequestPolicy $policy
     *
     * @return ResponseInterface
     * @throws PortalRequestException On transport errors, the request cap or persistent HTTP 429
     */
    public function request(string $method, string $url, array $options, PortalRequestPolicy $policy): ResponseInterface
    {
        $headers = (array)($options['headers'] ?? []);
        if ($policy->getUserAgent() !== '') {
            $headers['User-Agent'] = $policy->getUserAgent();
        }
        $options['headers'] = $headers;
        $options['timeout'] = $policy->getTimeout();
        $options['connect_timeout'] = $policy->getConnectTimeout();
        $options['allow_redirects'] = false;
        $options['http_errors'] = false;

        $attempt = 0;
        while (true) {
            $this->sleeper->sleep($policy->consume());
            try {
                $response = $this->client->request($method, $url, $options);
            } catch (Throwable $e) {
                throw new PortalRequestException(PortalRequestException::REASON_TRANSPORT, get_class($e), 0, $e);
            }
            if ($response->getStatusCode() !== self::HTTP_TOO_MANY_REQUESTS) {
                return $response;
            }
            if ($attempt >= $policy->getMaxRetries()) {
                throw new PortalRequestException(
                    PortalRequestException::REASON_HTTP,
                    'HTTP status 429 after ' . $attempt . ' retries',
                    self::HTTP_TOO_MANY_REQUESTS
                );
            }
            $attempt++;
            $this->sleeper->sleep(1000 * $this->retryDelay($response, $attempt, $policy->getMaxRetryAfter()));
        }
    }

    /**
     * Seconds to wait: Retry-After in seconds or as HTTP date, else exponential back-off, capped.
     *
     * @param ResponseInterface $response
     * @param int $attempt
     * @param int $cap
     *
     * @return int
     */
    private function retryDelay(ResponseInterface $response, int $attempt, int $cap): int
    {
        $header = trim($response->getHeaderLine('Retry-After'));
        if ($header !== '' && ctype_digit($header)) {
            $seconds = (int)$header;
        } elseif ($header !== '' && ($time = strtotime($header)) !== false) {
            $seconds = $time - time();
        } else {
            $seconds = self::BACKOFF_BASE_SECONDS * (2 ** ($attempt - 1));
        }

        return max(1, min($cap, $seconds));
    }
}
