<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Data;

use FalconMedia\SupplierInventory\Api\Data\SupplierPolicyInterface;
use Magento\Framework\Api\AbstractExtensibleObject;

class SupplierPolicy extends AbstractExtensibleObject implements SupplierPolicyInterface
{
    public function getConflictSupplierPolicy(): string
    {
        return (string)$this->_get(self::CONFLICT_SUPPLIER_POLICY);
    }

    public function getLocalStockBehavior(): string
    {
        return (string)$this->_get(self::LOCAL_STOCK_BEHAVIOR);
    }

    public function getUnchangedStatusSupplierStockPolicy(): string
    {
        return (string)$this->_get(self::UNCHANGED_STATUS_SUPPLIER_STOCK_POLICY);
    }

    public function getMinStockQty(): int
    {
        return (int)$this->_get(self::MIN_STOCK_QTY);
    }

    public function getSupplierAvailableBackorders(): int
    {
        return (int)$this->_get(self::SUPPLIER_AVAILABLE_BACKORDERS);
    }

    public function getOutOfStockBackorders(): int
    {
        return (int)$this->_get(self::OUT_OF_STOCK_BACKORDERS);
    }

    public function getIsActive(): int
    {
        return (int)$this->_get(self::IS_ACTIVE);
    }
}

