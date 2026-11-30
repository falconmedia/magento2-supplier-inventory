<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Builds, parses and evaluates the limited cron expressions used for the cost price crawl schedule.
 *
 * Supported shapes: "M H * * *" (daily), "M H * * D" (weekly, D = 0-6, 0 is Sunday), "M H D * *" (monthly, D = 1-28).
 */
class ScheduleExpression
{
    public const FREQUENCY_DAILY = 'daily';
    public const FREQUENCY_WEEKLY = 'weekly';
    public const FREQUENCY_MONTHLY = 'monthly';

    /** Weekly runs on Monday, monthly runs on the first day of the month. */
    public const WEEKLY_DAY = 1;
    public const MONTHLY_DAY = 1;

    /** A supplier that never ran is only picked up within this many seconds after a scheduled slot. */
    public const FIRST_RUN_WINDOW = 3600;

    /**
     * Build a cron expression from a frequency and a HH:MM time.
     *
     * @param string $frequency
     * @param string $time
     *
     * @return string
     * @throws InvalidArgumentException
     */
    public function build(string $frequency, string $time): string
    {
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($time), $matches)) {
            throw new InvalidArgumentException('cost-crawl.invalid-time');
        }
        $hour = (int)$matches[1];
        $minute = (int)$matches[2];

        switch ($frequency) {
            case self::FREQUENCY_DAILY:
                return sprintf('%d %d * * *', $minute, $hour);
            case self::FREQUENCY_WEEKLY:
                return sprintf('%d %d * * %d', $minute, $hour, self::WEEKLY_DAY);
            case self::FREQUENCY_MONTHLY:
                return sprintf('%d %d %d * *', $minute, $hour, self::MONTHLY_DAY);
        }

        throw new InvalidArgumentException('cost-crawl.invalid-frequency');
    }

    /**
     * Parse a supported expression into its parts, or null when the expression is not supported.
     *
     * @param string|null $expression
     *
     * @return array|null ['frequency' => string, 'time' => 'HH:MM', 'minute' => int, 'hour' => int, 'day' => int|null]
     */
    public function parse(?string $expression): ?array
    {
        $parts = preg_split('/\s+/', trim((string)$expression));
        if (!is_array($parts) || count($parts) !== 5) {
            return null;
        }
        list($minute, $hour, $dayOfMonth, $month, $dayOfWeek) = $parts;
        if (!$this->isIntInRange($minute, 0, 59) || !$this->isIntInRange($hour, 0, 23) || $month !== '*') {
            return null;
        }

        $result = [
            'minute' => (int)$minute,
            'hour' => (int)$hour,
            'time' => sprintf('%02d:%02d', (int)$hour, (int)$minute),
            'day' => null,
        ];
        if ($dayOfMonth === '*' && $dayOfWeek === '*') {
            $result['frequency'] = self::FREQUENCY_DAILY;
        } elseif ($dayOfMonth === '*' && $this->isIntInRange($dayOfWeek, 0, 6)) {
            $result['frequency'] = self::FREQUENCY_WEEKLY;
            $result['day'] = (int)$dayOfWeek;
        } elseif ($dayOfWeek === '*' && $this->isIntInRange($dayOfMonth, 1, 28)) {
            $result['frequency'] = self::FREQUENCY_MONTHLY;
            $result['day'] = (int)$dayOfMonth;
        } else {
            return null;
        }

        return $result;
    }

    /**
     * Get the most recent scheduled slot at or before $now, in the timezone of $now.
     *
     * @param string|null $expression
     * @param DateTimeImmutable $now
     *
     * @return DateTimeImmutable|null
     */
    public function previousRun(?string $expression, DateTimeImmutable $now): ?DateTimeImmutable
    {
        $parsed = $this->parse($expression);
        if ($parsed === null) {
            return null;
        }

        $slot = $now->setTime($parsed['hour'], $parsed['minute'], 0);
        switch ($parsed['frequency']) {
            case self::FREQUENCY_DAILY:
                if ($slot > $now) {
                    $slot = $slot->sub(new DateInterval('P1D'));
                }
                break;
            case self::FREQUENCY_WEEKLY:
                $daysBack = ((int)$now->format('w') - $parsed['day'] + 7) % 7;
                $slot = $slot->sub(new DateInterval('P' . $daysBack . 'D'));
                if ($slot > $now) {
                    $slot = $slot->sub(new DateInterval('P7D'));
                }
                break;
            default:
                $slot = $slot->setDate((int)$now->format('Y'), (int)$now->format('n'), $parsed['day']);
                if ($slot > $now) {
                    $slot = $slot->setDate((int)$now->format('Y'), (int)$now->format('n') - 1, $parsed['day']);
                }
        }

        return $slot;
    }

    /**
     * Check whether a crawl is due: a scheduled slot passed since the last run.
     *
     * @param string|null $expression
     * @param DateTimeImmutable|null $lastRun
     * @param DateTimeImmutable $now
     *
     * @return bool
     */
    public function isDue(?string $expression, ?DateTimeImmutable $lastRun, DateTimeImmutable $now): bool
    {
        $slot = $this->previousRun($expression, $now);
        if ($slot === null) {
            return false;
        }
        if ($lastRun === null) {
            return $now->getTimestamp() - $slot->getTimestamp() <= self::FIRST_RUN_WINDOW;
        }

        return $lastRun->getTimestamp() < $slot->getTimestamp();
    }

    /**
     * Check that a cron field is a plain integer within a range.
     *
     * @param string $value
     * @param int $min
     * @param int $max
     *
     * @return bool
     */
    private function isIntInRange(string $value, int $min, int $max): bool
    {
        return ctype_digit($value) && (int)$value >= $min && (int)$value <= $max;
    }
}
