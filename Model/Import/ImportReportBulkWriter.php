<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Import;

use FalconMedia\SupplierInventory\Model\ResourceModel\ImportReport as ImportReportResource;

/**
 * High-throughput writer for fm_supplier_import_reports rows.
 *
 * Uses a single insertMultiple per chunk instead of the repository/save path,
 * which avoids the ExtensibleDataObjectConverter, model factories, reflection
 * and save events per row. For runs with 18k+ SKUs this reduces report
 * persistence from thousands of individual INSERTs to a handful.
 */
class ImportReportBulkWriter
{
    /**
     * Default chunk size. Keeps each INSERT below typical max_allowed_packet
     * and gives the DB short, predictable transactions.
     */
    public const DEFAULT_CHUNK_SIZE = 500;

    private ImportReportResource $resource;

    public function __construct(ImportReportResource $resource)
    {
        $this->resource = $resource;
    }

    /**
     * Insert a batch of report rows. Rows that together would exceed the
     * chunk size are split into multiple insertMultiple() calls.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public function insertMany(array $rows, int $chunkSize = self::DEFAULT_CHUNK_SIZE): int
    {
        if ($rows === []) {
            return 0;
        }

        if ($chunkSize < 1) {
            $chunkSize = self::DEFAULT_CHUNK_SIZE;
        }

        $connection = $this->resource->getConnection();
        $table = $this->resource->getMainTable();

        $inserted = 0;
        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            $inserted += (int)$connection->insertMultiple($table, $chunk);
        }

        return $inserted;
    }
}
