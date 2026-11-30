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
 * Fetches purchase prices from a supplier portal. Register implementations in the CrawlerPool via di.xml.
 */
interface CostPriceCrawlerInterface
{
    /**
     * Check whether this crawler handles the given supplier.
     *
     * @param SupplierInterface $supplier
     *
     * @return bool
     */
    public function supports(SupplierInterface $supplier): bool;

    /**
     * Crawl the supplier portal; use PortalCredentials to read the decrypted password.
     *
     * @param SupplierInterface $supplier
     *
     * @return CrawlResult
     */
    public function crawl(SupplierInterface $supplier): CrawlResult;
}
