<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Feed;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\SupplierFeedReaderInterface;
use Psr\Log\LoggerInterface;

class SupplierFeedNormalizer
{
    public function __construct(
        private readonly SupplierFeedReaderInterface $feedReader,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @return array<string, array{sku: string, supplier_qty: float, supplier_qty_raw: string}>
     */
    public function normalize(SupplierInterface $supplier): array
    {
        $skuField = (string)$supplier->getSupplierFeedSkuField();
        $stockField = (string)$supplier->getSupplierFeedStockField();

        if ($skuField === '' || $stockField === '') {
            return [];
        }

        $result = [];
        $skuKey = null;
        $stockKey = null;
        $isHeaderRow = true;
        foreach ($this->feedReader->read($supplier) as $row) {
            if (!is_array($row)) {
                continue;
            }

            if ($isHeaderRow) {
                $isHeaderRow = false;
                $headers = array_map('strval', array_keys($row));
                $skuKey = $this->resolveColumn($skuField, $headers);
                $stockKey = $this->resolveColumn($stockField, $headers);
                if ($skuKey === null || $stockKey === null) {
                    $this->logger->warning(
                        'SupplierInventory feed: configured column not found in feed header',
                        [
                            'supplier_id' => $supplier->getSupplierId(),
                            'sku_field' => $skuField,
                            'stock_field' => $stockField,
                            'sku_column_found' => $skuKey !== null,
                            'stock_column_found' => $stockKey !== null,
                            'feed_header' => $headers,
                        ]
                    );

                    return [];
                }
            }

            if (!isset($row[$skuKey], $row[$stockKey])) {
                continue;
            }

            $sku = trim((string)$row[$skuKey]);
            if ($sku === '') {
                continue;
            }

            $supplierQtyRaw = (string)$row[$stockKey];
            $supplierQty = $this->parseSupplierQty($supplierQtyRaw);
            $result[$sku] = [
                'sku' => $sku,
                'supplier_qty' => $supplierQty,
                'supplier_qty_raw' => $supplierQtyRaw,
            ];
        }

        return $result;
    }

    /**
     * Finds the feed column for a configured field name, tolerating case, surrounding whitespace, a BOM
     * and mis-encoded non-ASCII characters ("Verfügbar" also matches "Verf\xFCgbar" and "Verf\u{FFFD}gbar").
     *
     * @param string[] $headers
     */
    private function resolveColumn(string $field, array $headers): ?string
    {
        if (in_array($field, $headers, true)) {
            return $field;
        }

        $wanted = $this->normalizeColumnName($field);
        $matches = [];
        foreach ($headers as $header) {
            if ($this->normalizeColumnName($header) === $wanted) {
                $matches[] = $header;
            }
        }

        return count($matches) === 1 ? $matches[0] : null;
    }

    private function normalizeColumnName(string $name): string
    {
        $name = preg_replace('/^\xEF\xBB\xBF/', '', $name) ?? $name;
        $name = preg_replace('/[^\x20-\x7E]+/', '?', $name) ?? $name;

        return strtolower(trim($name));
    }

    private function parseSupplierQty(string $raw): float
    {
        $value = trim($raw);
        if ($value === '') {
            return 0.0;
        }

        // Handle ranges: "10-20" => 10
        if (strpos($value, '-') !== false) {
            $parts = explode('-', $value);
            $value = trim((string)reset($parts));
        }

        // Handle plus notation: "10+" => 10
        if (substr($value, -1) === '+') {
            $value = rtrim($value, '+');
        }

        // Handle greater-than notation: "> 10" => 10
        if (preg_match('/^>\s*(\d+(?:\.\d+)?)$/', $value, $m)) {
            $value = (string)$m[1];
        }

        // Handle decimal comma: "1.856,00" => 1856.00, "81,00" => 81.00
        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        // Keep only numeric-ish values.
        if (!is_numeric($value)) {
            return 0.0;
        }

        return (float)$value;
    }
}
