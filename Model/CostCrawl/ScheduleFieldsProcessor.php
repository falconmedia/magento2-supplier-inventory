<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl;

use InvalidArgumentException;

/**
 * Maps the cost crawl schedule between the admin form fields and the supplier columns.
 */
class ScheduleFieldsProcessor
{
    public const FIELD_ENABLED = 'cost_crawl_enabled';
    public const FIELD_CRON_EXPR = 'cost_crawl_cron_expr';
    public const FIELD_FREQUENCY = 'cost_crawl_frequency';
    public const FIELD_TIME = 'cost_crawl_time';

    /** Columns written only by the crawl runner and the "Run now" action. */
    public const STATE_FIELDS = [
        'cost_crawl_run_requested',
        'cost_crawl_last_run_at',
        'cost_crawl_last_status',
        'cost_crawl_last_message',
    ];

    /** @var ScheduleExpression */
    private $scheduleExpression;

    /**
     * @param ScheduleExpression $scheduleExpression
     */
    public function __construct(ScheduleExpression $scheduleExpression)
    {
        $this->scheduleExpression = $scheduleExpression;
    }

    /**
     * Convert submitted form data into column values.
     *
     * @param array $data
     *
     * @return array
     * @throws InvalidArgumentException With a cost-crawl.* message key when the schedule is invalid
     */
    public function process(array $data): array
    {
        $enabled = in_array($data[self::FIELD_ENABLED] ?? null, [true, 1, '1', 'true', 'on', 'yes'], true);
        $frequency = trim((string)($data[self::FIELD_FREQUENCY] ?? ''));
        $time = trim((string)($data[self::FIELD_TIME] ?? ''));

        $data = $this->stripAll($data);
        $data[self::FIELD_ENABLED] = $enabled ? 1 : 0;

        if ($time === '' && !$enabled) {
            $data[self::FIELD_CRON_EXPR] = null;
            return $data;
        }
        $data[self::FIELD_CRON_EXPR] = $this->scheduleExpression->build(
            $frequency === '' ? ScheduleExpression::FREQUENCY_DAILY : $frequency,
            $time
        );

        return $data;
    }

    /**
     * Remove every schedule and state field, for paths that may not change the schedule.
     *
     * @param array $data
     *
     * @return array
     */
    public function stripAll(array $data): array
    {
        unset(
            $data[self::FIELD_ENABLED],
            $data[self::FIELD_CRON_EXPR],
            $data[self::FIELD_FREQUENCY],
            $data[self::FIELD_TIME]
        );

        return array_diff_key($data, array_flip(self::STATE_FIELDS));
    }

    /**
     * Convert a supplier row into form values.
     *
     * @param array $row
     *
     * @return array
     */
    public function toFormData(array $row): array
    {
        $parsed = $this->scheduleExpression->parse($row[self::FIELD_CRON_EXPR] ?? null);
        $row = array_diff_key($row, array_flip(self::STATE_FIELDS));
        $row[self::FIELD_ENABLED] = (string)(int)($row[self::FIELD_ENABLED] ?? 0);
        $row[self::FIELD_FREQUENCY] = $parsed ? $parsed['frequency'] : ScheduleExpression::FREQUENCY_DAILY;
        $row[self::FIELD_TIME] = $parsed ? $parsed['time'] : '';
        unset($row[self::FIELD_CRON_EXPR]);

        return $row;
    }
}
