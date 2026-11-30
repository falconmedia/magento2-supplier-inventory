<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

interface ImportRuleInterface extends ExtensibleDataInterface
{
    public const ENTITY_ID = 'entity_id';
    public const SUPPLIER_ID = 'supplier_id';
    public const CONFLICT_SUPPLIER_POLICY = 'conflict_supplier_policy';
    public const LOCAL_STOCK_BEHAVIOR = 'local_stock_behavior';
    public const UNCHANGED_STATUS_SUPPLIER_STOCK_POLICY = 'unchanged_status_supplier_stock_policy';
    public const SUPPLIER_AVAILABLE_BACKORDERS = 'supplier_available_backorders';
    public const OUT_OF_STOCK_BACKORDERS = 'out_of_stock_backorders';
    public const IS_ACTIVE = 'is_active';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';

    /**
     * Get entity_id
     *
     * @return int|null
     */
    public function getEntityId(): ?int;

    /**
     * Set entity_id
     *
     * @param int|null $entityId
     * @return $this
     */
    public function setEntityId(?int $entityId): self;

    /**
     * Get supplier_id
     *
     * @return int
     */
    public function getSupplierId(): int;

    /**
     * Set supplier_id
     *
     * @param int $supplierId
     * @return $this
     */
    public function setSupplierId(int $supplierId): self;

    /**
     * Get conflict_supplier_policy
     *
     * @return string
     */
    public function getConflictSupplierPolicy(): string;

    /**
     * Set conflict_supplier_policy
     *
     * @param string $policy
     * @return $this
     */
    public function setConflictSupplierPolicy(string $policy): self;

    /**
     * Get local_stock_behavior
     *
     * @return string
     */
    public function getLocalStockBehavior(): string;

    /**
     * Set local_stock_behavior
     *
     * @param string $behavior
     * @return $this
     */
    public function setLocalStockBehavior(string $behavior): self;

    /**
     * Get unchanged_status_supplier_stock_policy
     *
     * @return string
     */
    public function getUnchangedStatusSupplierStockPolicy(): string;

    /**
     * Set unchanged_status_supplier_stock_policy
     *
     * @param string $policy
     * @return $this
     */
    public function setUnchangedStatusSupplierStockPolicy(string $policy): self;

    /**
     * Get supplier_available_backorders
     *
     * @return int
     */
    public function getSupplierAvailableBackorders(): int;

    /**
     * Set supplier_available_backorders
     *
     * @param int $value
     * @return $this
     */
    public function setSupplierAvailableBackorders(int $value): self;

    /**
     * Get out_of_stock_backorders
     *
     * @return int
     */
    public function getOutOfStockBackorders(): int;

    /**
     * Set out_of_stock_backorders
     *
     * @param int $value
     * @return $this
     */
    public function setOutOfStockBackorders(int $value): self;

    /**
     * Get is_active
     *
     * @return int
     */
    public function getIsActive(): int;

    /**
     * Set is_active
     *
     * @param int $isActive
     * @return $this
     */
    public function setIsActive(int $isActive): self;
}

