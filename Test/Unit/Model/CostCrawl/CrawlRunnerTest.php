<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\CostCrawl;

use FalconMedia\SupplierInventory\Api\CostPriceCrawlerInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\SupplierRepositoryInterface;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlerPool;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlResult;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlRunner;
use FalconMedia\SupplierInventory\Model\CostCrawl\NullCostPriceCrawler;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier as SupplierResource;
use FalconMedia\SupplierInventory\Model\Supplier\PortalCredentials;
use Magento\Framework\Lock\LockManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class CrawlRunnerTest extends TestCase
{
    /** @var array */
    private $states = [];

    /** @var LockManagerInterface|\PHPUnit\Framework\MockObject\MockObject */
    private $lockManager;

    /** @var SupplierResource|\PHPUnit\Framework\MockObject\MockObject */
    private $resource;

    /** @var array */
    private $logged = [];

    protected function setUp(): void
    {
        $this->states = [];
        $this->logged = [];
        $this->lockManager = $this->createMock(LockManagerInterface::class);
        $this->resource = $this->createMock(SupplierResource::class);
        $this->resource->method('updateCostCrawlState')->willReturnCallback(
            function (int $id, array $state): void {
                $this->states[] = [$id, $state];
            }
        );
    }

    private function runner(
        CostPriceCrawlerInterface $crawler,
        string $username = 'shopuser',
        string $password = 's3cret'
    ): CrawlRunner {
        $repository = $this->createMock(SupplierRepositoryInterface::class);
        $supplier = $this->createMock(SupplierInterface::class);
        $supplier->method('getSupplierPortalUsername')->willReturn($username);
        $supplier->method('getSupplierPortalUrl')->willReturn('https://portal.example.com/b2b');
        $repository->method('get')->willReturn($supplier);
        $crawler->method('supports')->willReturn(true);
        $credentials = $this->createMock(PortalCredentials::class);
        $credentials->method('getPassword')->willReturn($password);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('error')->willReturnCallback(function (string $message, array $context): void {
            $this->logged[] = $context;
        });

        return new CrawlRunner(
            $repository,
            $this->resource,
            new CrawlerPool(new NullCostPriceCrawler(), ['crawler' => $crawler]),
            $this->lockManager,
            $logger,
            $credentials
        );
    }

    public function testStoresResultAndReleasesLock(): void
    {
        $crawler = $this->createMock(CostPriceCrawlerInterface::class);
        $crawler->method('crawl')->willReturn(new CrawlResult(CrawlResult::STATUS_SUCCESS, 'Updated %1 prices.', [4]));
        $this->lockManager->method('lock')->willReturn(true);
        $this->lockManager->expects($this->once())->method('unlock');

        $result = $this->runner($crawler)->run(7);

        $this->assertSame(CrawlResult::STATUS_SUCCESS, $result->getStatus());
        $this->assertCount(2, $this->states);
        $this->assertSame(7, $this->states[0][0]);
        $this->assertSame(0, $this->states[0][1]['cost_crawl_run_requested']);
        $this->assertSame(CrawlResult::STATUS_RUNNING, $this->states[0][1]['cost_crawl_last_status']);
        $this->assertSame(
            ['cost_crawl_last_status' => 'success', 'cost_crawl_last_message' => 'Updated 4 prices.'],
            $this->states[1][1]
        );
    }

    public function testCrawlerExceptionBecomesErrorStatus(): void
    {
        $crawler = $this->createMock(CostPriceCrawlerInterface::class);
        $crawler->method('crawl')->willThrowException(new RuntimeException(
            'Login as shopuser with s3cret failed at https://portal.example.com/b2b and https://u:p@other.example.com/x'
        ));
        $this->lockManager->method('lock')->willReturn(true);
        $this->lockManager->expects($this->once())->method('unlock');

        $result = $this->runner($crawler)->run(7);

        $this->assertSame(CrawlResult::STATUS_ERROR, $result->getStatus());
        $this->assertSame('Crawl failed (RuntimeException).', $this->states[1][1]['cost_crawl_last_message']);
        $this->assertCount(1, $this->logged);
        $this->assertArrayNotHasKey('exception', $this->logged[0]);
        $this->assertSame(RuntimeException::class, $this->logged[0]['exception_class']);
        $this->assertSame(
            'Login as *** with *** failed at *** and https://***@other.example.com/x',
            $this->logged[0]['message']
        );
    }

    public function testSkipsWhenLocked(): void
    {
        $crawler = $this->createMock(CostPriceCrawlerInterface::class);
        $crawler->expects($this->never())->method('crawl');
        $this->lockManager->method('lock')->willReturn(false);
        $this->lockManager->expects($this->never())->method('unlock');

        $this->assertNull($this->runner($crawler)->run(7));
        $this->assertSame([], $this->states);
    }

    public function testMaskCoversUrlEncodedCredentials(): void
    {
        $crawler = $this->createMock(CostPriceCrawlerInterface::class);
        $crawler->method('crawl')->willThrowException(new RuntimeException(
            'POST user=shop%40example.com&pass=p%2Bw+d%26 raw p%2Bw%20d%26 plain p+w d&'
        ));
        $this->lockManager->method('lock')->willReturn(true);

        $this->runner($crawler, 'shop@example.com', 'p+w d&')->run(7);

        $this->assertSame('POST user=***&pass=*** raw *** plain ***', $this->logged[0]['message']);
    }
}
