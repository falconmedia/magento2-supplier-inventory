<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\CostCrawl\Http;

use FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl\PortalRequestException;
use FalconMedia\SupplierInventory\Model\CostCrawl\Http\PortalRequestPolicy;
use FalconMedia\SupplierInventory\Test\Unit\Model\CostCrawl\PortalHttpMockTrait;
use PHPUnit\Framework\TestCase;

class PortalTransportTest extends TestCase
{
    use PortalHttpMockTrait;

    public function testSendsUserAgentAndPacesRequests(): void
    {
        $transport = $this->transport();
        $this->queue(200, 'a');
        $this->queue(302, '', ['Location' => 'https://portal.example.com/x']);
        $policy = new PortalRequestPolicy('TestAgent/1.0', 60, 10, 750);

        $transport->request('GET', 'https://portal.example.com/a', [], $policy);
        $response = $transport->request('GET', 'https://portal.example.com/b', [], $policy);

        self::assertSame(302, $response->getStatusCode(), 'Redirects are not followed');
        self::assertSame('TestAgent/1.0', $this->sentRequest(0)->getHeaderLine('User-Agent'));
        self::assertSame([0, 750], $this->sleeps);
        self::assertSame(2, $policy->getRequestCount());
    }

    public function testRetriesAfter429HonouringCappedRetryAfter(): void
    {
        $transport = $this->transport();
        $this->queue(429, '', ['Retry-After' => '30']);
        $this->queue(429, '', ['Retry-After' => '600']);
        $this->queue(429);
        $this->queue(200, 'ok');

        $response = $transport->request('GET', 'https://portal.example.com/', [], new PortalRequestPolicy('UA'));

        self::assertSame('ok', (string)$response->getBody());
        // Pause before each request is 0 (no delay configured); retry waits are 30s, capped 120s, back-off 20s.
        self::assertSame([0, 30000, 0, 120000, 0, 20000, 0], $this->sleeps);
    }

    public function testStopsWithHttp429AfterThreeRetries(): void
    {
        $transport = $this->transport();
        for ($i = 0; $i < 4; $i++) {
            $this->queue(429, '', ['Retry-After' => '1']);
        }

        try {
            $transport->request('GET', 'https://portal.example.com/', [], new PortalRequestPolicy('UA'));
            self::fail('Expected an exception');
        } catch (PortalRequestException $e) {
            self::assertSame('http 429', $e->getSafeReason());
        }
        self::assertCount(4, $this->history);
    }

    public function testRequestCap(): void
    {
        $transport = $this->transport();
        $this->queue(200);
        $policy = new PortalRequestPolicy('UA', 60, 10, 0, 1);
        $transport->request('GET', 'https://portal.example.com/', [], $policy);

        $this->expectException(PortalRequestException::class);
        $transport->request('GET', 'https://portal.example.com/', [], $policy);
    }
}
