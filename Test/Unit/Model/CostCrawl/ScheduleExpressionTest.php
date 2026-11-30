<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\CostCrawl;

use DateTimeImmutable;
use DateTimeZone;
use FalconMedia\SupplierInventory\Model\CostCrawl\ScheduleExpression;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ScheduleExpressionTest extends TestCase
{
    /** @var ScheduleExpression */
    private $schedule;

    protected function setUp(): void
    {
        $this->schedule = new ScheduleExpression();
    }

    private function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time, new DateTimeZone('Europe/Amsterdam'));
    }

    public function testBuildsExpressions(): void
    {
        $this->assertSame('30 3 * * *', $this->schedule->build('daily', '03:30'));
        $this->assertSame('0 22 * * 1', $this->schedule->build('weekly', '22:00'));
        $this->assertSame('5 7 1 * *', $this->schedule->build('monthly', '7:05'));
    }

    public function testRejectsInvalidTime(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cost-crawl.invalid-time');
        $this->schedule->build('daily', '24:00');
    }

    public function testRejectsInvalidFrequency(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cost-crawl.invalid-frequency');
        $this->schedule->build('hourly', '03:00');
    }

    public function testParseRoundTrip(): void
    {
        $parsed = $this->schedule->parse('5 7 1 * *');
        $this->assertSame('monthly', $parsed['frequency']);
        $this->assertSame('07:05', $parsed['time']);
        $this->assertNull($this->schedule->parse('*/5 * * * *'));
        $this->assertNull($this->schedule->parse(null));
    }

    public function testPreviousRunDaily(): void
    {
        $this->assertSame(
            '2026-10-29 03:30',
            $this->schedule->previousRun('30 3 * * *', $this->at('2026-10-29 10:00'))->format('Y-m-d H:i')
        );
        $this->assertSame(
            '2026-10-28 03:30',
            $this->schedule->previousRun('30 3 * * *', $this->at('2026-10-29 03:29'))->format('Y-m-d H:i')
        );
    }

    public function testPreviousRunWeekly(): void
    {
        // 2026-10-29 is a Thursday; the previous Monday is 2026-10-26.
        $this->assertSame(
            '2026-10-26 22:00',
            $this->schedule->previousRun('0 22 * * 1', $this->at('2026-10-29 10:00'))->format('Y-m-d H:i')
        );
        $this->assertSame(
            '2026-10-19 22:00',
            $this->schedule->previousRun('0 22 * * 1', $this->at('2026-10-26 21:59'))->format('Y-m-d H:i')
        );
    }

    public function testPreviousRunMonthlyAcrossYear(): void
    {
        $this->assertSame(
            '2025-12-01 03:00',
            $this->schedule->previousRun('0 3 1 * *', $this->at('2026-01-01 02:00'))->format('Y-m-d H:i')
        );
    }

    public function testIsDue(): void
    {
        $now = $this->at('2026-10-29 03:31');
        $this->assertTrue($this->schedule->isDue('30 3 * * *', $this->at('2026-10-28 03:30'), $now));
        $this->assertFalse($this->schedule->isDue('30 3 * * *', $this->at('2026-10-29 03:30'), $now));
        $this->assertTrue($this->schedule->isDue('30 3 * * *', null, $now));
        $this->assertFalse($this->schedule->isDue('30 3 * * *', null, $this->at('2026-10-29 14:00')));
        $this->assertFalse($this->schedule->isDue('garbage', null, $now));
    }

    public function testIsDueComparesAcrossTimezones(): void
    {
        // Last run stored in UTC at 02:30, which is 03:30 Amsterdam time (CET, UTC+1) on 2026-11-02.
        $lastRun = new DateTimeImmutable('2026-11-02 02:30', new DateTimeZone('UTC'));
        $this->assertFalse($this->schedule->isDue('30 3 * * *', $lastRun, $this->at('2026-11-02 12:00')));
        $this->assertTrue($this->schedule->isDue('30 3 * * *', $lastRun, $this->at('2026-11-03 03:30')));
    }
}
