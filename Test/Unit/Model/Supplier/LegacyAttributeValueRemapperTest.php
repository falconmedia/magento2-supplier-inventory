<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\Supplier;

use FalconMedia\SupplierInventory\Model\Supplier\LegacyAttributeValueRemapper as Remapper;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\FlagManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class LegacyAttributeValueRemapperTest extends TestCase
{
    private const ATTRIBUTE_ID = 250;
    private const TABLE = 'catalog_product_entity_int';

    private AdapterInterface&MockObject $connection;
    private FlagManager&MockObject $flagManager;

    /**
     * @param array<int|string, string> $suppliers supplier name by id
     * @param array<int|string, string> $counts row count by stored value
     */
    private function createRemapper(array $suppliers, array $counts = [], string $backendType = 'int'): Remapper
    {
        $select = $this->createMock(Select::class);
        foreach (['from', 'where', 'group', 'order'] as $method) {
            $select->method($method)->willReturnSelf();
        }

        $this->connection = $this->createMock(AdapterInterface::class);
        $this->connection->method('select')->willReturn($select);
        $this->connection->method('fetchPairs')->willReturnOnConsecutiveCalls($suppliers, $counts);
        $this->connection->method('quoteInto')->willReturnCallback(
            static fn (string $text, $value): string => str_replace('?', (string)$value, $text)
        );

        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($this->connection);
        $resource->method('getTableName')->willReturnArgument(0);

        $attribute = $this->createMock(AbstractAttribute::class);
        $attribute->method('getId')->willReturn(self::ATTRIBUTE_ID);
        $attribute->method('getBackendType')->willReturn($backendType);
        $attribute->method('getBackendTable')->willReturn(self::TABLE);
        $eavConfig = $this->createMock(EavConfig::class);
        $eavConfig->method('getAttribute')->willReturn($attribute);

        $this->flagManager = $this->createMock(FlagManager::class);

        return new Remapper($resource, $eavConfig, $this->flagManager);
    }

    public function testPlanMapsByNameDeletesUnknownAndKeepsOtherValues(): void
    {
        $remapper = $this->createRemapper(
            ['2' => 'Legacy supplier 8', '8' => ' Legacy supplier 4 ', '5' => 'Other supplier'],
            ['' => '3', '4' => '10', '5' => '7', '8' => '120', '15' => '40']
        );

        $byValue = array_column($remapper->plan(), null, 'value');

        $this->assertSame(Remapper::ACTION_KEEP, $byValue['']['action']);
        $this->assertSame([Remapper::ACTION_MAP, 8, 'Legacy supplier 4'], [
            $byValue[4]['action'], $byValue[4]['target_id'], $byValue[4]['target_name'],
        ]);
        $this->assertSame(Remapper::ACTION_DELETE, $byValue[5]['action'], 'Legacy supplier 5 has no supplier');
        $this->assertSame([Remapper::ACTION_MAP, 2], [$byValue[8]['action'], $byValue[8]['target_id']]);
        $this->assertSame(Remapper::ACTION_KEEP, $byValue[15]['action']);
        $this->assertSame(40, $byValue[15]['rows']);
    }

    public function testPlanStopsOnEmptySupplierTable(): void
    {
        $this->expectException(LocalizedException::class);
        $this->createRemapper([])->plan();
    }

    public function testPlanStopsWhenBackendTypeIsNotInt(): void
    {
        $this->expectException(LocalizedException::class);
        $this->createRemapper(['2' => 'Supplier'], [], 'varchar')->plan();
    }

    public function testApplyUpdatesOnlyMappedValuesAndSetsFlag(): void
    {
        $remapper = $this->createRemapper(['2' => 'Supplier']);
        $plan = [
            ['value' => 8, 'action' => Remapper::ACTION_MAP, 'target_id' => 2],
            ['value' => 5, 'action' => Remapper::ACTION_DELETE, 'target_id' => null],
            ['value' => 15, 'action' => Remapper::ACTION_KEEP, 'target_id' => null],
        ];

        $this->connection->expects($this->once())->method('delete')
            ->with(self::TABLE, ['attribute_id = ?' => self::ATTRIBUTE_ID, 'value IN (?)' => [5]])
            ->willReturn(7);
        $this->connection->expects($this->once())->method('getCaseSql')
            ->with('', ['value = 8' => 2], 'value')
            ->willReturn(new \Zend_Db_Expr('CASE'));
        $this->connection->expects($this->once())->method('update')
            ->with(self::TABLE, $this->anything(), ['attribute_id = ?' => self::ATTRIBUTE_ID, 'value IN (?)' => [8]])
            ->willReturn(120);
        $this->flagManager->expects($this->once())->method('saveFlag');
        $this->connection->expects($this->once())->method('commit');

        $this->assertSame(['mapped' => 120, 'deleted' => 7], $remapper->apply($plan));
    }

    public function testApplyRefusesSecondRun(): void
    {
        $remapper = $this->createRemapper(['2' => 'Supplier']);
        $this->flagManager->method('getFlagData')->willReturn('2026-11-02T10:00:00+00:00');
        $this->connection->expects($this->never())->method('update');

        $this->expectException(LocalizedException::class);
        $remapper->apply([['value' => 8, 'action' => Remapper::ACTION_MAP, 'target_id' => 2]]);
    }
}
