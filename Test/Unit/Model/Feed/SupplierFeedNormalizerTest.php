<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\Feed;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\SupplierFeedReaderInterface;
use FalconMedia\SupplierInventory\Model\Feed\SupplierFeedNormalizer;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class SupplierFeedNormalizerTest extends TestCase
{
    /**
     * @param array<int, array<string, string>> $rows
     */
    private function normalize(
        array $rows,
        string $skuField,
        string $stockField,
        ?LoggerInterface $logger = null
    ): array
    {
        $reader = $this->createMock(SupplierFeedReaderInterface::class);
        $reader->method('read')->willReturn(new \ArrayIterator($rows));
        $supplier = $this->createMock(SupplierInterface::class);
        $supplier->method('getSupplierFeedSkuField')->willReturn($skuField);
        $supplier->method('getSupplierFeedStockField')->willReturn($stockField);
        $supplier->method('getSupplierId')->willReturn('7');

        $normalizer = new SupplierFeedNormalizer($reader, $logger ?? $this->createMock(LoggerInterface::class));

        return $normalizer->normalize($supplier);
    }

    public function testExactColumnNamesAreUsed(): void
    {
        $result = $this->normalize([['sku' => 'A-1', 'qty' => '5']], 'sku', 'qty');

        $this->assertSame(5.0, $result['A-1']['supplier_qty']);
    }

    public function testColumnMatchToleratesCaseWhitespaceBomAndBrokenEncoding(): void
    {
        $rows = [
            ["\xEF\xBB\xBFArtikel " => 'A-1', "Verf\xFCgbar" => '3'],
            ["\xEF\xBB\xBFArtikel " => 'A-2', "Verf\xFCgbar" => '0'],
        ];

        $result = $this->normalize($rows, 'artikel', 'Verfügbar');

        $this->assertSame(['A-1', 'A-2'], array_keys($result));
        $this->assertSame(3.0, $result['A-1']['supplier_qty']);
    }

    public function testMissingColumnLogsAndReturnsNothing(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('warning');

        $result = $this->normalize([['sku' => 'A-1', 'stock' => '5']], 'sku', 'qty', $logger);

        $this->assertSame([], $result);
    }

    public function testDecimalCommaIsParsed(): void
    {
        $rows = [['sku' => 'A-1', 'qty' => '1.856,00'], ['sku' => 'A-2', 'qty' => '81,5']];

        $result = $this->normalize($rows, 'sku', 'qty');

        $this->assertSame(1856.0, $result['A-1']['supplier_qty']);
        $this->assertSame(81.5, $result['A-2']['supplier_qty']);
    }
}
