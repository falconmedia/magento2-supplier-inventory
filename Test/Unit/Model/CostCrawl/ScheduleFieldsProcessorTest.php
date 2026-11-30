<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\CostCrawl;

use FalconMedia\SupplierInventory\Model\CostCrawl\ScheduleExpression;
use FalconMedia\SupplierInventory\Model\CostCrawl\ScheduleFieldsProcessor;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ScheduleFieldsProcessorTest extends TestCase
{
    /** @var ScheduleFieldsProcessor */
    private $processor;

    protected function setUp(): void
    {
        $this->processor = new ScheduleFieldsProcessor(new ScheduleExpression());
    }

    public function testBuildsExpressionAndDropsStateFields(): void
    {
        $result = $this->processor->process([
            'supplier_name' => 'A',
            'cost_crawl_enabled' => '1',
            'cost_crawl_frequency' => 'weekly',
            'cost_crawl_time' => '22:15',
            'cost_crawl_last_status' => 'success',
            'cost_crawl_last_run_at' => '2026-01-01 00:00:00',
            'cost_crawl_run_requested' => '1',
        ]);

        $this->assertSame(
            ['supplier_name' => 'A', 'cost_crawl_enabled' => 1, 'cost_crawl_cron_expr' => '15 22 * * 1'],
            $result
        );
    }

    public function testDisabledWithoutTimeClearsExpression(): void
    {
        $result = $this->processor->process(['cost_crawl_enabled' => '0', 'cost_crawl_time' => '']);

        $this->assertSame(0, $result['cost_crawl_enabled']);
        $this->assertNull($result['cost_crawl_cron_expr']);
    }

    public function testEnabledWithoutTimeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->processor->process(['cost_crawl_enabled' => '1', 'cost_crawl_time' => '']);
    }

    public function testToFormData(): void
    {
        $form = $this->processor->toFormData([
            'supplier_id' => '3',
            'cost_crawl_enabled' => '1',
            'cost_crawl_cron_expr' => '0 4 1 * *',
            'cost_crawl_last_message' => 'x',
        ]);

        $this->assertSame('1', $form['cost_crawl_enabled']);
        $this->assertSame('monthly', $form['cost_crawl_frequency']);
        $this->assertSame('04:00', $form['cost_crawl_time']);
        $this->assertArrayNotHasKey('cost_crawl_cron_expr', $form);
        $this->assertArrayNotHasKey('cost_crawl_last_message', $form);
    }
}
