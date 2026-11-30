<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api;

interface MagentoProductDataProviderInterface
{
    /**
     * Bulk load product import data for the given SKUs.
     *
     * Returned rows are keyed by SKU and must contain at least:
     * - product_id
     * - sku
     * - product_type
     * - attribute_set_code
     * - qty
     * - is_in_stock
     * - supplier_option_id (EAV option id stored on the product int attribute)
     * - supplier_owner_id (FalconMedia supplier_id parsed from option admin value when numeric)
     * - supplier_stock
     * - backorders
     *
     * @param string[] $skus
     * @param int $storeId
     * @return array<string, array<string, mixed>>
     */
    public function getBySkus(array $skus, int $storeId = 0): array;
}

