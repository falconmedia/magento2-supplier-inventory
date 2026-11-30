<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Data;

use FalconMedia\SupplierInventory\Api\Data\ImportRunInterface;
use Magento\Framework\Api\AbstractExtensibleObject;

class ImportRun extends AbstractExtensibleObject implements ImportRunInterface
{
    public function getEntityId(): ?int
    {
        $value = $this->_get(self::ENTITY_ID);
        return $value === null ? null : (int)$value;
    }

    public function setEntityId(?int $entityId): ImportRunInterface
    {
        return $this->setData(self::ENTITY_ID, $entityId);
    }

    public function getSupplierId(): int
    {
        return (int)$this->_get(self::SUPPLIER_ID);
    }

    public function setSupplierId(int $supplierId): ImportRunInterface
    {
        return $this->setData(self::SUPPLIER_ID, $supplierId);
    }

    public function getSupplierName(): string
    {
        return (string)$this->_get(self::SUPPLIER_NAME);
    }

    public function setSupplierName(string $supplierName): ImportRunInterface
    {
        return $this->setData(self::SUPPLIER_NAME, $supplierName);
    }

    public function getStartedAt(): string
    {
        return (string)$this->_get(self::STARTED_AT);
    }

    public function setStartedAt(string $startedAt): ImportRunInterface
    {
        return $this->setData(self::STARTED_AT, $startedAt);
    }

    public function getFinishedAt(): ?string
    {
        $value = $this->_get(self::FINISHED_AT);
        return $value === null ? null : (string)$value;
    }

    public function setFinishedAt(?string $finishedAt): ImportRunInterface
    {
        return $this->setData(self::FINISHED_AT, $finishedAt);
    }

    public function getDurationSeconds(): ?int
    {
        $value = $this->_get(self::DURATION_SECONDS);
        return $value === null ? null : (int)$value;
    }

    public function setDurationSeconds(?int $durationSeconds): ImportRunInterface
    {
        return $this->setData(self::DURATION_SECONDS, $durationSeconds);
    }

    public function getStatus(): string
    {
        return (string)$this->_get(self::STATUS);
    }

    public function setStatus(string $status): ImportRunInterface
    {
        return $this->setData(self::STATUS, $status);
    }

    public function getTotalFeedRows(): int
    {
        return (int)$this->_get(self::TOTAL_FEED_ROWS);
    }

    public function setTotalFeedRows(int $totalFeedRows): ImportRunInterface
    {
        return $this->setData(self::TOTAL_FEED_ROWS, $totalFeedRows);
    }

    public function getMatchedRows(): int
    {
        return (int)$this->_get(self::MATCHED_ROWS);
    }

    public function setMatchedRows(int $matchedRows): ImportRunInterface
    {
        return $this->setData(self::MATCHED_ROWS, $matchedRows);
    }

    public function getUpdatedRows(): int
    {
        return (int)$this->_get(self::UPDATED_ROWS);
    }

    public function setUpdatedRows(int $updatedRows): ImportRunInterface
    {
        return $this->setData(self::UPDATED_ROWS, $updatedRows);
    }

    public function getSkippedRows(): int
    {
        return (int)$this->_get(self::SKIPPED_ROWS);
    }

    public function setSkippedRows(int $skippedRows): ImportRunInterface
    {
        return $this->setData(self::SKIPPED_ROWS, $skippedRows);
    }

    public function getWarningRows(): int
    {
        return (int)$this->_get(self::WARNING_ROWS);
    }

    public function setWarningRows(int $warningRows): ImportRunInterface
    {
        return $this->setData(self::WARNING_ROWS, $warningRows);
    }

    public function getMissingRows(): int
    {
        return (int)$this->_get(self::MISSING_ROWS);
    }

    public function setMissingRows(int $missingRows): ImportRunInterface
    {
        return $this->setData(self::MISSING_ROWS, $missingRows);
    }

    public function getErrorRows(): int
    {
        return (int)$this->_get(self::ERROR_ROWS);
    }

    public function setErrorRows(int $errorRows): ImportRunInterface
    {
        return $this->setData(self::ERROR_ROWS, $errorRows);
    }

    public function getCreatedAt(): string
    {
        return (string)$this->_get(self::CREATED_AT);
    }

    public function setCreatedAt(string $createdAt): ImportRunInterface
    {
        return $this->setData(self::CREATED_AT, $createdAt);
    }

    public function getUpdatedAt(): string
    {
        return (string)$this->_get(self::UPDATED_AT);
    }

    public function setUpdatedAt(string $updatedAt): ImportRunInterface
    {
        return $this->setData(self::UPDATED_AT, $updatedAt);
    }
}

