<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

interface SupplierPolicyInterface extends ExtensibleDataInterface
{
    public const CONFLICT_SUPPLIER_POLICY = 'conflict_supplier_policy';
    public const LOCAL_STOCK_BEHAVIOR = 'local_stock_behavior';
    public const UNCHANGED_STATUS_SUPPLIER_STOCK_POLICY = 'unchanged_status_supplier_stock_policy';
    public const MIN_STOCK_QTY = 'min_stock_qty';
    public const SUPPLIER_AVAILABLE_BACKORDERS = 'supplier_available_backorders';
    public const OUT_OF_STOCK_BACKORDERS = 'out_of_stock_backorders';
    public const IS_ACTIVE = 'is_active';

    /**
     * Get conflict_supplier_policy
     *
     * @return string
     */
    public function getConflictSupplierPolicy(): string;

    /**
     * Get local_stock_behavior
     *
     * @return string
     */
    public function getLocalStockBehavior(): string;

    /**
     * Get unchanged_status_supplier_stock_policy
     *
     * @return string
     */
    public function getUnchangedStatusSupplierStockPolicy(): string;

    /**
     * Get min_stock_qty
     *
     * @return int
     */
    public function getMinStockQty(): int;

    /**
     * Get supplier_available_backorders
     *
     * @return int
     */
    public function getSupplierAvailableBackorders(): int;

    /**
     * Get out_of_stock_backorders
     *
     * @return int
     */
    public function getOutOfStockBackorders(): int;

    /**
     * Get is_active
     *
     * @return int
     */
    public function getIsActive(): int;
}

