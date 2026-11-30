<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\DeliveryTime;

use FalconMedia\SupplierInventory\Model\DeliveryTime\Config;
use FalconMedia\SupplierInventory\Model\DeliveryTime\DeliveryTime;
use FalconMedia\SupplierInventory\Model\DeliveryTime\Resolver;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ResolverTest extends TestCase
{
    private const DEFAULT_SCOPE_ID = 0;

    /** @var array<int|string, string> */
    private $quantities = [];

    /** @var Product[] */
    private $products = [];

    /** @var array<string, mixed> */
    private $stockConditions = [];

    /** @var string */
    private $selectedTable = '';

    /** @var string[] */
    private $fetchedTables = [];

    /** @var CollectionFactory|MockObject */
    private $collectionFactory;

    /** @var Resolver */
    private $resolver;

    protected function setUp(): void
    {
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnCallback(function ($table) use ($select) {
            $this->selectedTable = $table;

            return $select;
        });
        $select->method('where')->willReturnCallback(function (string $condition, $value) use ($select) {
            $this->stockConditions[$condition] = $value;

            return $select;
        });

        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchPairs')->willReturnCallback(function () {
            $this->fetchedTables[] = $this->selectedTable;

            return $this->selectedTable === 'cataloginventory_stock_item'
                ? $this->quantities
                : ['Supplier A' => ' 3-5 ', 'NoDays' => ''];
        });

        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        $this->collectionFactory = $this->createMock(CollectionFactory::class);
        $this->collectionFactory->method('create')->willReturnCallback(function () {
            $collection = $this->createMock(Collection::class);
            $collection->method('setStoreId')->willReturnSelf();
            $collection->method('addAttributeToSelect')->willReturnSelf();
            $collection->method('addIdFilter')->willReturnSelf();
            $collection->method('getIterator')->willReturn(new \ArrayIterator($this->products));

            return $collection;
        });

        $stockConfiguration = $this->createMock(StockConfigurationInterface::class);
        $stockConfiguration->method('getDefaultScopeId')->willReturn(self::DEFAULT_SCOPE_ID);

        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(3);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $config = $this->createMock(Config::class);
        $config->method('getFallbackShippingDays')->willReturn('7-10');

        $this->resolver = new Resolver(
            $this->collectionFactory,
            $resourceConnection,
            $stockConfiguration,
            $storeManager,
            $config
        );
    }

    /**
     * @dataProvider stockProvider
     * @param string $quantity
     * @param string $supplierStock
     * @param bool $expectedDirect
     */
    public function testOwnStockAndSupplierStockDecideWhetherAProductShipsDirectly(
        string $quantity,
        string $supplierStock,
        bool $expectedDirect
    ): void {
        $this->products = [$this->createProduct(1, $supplierStock, 'Supplier A')];
        $this->quantities = [1 => $quantity];

        $this->assertSame($expectedDirect, $this->resolver->getForProductId(1)->isDirect());
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function stockProvider(): array
    {
        return [
            'own stock' => ['1.0000', '5', true],
            'own stock only' => ['2.0000', '0', true],
            'supplier stock only' => ['0.0000', '5', false],
            'fraction of own stock' => ['0.5000', '5', false],
            'no stock at all' => ['0.0000', '0', false],
            'empty supplier stock' => ['0.0000', '', false],
        ];
    }

    public function testStockIsReadInTheDefaultScope(): void
    {
        $this->products = [$this->createProduct(1, '0', 'Supplier A')];
        $this->quantities = [1 => '1.0000'];

        $this->resolver->getForProductId(1);

        $this->assertSame(self::DEFAULT_SCOPE_ID, $this->stockConditions['website_id = ?']);
    }

    public function testSupplierDaysAreUsed(): void
    {
        $this->products = [$this->createProduct(1, '5', 'Supplier A')];

        $deliveryTime = $this->resolver->getForProductId(1);

        $this->assertSame(3, $deliveryTime->getMinDays());
        $this->assertSame(5, $deliveryTime->getMaxDays());
    }

    /**
     * @dataProvider fallbackProvider
     * @param string $supplierName
     */
    public function testFallbackIsUsedWithoutSupplierDays(string $supplierName): void
    {
        $this->products = [$this->createProduct(1, '5', $supplierName)];

        $this->assertSame(10, $this->resolver->getForProductId(1)->getMaxDays());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function fallbackProvider(): array
    {
        return ['supplier without days' => ['NoDays'], 'unknown supplier' => ['Unknown']];
    }

    public function testDeliveryTimesAreCachedPerStore(): void
    {
        $this->products = [$this->createProduct(1, '0', 'Supplier A')];
        $this->collectionFactory->expects($this->exactly(2))->method('create');

        $this->resolver->getForProductId(1, 3);
        $this->resolver->getForProductId(1, 3);
        $this->resolver->getForProductId(1, 4);
    }

    public function testSupplierNameIsLookedUpOncePerOption(): void
    {
        $first = $this->createMock(Product::class);
        $first->method('getId')->willReturn(1);
        $first->method('getData')->willReturnMap([['supplier_stock', null, '5'], ['supplier', null, '9']]);
        $first->expects($this->once())->method('getAttributeText')->with('supplier')->willReturn('Supplier A');
        $second = $this->createMock(Product::class);
        $second->method('getId')->willReturn(2);
        $second->method('getData')->willReturnMap([['supplier_stock', null, '5'], ['supplier', null, '9']]);
        $second->expects($this->never())->method('getAttributeText');
        $this->products = [$first, $second];

        $this->resolver->getForProductIds([1, 2]);
    }

    public function testSupplierDaysAreLoadedOncePerRequest(): void
    {
        $this->products = [$this->createProduct(1, '5', 'Supplier A'), $this->createProduct(2, '5', 'Supplier A')];

        $this->resolver->getForProductIds([1, 2]);

        $this->assertSame(
            1,
            array_count_values($this->fetchedTables)['falconmedia_supplierinventory_supplier']
        );
    }

    /**
     * @dataProvider withoutStockProvider
     * @param string $typeId
     * @param bool $expectedOnRequest
     */
    public function testProductWithoutStockIsOnRequestOnlyWhenSimple(string $typeId, bool $expectedOnRequest): void
    {
        $this->products = [$this->createProduct(1, '0', 'Supplier A', $typeId)];
        $this->quantities = [1 => '0.0000'];

        $deliveryTime = $this->resolver->getForProductId(1);

        $this->assertSame($expectedOnRequest, $deliveryTime->isOnRequest());
        $this->assertSame(!$expectedOnRequest, $deliveryTime->isDirect());
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function withoutStockProvider(): array
    {
        return [
            'simple' => ['simple', true],
            'configurable' => ['configurable', false],
            'bundle' => ['bundle', false],
            'grouped' => ['grouped', false],
            'virtual' => ['virtual', false],
        ];
    }

    public function testOnRequestHasNoDaysAndIsSlowerThanSupplierTimes(): void
    {
        $onRequest = $this->resolver->createOnRequest();
        $supplier = new DeliveryTime('Supplier', 3, 5, false);

        $this->assertNull($onRequest->getMinDays());
        $this->assertNull($onRequest->getMaxDays());
        $this->assertSame($onRequest, $this->resolver->getSlowest([$supplier, $onRequest]));
    }

    public function testOnRequestIsSlowerThanSupplierWithUnreadableDays(): void
    {
        $unreadable = new DeliveryTime('unknown', null, null, false);
        $onRequest = new DeliveryTime('on request', null, null, false, true);

        $this->assertTrue($onRequest->isSlowerThan($unreadable));
        $this->assertFalse($unreadable->isSlowerThan($onRequest));
    }

    public function testOwnStockWinsOverOnRequest(): void
    {
        $this->products = [$this->createProduct(1, '0', 'Supplier A')];
        $this->quantities = [1 => '1.0000'];

        $this->assertFalse($this->resolver->getForProductId(1)->isOnRequest());
    }

    public function testSlowestIsChosen(): void
    {
        $slow = new DeliveryTime('Slow', 5, 8, false);

        $this->assertSame($slow, $this->resolver->getSlowest([new DeliveryTime('Fast', 1, 2, false), $slow]));
        $this->assertNull($this->resolver->getSlowest([]));
    }

    /**
     * @dataProvider shippingDaysProvider
     * @param string $shippingDays
     * @param int|null $min
     * @param int|null $max
     */
    public function testShippingDaysAreParsed(string $shippingDays, ?int $min, ?int $max): void
    {
        $deliveryTime = $this->resolver->createFromShippingDays($shippingDays);

        $this->assertSame($min, $deliveryTime->getMinDays());
        $this->assertSame($max, $deliveryTime->getMaxDays());
    }

    /**
     * @return array<string, array{0: string, 1: int|null, 2: int|null}>
     */
    public static function shippingDaysProvider(): array
    {
        return [
            'range' => ['3-5', 3, 5],
            'reversed range' => ['5-3', 3, 5],
            'single' => ['2', 2, 2],
            'text' => ['on request', null, null],
        ];
    }

    /**
     * @param int $productId
     * @param string $supplierStock
     * @param string $supplierName
     * @return Product|MockObject
     */
    private function createProduct(
        int $productId,
        string $supplierStock,
        string $supplierName,
        string $typeId = 'simple'
    ) {
        $product = $this->createMock(Product::class);
        $product->method('getId')->willReturn($productId);
        $product->method('getTypeId')->willReturn($typeId);
        $product->method('getData')->willReturnMap([
            ['supplier_stock', null, $supplierStock],
            ['supplier', null, (string) crc32($supplierName)],
        ]);
        $product->method('getAttributeText')->with('supplier')->willReturn($supplierName);

        return $product;
    }
}
