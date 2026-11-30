<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl;

use FalconMedia\SupplierInventory\Api\CostPriceCrawlerInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;

/**
 * Default crawler used when no portal specific crawler supports the supplier.
 */
class NullCostPriceCrawler implements CostPriceCrawlerInterface
{
    /**
     * @inheritdoc
     */
    public function supports(SupplierInterface $supplier): bool
    {
        return true;
    }

    /**
     * @inheritdoc
     */
    public function crawl(SupplierInterface $supplier): CrawlResult
    {
        return new CrawlResult(CrawlResult::STATUS_SKIPPED, 'No cost price crawler is configured for this supplier.');
    }
}
