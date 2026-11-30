<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Data;

use FalconMedia\SupplierInventory\Api\Data\ImportRuleInterface;
use Magento\Framework\Api\AbstractExtensibleObject;

class ImportRule extends AbstractExtensibleObject implements ImportRuleInterface
{
    public function getEntityId(): ?int
    {
        $value = $this->_get(self::ENTITY_ID);
        return $value === null ? null : (int)$value;
    }

    public function setEntityId(?int $entityId): ImportRuleInterface
    {
        return $this->setData(self::ENTITY_ID, $entityId);
    }

    public function getSupplierId(): int
    {
        return (int)$this->_get(self::SUPPLIER_ID);
    }

    public function setSupplierId(int $supplierId): ImportRuleInterface
    {
        return $this->setData(self::SUPPLIER_ID, $supplierId);
    }

    public function getConflictSupplierPolicy(): string
    {
        return (string)$this->_get(self::CONFLICT_SUPPLIER_POLICY);
    }

    public function setConflictSupplierPolicy(string $policy): ImportRuleInterface
    {
        return $this->setData(self::CONFLICT_SUPPLIER_POLICY, $policy);
    }

    public function getLocalStockBehavior(): string
    {
        return (string)$this->_get(self::LOCAL_STOCK_BEHAVIOR);
    }

    public function setLocalStockBehavior(string $behavior): ImportRuleInterface
    {
        return $this->setData(self::LOCAL_STOCK_BEHAVIOR, $behavior);
    }

    public function getUnchangedStatusSupplierStockPolicy(): string
    {
        return (string)$this->_get(self::UNCHANGED_STATUS_SUPPLIER_STOCK_POLICY);
    }

    public function setUnchangedStatusSupplierStockPolicy(string $policy): ImportRuleInterface
    {
        return $this->setData(self::UNCHANGED_STATUS_SUPPLIER_STOCK_POLICY, $policy);
    }

    public function getSupplierAvailableBackorders(): int
    {
        return (int)$this->_get(self::SUPPLIER_AVAILABLE_BACKORDERS);
    }

    public function setSupplierAvailableBackorders(int $value): ImportRuleInterface
    {
        return $this->setData(self::SUPPLIER_AVAILABLE_BACKORDERS, $value);
    }

    public function getOutOfStockBackorders(): int
    {
        return (int)$this->_get(self::OUT_OF_STOCK_BACKORDERS);
    }

    public function setOutOfStockBackorders(int $value): ImportRuleInterface
    {
        return $this->setData(self::OUT_OF_STOCK_BACKORDERS, $value);
    }

    public function getIsActive(): int
    {
        return (int)$this->_get(self::IS_ACTIVE);
    }

    public function setIsActive(int $isActive): ImportRuleInterface
    {
        return $this->setData(self::IS_ACTIVE, $isActive);
    }
}

