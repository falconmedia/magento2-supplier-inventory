<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\CostCrawl;

use FalconMedia\SupplierInventory\Api\CostPriceCrawlerInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlerPool;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlResult;
use FalconMedia\SupplierInventory\Model\CostCrawl\NullCostPriceCrawler;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CrawlerPoolTest extends TestCase
{
    public function testFallsBackToNullCrawler(): void
    {
        $fallback = new NullCostPriceCrawler();
        $pool = new CrawlerPool($fallback);
        $supplier = $this->createMock(SupplierInterface::class);

        $this->assertSame($fallback, $pool->get($supplier));
        $this->assertSame(CrawlResult::STATUS_SKIPPED, $pool->get($supplier)->crawl($supplier)->getStatus());
    }

    public function testFirstSupportingCrawlerWins(): void
    {
        $no = $this->createMock(CostPriceCrawlerInterface::class);
        $no->method('supports')->willReturn(false);
        $yes = $this->createMock(CostPriceCrawlerInterface::class);
        $yes->method('supports')->willReturn(true);

        $pool = new CrawlerPool(new NullCostPriceCrawler(), ['20_yes' => $yes, '10_no' => $no]);

        $this->assertSame($yes, $pool->get($this->createMock(SupplierInterface::class)));
    }

    public function testRejectsInvalidCrawler(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CrawlerPool(new NullCostPriceCrawler(), ['bad' => new \stdClass()]);
    }
}
