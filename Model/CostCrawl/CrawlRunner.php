<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl;

use FalconMedia\SupplierInventory\Api\SupplierRepositoryInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier as SupplierResource;
use FalconMedia\SupplierInventory\Model\Supplier\PortalCredentials;
use Magento\Framework\Lock\LockManagerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Runs the cost price crawl for one supplier and stores the outcome on the supplier row.
 */
class CrawlRunner
{
    private const LOCK_PREFIX = 'falconmedia_supplierinventory_cost_crawl_';

    /** @var SupplierRepositoryInterface */
    private $supplierRepository;

    /** @var SupplierResource */
    private $supplierResource;

    /** @var CrawlerPool */
    private $crawlerPool;

    /** @var LockManagerInterface */
    private $lockManager;

    /** @var LoggerInterface */
    private $logger;

    /** @var PortalCredentials */
    private $portalCredentials;

    /**
     * @param SupplierRepositoryInterface $supplierRepository
     * @param SupplierResource $supplierResource
     * @param CrawlerPool $crawlerPool
     * @param LockManagerInterface $lockManager
     * @param LoggerInterface $logger
     * @param PortalCredentials $portalCredentials
     */
    public function __construct(
        SupplierRepositoryInterface $supplierRepository,
        SupplierResource $supplierResource,
        CrawlerPool $crawlerPool,
        LockManagerInterface $lockManager,
        LoggerInterface $logger,
        PortalCredentials $portalCredentials
    ) {
        $this->supplierRepository = $supplierRepository;
        $this->supplierResource = $supplierResource;
        $this->crawlerPool = $crawlerPool;
        $this->lockManager = $lockManager;
        $this->logger = $logger;
        $this->portalCredentials = $portalCredentials;
    }

    /**
     * Run the crawl, or return null when another run for the supplier holds the lock.
     *
     * @param int $supplierId
     *
     * @return CrawlResult|null
     */
    public function run(int $supplierId): ?CrawlResult
    {
        $lockName = self::LOCK_PREFIX . $supplierId;
        if (!$this->lockManager->lock($lockName, 0)) {
            return null;
        }

        try {
            $this->supplierResource->updateCostCrawlState($supplierId, [
                'cost_crawl_run_requested' => 0,
                'cost_crawl_last_run_at' => gmdate('Y-m-d H:i:s'),
                'cost_crawl_last_status' => CrawlResult::STATUS_RUNNING,
                'cost_crawl_last_message' => null,
            ]);

            $supplier = null;
            try {
                $supplier = $this->supplierRepository->get($supplierId);
                $result = $this->crawlerPool->get($supplier)->crawl($supplier);
            } catch (Throwable $e) {
                // The admin sees only the exception class; the log gets the masked message without trace.
                $this->logger->error('Cost price crawl failed', [
                    'supplier_id' => $supplierId,
                    'exception_class' => get_class($e),
                    'message' => $this->mask($e->getMessage(), $supplierId, $supplier),
                ]);
                $result = new CrawlResult(CrawlResult::STATUS_ERROR, 'Crawl failed (%1).', [$this->shortClass($e)]);
            }

            $this->supplierResource->updateCostCrawlState($supplierId, [
                'cost_crawl_last_status' => $result->getStatus(),
                'cost_crawl_last_message' => (string)__($result->getMessageKey(), ...$result->getMessageParams()),
            ]);

            return $result;
        } finally {
            $this->lockManager->unlock($lockName);
        }
    }

    /**
     * Remove portal credentials and URL user info from a message.
     *
     * @param string $message
     * @param int $supplierId
     * @param SupplierInterface|null $supplier
     *
     * @return string
     */
    private function mask(string $message, int $supplierId, ?SupplierInterface $supplier): string
    {
        $secrets = [];
        try {
            $secrets[] = (string)$this->portalCredentials->getPassword($supplierId);
        } catch (Throwable $e) {
            $secrets[] = '';
        }
        if ($supplier !== null) {
            $secrets[] = (string)$supplier->getSupplierPortalUsername();
            $secrets[] = (string)$supplier->getSupplierPortalUrl();
        }
        $forms = [];
        foreach (array_filter($secrets, 'strlen') as $secret) {
            $forms[] = $secret;
            $forms[] = rawurlencode($secret);
            $forms[] = urlencode($secret);
        }
        // Longest first, so a shorter form never leaves part of a longer one behind.
        $forms = array_unique($forms);
        usort($forms, static function (string $a, string $b): int {
            return strlen($b) <=> strlen($a);
        });
        $message = str_replace($forms, '***', $message);

        return (string)preg_replace('#(?<=//)[^/\s@]+@#', '***@', $message);
    }

    /**
     * Class name of an exception without its namespace.
     *
     * @param Throwable $e
     *
     * @return string
     */
    private function shortClass(Throwable $e): string
    {
        $class = get_class($e);
        $pos = strrpos($class, '\\');

        return $pos === false ? $class : substr($class, $pos + 1);
    }
}
