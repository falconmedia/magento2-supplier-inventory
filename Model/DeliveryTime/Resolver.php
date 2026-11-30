<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\DeliveryTime;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type as ProductType;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Resolves the delivery time of simple products in batches.
 *
 * A product ships directly when it has own stock. With supplier stock it gets the shipping days of
 * its supplier, or the configured fallback when the supplier has none. A simple product without any
 * stock has its delivery time on request; other product types without stock count as direct, because
 * their stock is decided by their children or does not apply.
 */
class Resolver
{
    private const SUPPLIER_TABLE = 'falconmedia_supplierinventory_supplier';

    /**
     * @var ProductCollectionFactory
     */
    private $productCollectionFactory;

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var StockConfigurationInterface
     */
    private $stockConfiguration;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var Config
     */
    private $config;

    /**
     * Shipping days per supplier name, loaded once per request.
     *
     * @var array<string, string>|null
     */
    private $supplierShippingDays;

    /**
     * Supplier names per store and option id; the attribute source runs a query for every lookup.
     *
     * @var array<string, string>
     */
    private $supplierNames = [];

    /**
     * Resolved delivery times per store and product id.
     *
     * @var array<int, array<int, DeliveryTime>>
     */
    private $cache = [];

    /**
     * @param ProductCollectionFactory $productCollectionFactory
     * @param ResourceConnection $resourceConnection
     * @param StockConfigurationInterface $stockConfiguration
     * @param StoreManagerInterface $storeManager
     * @param Config $config
     */
    public function __construct(
        ProductCollectionFactory $productCollectionFactory,
        ResourceConnection $resourceConnection,
        StockConfigurationInterface $stockConfiguration,
        StoreManagerInterface $storeManager,
        Config $config
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->resourceConnection = $resourceConnection;
        $this->stockConfiguration = $stockConfiguration;
        $this->storeManager = $storeManager;
        $this->config = $config;
    }

    /**
     * Delivery time of a single product, null when the product does not exist.
     *
     * @param int $productId
     * @param int|null $storeId
     * @return DeliveryTime|null
     */
    public function getForProductId(int $productId, ?int $storeId = null): ?DeliveryTime
    {
        $result = $this->getForProductIds([$productId], $storeId);

        return $result[$productId] ?? null;
    }

    /**
     * Delivery times keyed by product id; ids of products that do not exist are left out.
     *
     * @param int[] $productIds
     * @param int|null $storeId
     * @return array<int, DeliveryTime>
     */
    public function getForProductIds(array $productIds, ?int $storeId = null): array
    {
        $storeId = $storeId ?? (int) $this->storeManager->getStore()->getId();
        $productIds = array_unique(array_filter(array_map('intval', $productIds)));
        $storeCache = $this->cache[$storeId] ?? [];
        $missing = array_diff($productIds, array_keys($storeCache));

        if ($missing) {
            $storeCache = $this->loadDeliveryTimes($missing, $storeId) + $storeCache;
            $this->cache[$storeId] = $storeCache;
        }

        return array_intersect_key($storeCache, array_flip($productIds));
    }

    /**
     * The slowest of the given delivery times: highest maximum days first, then highest minimum days.
     *
     * @param DeliveryTime[] $deliveryTimes
     * @return DeliveryTime|null
     */
    public function getSlowest(array $deliveryTimes): ?DeliveryTime
    {
        $slowest = null;

        foreach ($deliveryTimes as $deliveryTime) {
            if ($slowest === null || $deliveryTime->isSlowerThan($slowest)) {
                $slowest = $deliveryTime;
            }
        }

        return $slowest;
    }

    /**
     * Delivery time for a product that ships from own stock.
     *
     * @return DeliveryTime
     */
    public function createDirect(): DeliveryTime
    {
        return new DeliveryTime((string) __('Directly Available'), 0, 0, true);
    }

    /**
     * Delivery time for a product that has no stock anywhere and is ordered on request.
     *
     * @return DeliveryTime
     */
    public function createOnRequest(): DeliveryTime
    {
        return new DeliveryTime((string) __('On request'), null, null, false, true);
    }

    /**
     * Delivery time from a shipping days value such as "3-5" or "2".
     *
     * @param string $shippingDays
     * @return DeliveryTime
     */
    public function createFromShippingDays(string $shippingDays): DeliveryTime
    {
        $min = null;
        $max = null;

        if (preg_match('/(\d+)\s*-\s*(\d+)/', $shippingDays, $matches)) {
            $min = min((int) $matches[1], (int) $matches[2]);
            $max = max((int) $matches[1], (int) $matches[2]);
        } elseif (preg_match('/(\d+)/', $shippingDays, $matches)) {
            $min = (int) $matches[1];
            $max = $min;
        }

        return new DeliveryTime($shippingDays . (string) __(' Shipping Days'), $min, $max, false);
    }

    /**
     * Load delivery times for products that are not cached yet.
     *
     * @param int[] $productIds
     * @param int $storeId
     * @return array<int, DeliveryTime>
     */
    private function loadDeliveryTimes(array $productIds, int $storeId): array
    {
        $collection = $this->productCollectionFactory->create();
        $collection->setFlag('has_stock_status_filter', true);
        $collection->setStoreId($storeId)
            ->addAttributeToSelect(['supplier', 'supplier_stock'])
            ->addIdFilter($productIds);

        $quantities = $this->loadQuantities($productIds);
        $result = [];

        /** @var Product $product */
        foreach ($collection as $product) {
            $productId = (int) $product->getId();
            $quantity = (int) ($quantities[$productId] ?? 0);

            if ($quantity >= 1) {
                $result[$productId] = $this->createDirect();
                continue;
            }

            if ((float) $product->getData('supplier_stock') <= 0) {
                $result[$productId] = $product->getTypeId() === ProductType::TYPE_SIMPLE
                    ? $this->createOnRequest()
                    : $this->createDirect();
                continue;
            }

            $shippingDays = $this->getSupplierShippingDays($this->getSupplierName($product, $storeId));

            if ($shippingDays === '') {
                $shippingDays = $this->config->getFallbackShippingDays($storeId);
            }

            $result[$productId] = $this->createFromShippingDays($shippingDays);
        }

        return $result;
    }

    /**
     * Stock quantities keyed by product id.
     *
     * @param int[] $productIds
     * @return array<int|string, string>
     */
    private function loadQuantities(array $productIds): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('cataloginventory_stock_item'), ['product_id', 'qty'])
            ->where('product_id IN (?)', $productIds)
            ->where('website_id = ?', $this->stockConfiguration->getDefaultScopeId());

        return $connection->fetchPairs($select);
    }

    /**
     * Name of the supplier of a product, empty when the product has none.
     *
     * @param Product $product
     * @param int $storeId
     * @return string
     */
    private function getSupplierName(Product $product, int $storeId): string
    {
        $optionId = (string) $product->getData('supplier');

        if ($optionId === '') {
            return '';
        }

        $key = $storeId . ':' . $optionId;

        if (!isset($this->supplierNames[$key])) {
            $name = $product->getAttributeText('supplier');
            $this->supplierNames[$key] = is_scalar($name) || $name instanceof \Stringable ? (string) $name : '';
        }

        return $this->supplierNames[$key];
    }

    /**
     * Shipping days of a supplier, empty when the supplier has none.
     *
     * @param string $supplierName
     * @return string
     */
    private function getSupplierShippingDays(string $supplierName): string
    {
        if ($this->supplierShippingDays === null) {
            $connection = $this->resourceConnection->getConnection();
            $select = $connection->select()->from(
                $this->resourceConnection->getTableName(self::SUPPLIER_TABLE),
                ['supplier_name', 'supplier_shipping_days']
            );

            $this->supplierShippingDays = [];

            foreach ($connection->fetchPairs($select) as $name => $days) {
                $this->supplierShippingDays[(string) $name] = trim((string) $days);
            }
        }

        return $supplierName === '' ? '' : ($this->supplierShippingDays[$supplierName] ?? '');
    }
}
