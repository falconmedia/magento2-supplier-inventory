<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

interface ImportReportInterface extends ExtensibleDataInterface
{
    public const ENTITY_ID = 'entity_id';
    public const RUN_ID = 'run_id';
    public const SUPPLIER_ID = 'supplier_id';
    public const SUPPLIER_NAME = 'supplier_name';
    public const PRODUCT_ID = 'product_id';
    public const SKU = 'sku';
    public const STATUS = 'status';
    public const STORE_QTY = 'store_qty';
    public const SUPPLIER_QTY = 'supplier_qty';
    public const IS_SKIPPED = 'is_skipped';
    public const IS_ERROR = 'is_error';
    public const IS_WARNING = 'is_warning';
    public const IS_MISSING = 'is_missing';
    public const DECISION_CODE = 'decision_code';
    public const ACTION_CODE = 'action_code';
    public const INFORMATION = 'information';
    public const TIMESTAMP_LAST_RAN = 'timestamp_last_ran';
    public const TIMESTAMP_LAST_UPDATE = 'timestamp_last_update';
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
     * @return ImportReportInterface
     */
    public function setEntityId(?int $entityId): ImportReportInterface;

    /**
     * Get run_id
     *
     * @return int
     */
    public function getRunId(): int;

    /**
     * Set run_id
     *
     * @param int $runId
     * @return ImportReportInterface
     */
    public function setRunId(int $runId): ImportReportInterface;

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
     * @return ImportReportInterface
     */
    public function setSupplierId(int $supplierId): ImportReportInterface;

    /**
     * Get supplier_name
     *
     * @return string
     */
    public function getSupplierName(): string;

    /**
     * Set supplier_name
     *
     * @param string $supplierName
     * @return ImportReportInterface
     */
    public function setSupplierName(string $supplierName): ImportReportInterface;

    /**
     * Get product_id
     *
     * @return int|null
     */
    public function getProductId(): ?int;

    /**
     * Set product_id
     *
     * @param int|null $productId
     * @return ImportReportInterface
     */
    public function setProductId(?int $productId): ImportReportInterface;

    /**
     * Get sku
     *
     * @return string
     */
    public function getSku(): string;

    /**
     * Set sku
     *
     * @param string $sku
     * @return ImportReportInterface
     */
    public function setSku(string $sku): ImportReportInterface;

    /**
     * Get status
     *
     * @return string
     */
    public function getStatus(): string;

    /**
     * Set status
     *
     * @param string $status
     * @return ImportReportInterface
     */
    public function setStatus(string $status): ImportReportInterface;

    /**
     * Get store_qty
     *
     * @return string|null
     */
    public function getStoreQty(): ?string;

    /**
     * Set store_qty
     *
     * @param string|null $storeQty
     * @return ImportReportInterface
     */
    public function setStoreQty(?string $storeQty): ImportReportInterface;

    /**
     * Get supplier_qty
     *
     * @return string|null
     */
    public function getSupplierQty(): ?string;

    /**
     * Set supplier_qty
     *
     * @param string|null $supplierQty
     * @return ImportReportInterface
     */
    public function setSupplierQty(?string $supplierQty): ImportReportInterface;

    /**
     * Get is_skipped
     *
     * @return int
     */
    public function getIsSkipped(): int;

    /**
     * Set is_skipped
     *
     * @param int $isSkipped
     * @return ImportReportInterface
     */
    public function setIsSkipped(int $isSkipped): ImportReportInterface;

    /**
     * Get is_error
     *
     * @return int
     */
    public function getIsError(): int;

    /**
     * Set is_error
     *
     * @param int $isError
     * @return ImportReportInterface
     */
    public function setIsError(int $isError): ImportReportInterface;

    /**
     * Get is_warning
     *
     * @return int
     */
    public function getIsWarning(): int;

    /**
     * Set is_warning
     *
     * @param int $isWarning
     * @return ImportReportInterface
     */
    public function setIsWarning(int $isWarning): ImportReportInterface;

    /**
     * Get is_missing
     *
     * @return int
     */
    public function getIsMissing(): int;

    /**
     * Set is_missing
     *
     * @param int $isMissing
     * @return ImportReportInterface
     */
    public function setIsMissing(int $isMissing): ImportReportInterface;

    /**
     * Get decision_code
     *
     * @return string|null
     */
    public function getDecisionCode(): ?string;

    /**
     * Set decision_code
     *
     * @param string|null $decisionCode
     * @return ImportReportInterface
     */
    public function setDecisionCode(?string $decisionCode): ImportReportInterface;

    /**
     * Get action_code
     *
     * @return string|null
     */
    public function getActionCode(): ?string;

    /**
     * Set action_code
     *
     * @param string|null $actionCode
     * @return ImportReportInterface
     */
    public function setActionCode(?string $actionCode): ImportReportInterface;

    /**
     * Get information
     *
     * @return string|null
     */
    public function getInformation(): ?string;

    /**
     * Set information
     *
     * @param string|null $information
     * @return ImportReportInterface
     */
    public function setInformation(?string $information): ImportReportInterface;

    /**
     * Get timestamp_last_ran
     *
     * @return string|null
     */
    public function getTimestampLastRan(): ?string;

    /**
     * Set timestamp_last_ran
     *
     * @param string|null $timestampLastRan
     * @return ImportReportInterface
     */
    public function setTimestampLastRan(?string $timestampLastRan): ImportReportInterface;

    /**
     * Get timestamp_last_update
     *
     * @return string|null
     */
    public function getTimestampLastUpdate(): ?string;

    /**
     * Set timestamp_last_update
     *
     * @param string|null $timestampLastUpdate
     * @return ImportReportInterface
     */
    public function setTimestampLastUpdate(?string $timestampLastUpdate): ImportReportInterface;

    /**
     * Get created_at
     *
     * @return string
     */
    public function getCreatedAt(): string;

    /**
     * Set created_at
     *
     * @param string $createdAt
     * @return ImportReportInterface
     */
    public function setCreatedAt(string $createdAt): ImportReportInterface;

    /**
     * Get updated_at
     *
     * @return string
     */
    public function getUpdatedAt(): string;

    /**
     * Set updated_at
     *
     * @param string $updatedAt
     * @return ImportReportInterface
     */
    public function setUpdatedAt(string $updatedAt): ImportReportInterface;
}
