<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

interface ImportRunInterface extends ExtensibleDataInterface
{
    public const ENTITY_ID = 'entity_id';
    public const SUPPLIER_ID = 'supplier_id';
    public const SUPPLIER_NAME = 'supplier_name';
    public const STARTED_AT = 'started_at';
    public const FINISHED_AT = 'finished_at';
    public const DURATION_SECONDS = 'duration_seconds';
    public const STATUS = 'status';
    public const TOTAL_FEED_ROWS = 'total_feed_rows';
    public const MATCHED_ROWS = 'matched_rows';
    public const UPDATED_ROWS = 'updated_rows';
    public const SKIPPED_ROWS = 'skipped_rows';
    public const WARNING_ROWS = 'warning_rows';
    public const MISSING_ROWS = 'missing_rows';
    public const ERROR_ROWS = 'error_rows';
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
     * @return ImportRunInterface
     */
    public function setEntityId(?int $entityId): ImportRunInterface;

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
     * @return ImportRunInterface
     */
    public function setSupplierId(int $supplierId): ImportRunInterface;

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
     * @return ImportRunInterface
     */
    public function setSupplierName(string $supplierName): ImportRunInterface;

    /**
     * Get started_at
     *
     * @return string
     */
    public function getStartedAt(): string;

    /**
     * Set started_at
     *
     * @param string $startedAt
     * @return ImportRunInterface
     */
    public function setStartedAt(string $startedAt): ImportRunInterface;

    /**
     * Get finished_at
     *
     * @return string|null
     */
    public function getFinishedAt(): ?string;

    /**
     * Set finished_at
     *
     * @param string|null $finishedAt
     * @return ImportRunInterface
     */
    public function setFinishedAt(?string $finishedAt): ImportRunInterface;

    /**
     * Get duration_seconds
     *
     * @return int|null
     */
    public function getDurationSeconds(): ?int;

    /**
     * Set duration_seconds
     *
     * @param int|null $durationSeconds
     * @return ImportRunInterface
     */
    public function setDurationSeconds(?int $durationSeconds): ImportRunInterface;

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
     * @return ImportRunInterface
     */
    public function setStatus(string $status): ImportRunInterface;

    /**
     * Get total_feed_rows
     *
     * @return int
     */
    public function getTotalFeedRows(): int;

    /**
     * Set total_feed_rows
     *
     * @param int $totalFeedRows
     * @return ImportRunInterface
     */
    public function setTotalFeedRows(int $totalFeedRows): ImportRunInterface;

    /**
     * Get matched_rows
     *
     * @return int
     */
    public function getMatchedRows(): int;

    /**
     * Set matched_rows
     *
     * @param int $matchedRows
     * @return ImportRunInterface
     */
    public function setMatchedRows(int $matchedRows): ImportRunInterface;

    /**
     * Get updated_rows
     *
     * @return int
     */
    public function getUpdatedRows(): int;

    /**
     * Set updated_rows
     *
     * @param int $updatedRows
     * @return ImportRunInterface
     */
    public function setUpdatedRows(int $updatedRows): ImportRunInterface;

    /**
     * Get skipped_rows
     *
     * @return int
     */
    public function getSkippedRows(): int;

    /**
     * Set skipped_rows
     *
     * @param int $skippedRows
     * @return ImportRunInterface
     */
    public function setSkippedRows(int $skippedRows): ImportRunInterface;

    /**
     * Get warning_rows
     *
     * @return int
     */
    public function getWarningRows(): int;

    /**
     * Set warning_rows
     *
     * @param int $warningRows
     * @return ImportRunInterface
     */
    public function setWarningRows(int $warningRows): ImportRunInterface;

    /**
     * Get missing_rows
     *
     * @return int
     */
    public function getMissingRows(): int;

    /**
     * Set missing_rows
     *
     * @param int $missingRows
     * @return ImportRunInterface
     */
    public function setMissingRows(int $missingRows): ImportRunInterface;

    /**
     * Get error_rows
     *
     * @return int
     */
    public function getErrorRows(): int;

    /**
     * Set error_rows
     *
     * @param int $errorRows
     * @return ImportRunInterface
     */
    public function setErrorRows(int $errorRows): ImportRunInterface;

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
     * @return ImportRunInterface
     */
    public function setCreatedAt(string $createdAt): ImportRunInterface;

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
     * @return ImportRunInterface
     */
    public function setUpdatedAt(string $updatedAt): ImportRunInterface;
}
