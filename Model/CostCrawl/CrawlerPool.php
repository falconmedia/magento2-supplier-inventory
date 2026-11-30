<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl;

use FalconMedia\SupplierInventory\Api\CostPriceCrawlerInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use InvalidArgumentException;

/**
 * Picks the first registered crawler that supports a supplier, with a no-op fallback.
 */
class CrawlerPool
{
    /** @var CostPriceCrawlerInterface[] */
    private $crawlers;

    /** @var CostPriceCrawlerInterface */
    private $fallback;

    /**
     * @param NullCostPriceCrawler $fallback
     * @param CostPriceCrawlerInterface[] $crawlers Keyed by name; sorted by key
     */
    public function __construct(NullCostPriceCrawler $fallback, array $crawlers = [])
    {
        foreach ($crawlers as $name => $crawler) {
            if (!$crawler instanceof CostPriceCrawlerInterface) {
                throw new InvalidArgumentException(
                    sprintf('Crawler "%s" must implement %s', $name, CostPriceCrawlerInterface::class)
                );
            }
        }
        ksort($crawlers);
        $this->crawlers = $crawlers;
        $this->fallback = $fallback;
    }

    /**
     * Get the crawler for a supplier.
     *
     * @param SupplierInterface $supplier
     *
     * @return CostPriceCrawlerInterface
     */
    public function get(SupplierInterface $supplier): CostPriceCrawlerInterface
    {
        foreach ($this->crawlers as $crawler) {
            if ($crawler->supports($supplier)) {
                return $crawler;
            }
        }

        return $this->fallback;
    }
}
