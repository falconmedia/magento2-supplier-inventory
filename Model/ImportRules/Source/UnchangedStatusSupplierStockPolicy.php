<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ImportRules\Source;

use Magento\Framework\Data\OptionSourceInterface;

class UnchangedStatusSupplierStockPolicy implements OptionSourceInterface
{
    /**
     * Alias for "no update" when status is unchanged.
     */
    public const DO_NOTHING = 'do_nothing';

    public const STATUS_AND_SUPPLIER_STOCK = 'status_and_supplier_stock';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::DO_NOTHING, 'label' => __('Do nothing (skip when status is unchanged)')],
            ['value' => self::STATUS_AND_SUPPLIER_STOCK, 'label' => __('Update supplier stock when status is unchanged')],
        ];
    }
}

