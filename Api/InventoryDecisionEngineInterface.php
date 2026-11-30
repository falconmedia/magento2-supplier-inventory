<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api;

use FalconMedia\SupplierInventory\Api\Data\SupplierImportDecisionInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierPolicyInterface;

interface InventoryDecisionEngineInterface
{
    /**
     * Evaluate a single SKU for import decisions.
     *
     * This method must not perform any writes.
     *
     * @param string $sku
     * @param float|int|string $supplierQty
     * @param string $supplierQtyRaw
     * @param array<string, mixed>|null $productRow
     * @param \FalconMedia\SupplierInventory\Api\Data\SupplierInterface $supplier
     * @param \FalconMedia\SupplierInventory\Api\Data\SupplierPolicyInterface $policy
     * @return \FalconMedia\SupplierInventory\Api\Data\SupplierImportDecisionInterface
     */
    public function evaluate(
        string $sku,
        $supplierQty,
        string $supplierQtyRaw,
        ?array $productRow,
        SupplierInterface $supplier,
        SupplierPolicyInterface $policy
    ): SupplierImportDecisionInterface;
}
