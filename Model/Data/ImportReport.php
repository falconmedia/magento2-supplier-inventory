<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Data;

use FalconMedia\SupplierInventory\Api\Data\ImportReportInterface;
use Magento\Framework\Api\AbstractExtensibleObject;

class ImportReport extends AbstractExtensibleObject implements ImportReportInterface
{
    public function getEntityId(): ?int
    {
        $value = $this->_get(self::ENTITY_ID);
        return $value === null ? null : (int)$value;
    }

    public function setEntityId(?int $entityId): ImportReportInterface
    {
        return $this->setData(self::ENTITY_ID, $entityId);
    }

    public function getRunId(): int
    {
        return (int)$this->_get(self::RUN_ID);
    }

    public function setRunId(int $runId): ImportReportInterface
    {
        return $this->setData(self::RUN_ID, $runId);
    }

    public function getSupplierId(): int
    {
        return (int)$this->_get(self::SUPPLIER_ID);
    }

    public function setSupplierId(int $supplierId): ImportReportInterface
    {
        return $this->setData(self::SUPPLIER_ID, $supplierId);
    }

    public function getSupplierName(): string
    {
        return (string)$this->_get(self::SUPPLIER_NAME);
    }

    public function setSupplierName(string $supplierName): ImportReportInterface
    {
        return $this->setData(self::SUPPLIER_NAME, $supplierName);
    }

    public function getProductId(): ?int
    {
        $value = $this->_get(self::PRODUCT_ID);
        return $value === null ? null : (int)$value;
    }

    public function setProductId(?int $productId): ImportReportInterface
    {
        return $this->setData(self::PRODUCT_ID, $productId);
    }

    public function getSku(): string
    {
        return (string)$this->_get(self::SKU);
    }

    public function setSku(string $sku): ImportReportInterface
    {
        return $this->setData(self::SKU, $sku);
    }

    public function getStatus(): string
    {
        return (string)$this->_get(self::STATUS);
    }

    public function setStatus(string $status): ImportReportInterface
    {
        return $this->setData(self::STATUS, $status);
    }

    public function getStoreQty(): ?string
    {
        $value = $this->_get(self::STORE_QTY);
        return $value === null ? null : (string)$value;
    }

    public function setStoreQty(?string $storeQty): ImportReportInterface
    {
        return $this->setData(self::STORE_QTY, $storeQty);
    }

    public function getSupplierQty(): ?string
    {
        $value = $this->_get(self::SUPPLIER_QTY);
        return $value === null ? null : (string)$value;
    }

    public function setSupplierQty(?string $supplierQty): ImportReportInterface
    {
        return $this->setData(self::SUPPLIER_QTY, $supplierQty);
    }

    public function getIsSkipped(): int
    {
        return (int)$this->_get(self::IS_SKIPPED);
    }

    public function setIsSkipped(int $isSkipped): ImportReportInterface
    {
        return $this->setData(self::IS_SKIPPED, $isSkipped);
    }

    public function getIsError(): int
    {
        return (int)$this->_get(self::IS_ERROR);
    }

    public function setIsError(int $isError): ImportReportInterface
    {
        return $this->setData(self::IS_ERROR, $isError);
    }

    public function getIsWarning(): int
    {
        return (int)$this->_get(self::IS_WARNING);
    }

    public function setIsWarning(int $isWarning): ImportReportInterface
    {
        return $this->setData(self::IS_WARNING, $isWarning);
    }

    public function getIsMissing(): int
    {
        return (int)$this->_get(self::IS_MISSING);
    }

    public function setIsMissing(int $isMissing): ImportReportInterface
    {
        return $this->setData(self::IS_MISSING, $isMissing);
    }

    public function getDecisionCode(): ?string
    {
        $value = $this->_get(self::DECISION_CODE);
        return $value === null ? null : (string)$value;
    }

    public function setDecisionCode(?string $decisionCode): ImportReportInterface
    {
        return $this->setData(self::DECISION_CODE, $decisionCode);
    }

    public function getActionCode(): ?string
    {
        $value = $this->_get(self::ACTION_CODE);
        return $value === null ? null : (string)$value;
    }

    public function setActionCode(?string $actionCode): ImportReportInterface
    {
        return $this->setData(self::ACTION_CODE, $actionCode);
    }

    public function getInformation(): ?string
    {
        $value = $this->_get(self::INFORMATION);
        return $value === null ? null : (string)$value;
    }

    public function setInformation(?string $information): ImportReportInterface
    {
        return $this->setData(self::INFORMATION, $information);
    }

    public function getTimestampLastRan(): ?string
    {
        $value = $this->_get(self::TIMESTAMP_LAST_RAN);
        return $value === null ? null : (string)$value;
    }

    public function setTimestampLastRan(?string $timestampLastRan): ImportReportInterface
    {
        return $this->setData(self::TIMESTAMP_LAST_RAN, $timestampLastRan);
    }

    public function getTimestampLastUpdate(): ?string
    {
        $value = $this->_get(self::TIMESTAMP_LAST_UPDATE);
        return $value === null ? null : (string)$value;
    }

    public function setTimestampLastUpdate(?string $timestampLastUpdate): ImportReportInterface
    {
        return $this->setData(self::TIMESTAMP_LAST_UPDATE, $timestampLastUpdate);
    }

    public function getCreatedAt(): string
    {
        return (string)$this->_get(self::CREATED_AT);
    }

    public function setCreatedAt(string $createdAt): ImportReportInterface
    {
        return $this->setData(self::CREATED_AT, $createdAt);
    }

    public function getUpdatedAt(): string
    {
        return (string)$this->_get(self::UPDATED_AT);
    }

    public function setUpdatedAt(string $updatedAt): ImportReportInterface
    {
        return $this->setData(self::UPDATED_AT, $updatedAt);
    }
}

