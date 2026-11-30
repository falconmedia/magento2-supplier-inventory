<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\ResourceModel\Product;

use FalconMedia\SupplierInventory\Model\ResourceModel\Product\SaleableChildren;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SaleableChildrenTest extends TestCase
{
    /** @var Select|MockObject */
    private $select;

    /** @var AdapterInterface|MockObject */
    private $connection;

    /** @var CollectionFactory|MockObject */
    private $collectionFactory;

    /** @var SaleableChildren */
    private $saleableChildren;

    protected function setUp(): void
    {
        $this->select = $this->createMock(Select::class);
        $this->select->method('from')->willReturnSelf();
        $this->select->method('join')->willReturnSelf();

        $this->connection = $this->createMock(AdapterInterface::class);
        $this->connection->method('select')->willReturn($this->select);

        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($this->connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        $this->collectionFactory = $this->createMock(CollectionFactory::class);
        $this->saleableChildren = new SaleableChildren($resourceConnection, $this->collectionFactory);
    }

    public function testEmptyParentsRunNoQueries(): void
    {
        $this->connection->expects($this->never())->method('fetchAll');

        $this->assertSame([], $this->saleableChildren->getChildIds([]));
    }

    public function testChildrenInStockButDisabledInStoreAreLeftOut(): void
    {
        $conditions = [];
        $this->select->method('where')->willReturnCallback(
            function (string $condition, $value) use (&$conditions) {
                $conditions[$condition] = $value;

                return $this->select;
            }
        );
        $this->connection->method('fetchAll')->willReturn([
            ['parent_id' => '1', 'product_id' => '11'],
            ['parent_id' => '1', 'product_id' => '12'],
            ['parent_id' => '2', 'product_id' => '21'],
        ]);

        $collection = $this->createMock(Collection::class);
        $collection->expects($this->once())->method('addStoreFilter')->willReturnSelf();
        $collection->method('addIdFilter')->willReturnSelf();
        $collection->expects($this->once())
            ->method('addAttributeToFilter')
            ->with('status', ['eq' => Status::STATUS_ENABLED])
            ->willReturnSelf();
        $collection->method('getAllIds')->willReturn(['11']);
        $this->collectionFactory->method('create')->willReturn($collection);

        $this->assertSame([1 => [11]], $this->saleableChildren->getChildIds([1, 2]));
        $this->assertSame(1, $conditions['stock.stock_status = ?']);
        $this->assertSame(0, $conditions['stock.website_id = ?']);
        $this->assertSame([1, 2], $conditions['link.parent_id IN (?)']);
    }

    public function testNoStockedChildrenSkipTheStatusQuery(): void
    {
        $this->select->method('where')->willReturnSelf();
        $this->connection->method('fetchAll')->willReturn([]);
        $this->collectionFactory->expects($this->never())->method('create');

        $this->assertSame([], $this->saleableChildren->getChildIds([1]));
    }
}
