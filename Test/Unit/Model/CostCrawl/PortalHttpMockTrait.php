<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\CostCrawl;

use FalconMedia\SupplierInventory\Model\CostCrawl\Http\PortalTransport;
use FalconMedia\SupplierInventory\Model\CostCrawl\Http\Sleeper;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * Portal transport backed by queued Guzzle responses, recording every request and pause.
 */
trait PortalHttpMockTrait
{
    /** @var MockHandler */
    private $mockHandler;

    /** @var array[] Guzzle history entries */
    private $history = [];

    /** @var int[] Requested pauses in milliseconds */
    private $sleeps = [];

    private function transport(): PortalTransport
    {
        $this->mockHandler = new MockHandler();
        $this->history = [];
        $this->sleeps = [];
        $stack = HandlerStack::create($this->mockHandler);
        $stack->push(Middleware::history($this->history));
        $sleeper = $this->createMock(Sleeper::class);
        $sleeper->method('sleep')->willReturnCallback(function (int $milliseconds): void {
            $this->sleeps[] = $milliseconds;
        });

        return new PortalTransport(new Client(['handler' => $stack]), $sleeper);
    }

    /**
     * @param int $status
     * @param array|string $body
     * @param array $headers
     */
    private function queue(int $status, $body = '', array $headers = []): void
    {
        $this->mockHandler->append(new Response($status, $headers, is_array($body) ? json_encode($body) : $body));
    }

    private function sentRequest(int $index): RequestInterface
    {
        return $this->history[$index]['request'];
    }

    private function sentJson(int $index): array
    {
        return json_decode((string)$this->sentRequest($index)->getBody(), true);
    }
}
