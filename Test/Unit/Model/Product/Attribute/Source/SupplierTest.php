<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\Product\Attribute\Source;

use ArrayIterator;
use FalconMedia\SupplierInventory\Model\Product\Attribute\Source\Supplier;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\Collection;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\CollectionFactory;
use Magento\Framework\DataObject;
use PHPUnit\Framework\TestCase;

class SupplierTest extends TestCase
{
    /** @var Supplier */
    private $source;

    protected function setUp(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->method('addFieldToSelect')->willReturnSelf();
        $collection->method('setOrder')->willReturnSelf();
        $collection->method('getIterator')->willReturn(new ArrayIterator([
            new DataObject(['supplier_id' => '1', 'supplier_name' => 'Supplier A']),
            new DataObject(['supplier_id' => '2', 'supplier_name' => 'Supplier']),
            new DataObject(['supplier_id' => '8', 'supplier_name' => 'Supplier C']),
        ]));

        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);

        $this->source = new Supplier($collectionFactory);
    }

    public function testReturnsNameForKnownSupplierId(): void
    {
        $this->assertSame('Supplier A', $this->source->getOptionText(1));
        $this->assertSame('Supplier C', $this->source->getOptionText('8'));
    }

    public function testReturnsFalseForUnknownSupplierIdThatMatchesAnOptionIndex(): void
    {
        $this->assertFalse($this->source->getOptionText(3));
        $this->assertFalse($this->source->getOptionText(6));
    }

    public function testReturnsFalseForEmptyValue(): void
    {
        $this->assertFalse($this->source->getOptionText(null));
        $this->assertFalse($this->source->getOptionText(''));
    }
}
