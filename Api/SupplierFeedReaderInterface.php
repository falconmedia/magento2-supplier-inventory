<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;

interface SupplierFeedReaderInterface
{
    /**
     * Read supplier feed as an iterator of raw rows.
     *
     * @param SupplierInterface $supplier
     * @return \Iterator<int, array<string, mixed>>
     */
    public function read(SupplierInterface $supplier): \Iterator;
}

