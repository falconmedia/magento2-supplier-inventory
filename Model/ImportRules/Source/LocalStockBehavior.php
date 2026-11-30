<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ImportRules\Source;

use Magento\Framework\Data\OptionSourceInterface;

class LocalStockBehavior implements OptionSourceInterface
{
    public const DO_NOTHING = 'do_nothing';
    public const UPDATE_SUPPLIER_STOCK_ONLY = 'update_supplier_stock_only';
    public const UPDATE_SUPPLIER_AND_STOCK = 'update_supplier_and_stock';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::DO_NOTHING, 'label' => __('Do nothing')],
            ['value' => self::UPDATE_SUPPLIER_STOCK_ONLY, 'label' => __('Update supplier stock only')],
            ['value' => self::UPDATE_SUPPLIER_AND_STOCK, 'label' => __('Update supplier and supplier stock')],
        ];
    }
}

