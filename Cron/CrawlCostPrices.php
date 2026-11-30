<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Cron;

use DateTimeImmutable;
use DateTimeZone;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlRunner;
use FalconMedia\SupplierInventory\Model\CostCrawl\ScheduleExpression;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\CollectionFactory;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Dispatches the cost price crawl for every supplier that is due or has a "Run now" request.
 */
class CrawlCostPrices
{
    /** @var CollectionFactory */
    private $collectionFactory;

    /** @var ScheduleExpression */
    private $scheduleExpression;

    /** @var CrawlRunner */
    private $crawlRunner;

    /** @var TimezoneInterface */
    private $timezone;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param CollectionFactory $collectionFactory
     * @param ScheduleExpression $scheduleExpression
     * @param CrawlRunner $crawlRunner
     * @param TimezoneInterface $timezone
     * @param LoggerInterface $logger
     */
    public function __construct(
        CollectionFactory $collectionFactory,
        ScheduleExpression $scheduleExpression,
        CrawlRunner $crawlRunner,
        TimezoneInterface $timezone,
        LoggerInterface $logger
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->scheduleExpression = $scheduleExpression;
        $this->crawlRunner = $crawlRunner;
        $this->timezone = $timezone;
        $this->logger = $logger;
    }

    /**
     * Cron entry point.
     *
     * @return void
     */
    public function execute(): void
    {
        $now = new DateTimeImmutable('now', new DateTimeZone($this->timezone->getConfigTimezone()));
        $utc = new DateTimeZone('UTC');

        $collection = $this->collectionFactory->create();
        $collection->addFieldToSelect([
            'supplier_id',
            'cost_crawl_enabled',
            'cost_crawl_cron_expr',
            'cost_crawl_run_requested',
            'cost_crawl_last_run_at',
        ]);
        $collection->addFieldToFilter(
            ['cost_crawl_enabled', 'cost_crawl_run_requested'],
            [['eq' => 1], ['eq' => 1]]
        );

        foreach ($collection as $supplier) {
            $supplierId = (int)$supplier->getId();
            $lastRunValue = $supplier->getData('cost_crawl_last_run_at');
            $lastRun = $lastRunValue ? new DateTimeImmutable((string)$lastRunValue, $utc) : null;

            $requested = (int)$supplier->getData('cost_crawl_run_requested') === 1;
            $due = (int)$supplier->getData('cost_crawl_enabled') === 1
                && $this->scheduleExpression->isDue($supplier->getData('cost_crawl_cron_expr'), $lastRun, $now);
            if (!$requested && !$due) {
                continue;
            }

            try {
                $this->crawlRunner->run($supplierId);
            } catch (Throwable $e) {
                $this->logger->error(
                    'Cost price crawl dispatch failed',
                    ['supplier_id' => $supplierId, 'exception_class' => get_class($e)]
                );
            }
        }
    }
}
