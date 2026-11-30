<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Console\Command;

use FalconMedia\SupplierInventory\Api\CostPriceCrawlerInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\DryRunCostPriceCrawlerInterface;
use FalconMedia\SupplierInventory\Api\SupplierRepositoryInterface;
use FalconMedia\SupplierInventory\Console\Command\CostCrawl;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlerPool;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlResult;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlRunner;
use FalconMedia\SupplierInventory\Model\CostCrawl\NullCostPriceCrawler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

class CostCrawlTest extends TestCase
{
    public function testDryRunUsesCrawlerWithoutRunner(): void
    {
        $crawler = $this->createMock(DryRunCostPriceCrawlerInterface::class);
        $crawler->method('supports')->willReturn(true);
        $crawler->expects(self::never())->method('crawl');
        $crawler->expects(self::once())->method('crawlDryRun')->willReturn(new CrawlResult(
            CrawlResult::STATUS_SUCCESS,
            'Dry run: %1 matched',
            [3],
            ['matched' => 3, 'dry_run' => true, 'samples' => [['sku' => 'A-1', 'current' => null, 'portal' => 1.5]]]
        ));
        $runner = $this->createMock(CrawlRunner::class);
        $runner->expects(self::never())->method('run');

        $tester = new CommandTester($this->command($runner, $crawler));
        $exit = $tester->execute(['supplier_id' => '2', '--dry-run' => true]);

        self::assertSame(0, $exit);
        $display = $tester->getDisplay();
        self::assertStringContainsString('success: Dry run: 3 matched', $display);
        self::assertStringContainsString('dry_run: yes', $display);
        self::assertStringContainsString('sample A-1: current -, portal 1.5000', $display);
    }

    public function testDryRunRefusedForCrawlerWithoutSupport(): void
    {
        $crawler = $this->createMock(CostPriceCrawlerInterface::class);
        $crawler->method('supports')->willReturn(true);
        $crawler->expects(self::never())->method('crawl');

        $tester = new CommandTester($this->command($this->createMock(CrawlRunner::class), $crawler));

        self::assertSame(1, $tester->execute(['supplier_id' => '2', '--dry-run' => true]));
    }

    public function testRealRunGoesThroughRunner(): void
    {
        $runner = $this->createMock(CrawlRunner::class);
        $runner->expects(self::once())->method('run')->with(2)
            ->willReturn(new CrawlResult(CrawlResult::STATUS_ERROR, 'Crawl failed (%1).', ['X']));

        $tester = new CommandTester($this->command($runner, $this->createMock(CostPriceCrawlerInterface::class)));

        self::assertSame(1, $tester->execute(['supplier_id' => '2']));
        self::assertStringContainsString('error: Crawl failed (X).', $tester->getDisplay());
    }

    private function command(CrawlRunner $runner, CostPriceCrawlerInterface $crawler): CostCrawl
    {
        $repository = $this->createMock(SupplierRepositoryInterface::class);
        $repository->method('get')->willReturn($this->createMock(SupplierInterface::class));

        return new CostCrawl(
            $runner,
            new CrawlerPool(new NullCostPriceCrawler(), ['crawler' => $crawler]),
            $repository
        );
    }
}
