<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlResult;

/**
 * Crawler that can report what a crawl would change without writing it.
 */
interface DryRunCostPriceCrawlerInterface extends CostPriceCrawlerInterface
{
    /**
     * Crawl the supplier portal and report the changes without writing cost values.
     *
     * @param SupplierInterface $supplier
     *
     * @return CrawlResult
     */
    public function crawlDryRun(SupplierInterface $supplier): CrawlResult;
}
