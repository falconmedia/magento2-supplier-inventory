<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Product\Attribute\Source;

use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\CollectionFactory as SupplierCollectionFactory;
use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;

/**
 * Options of the product "supplier" attribute: the option value is the supplier_id of the supplier table.
 */
class Supplier extends AbstractSource
{
    public function __construct(
        private readonly SupplierCollectionFactory $supplierCollectionFactory
    ) {
    }

    /**
     * @return array<int, array{value: string, label: \Magento\Framework\Phrase|string}>
     */
    public function getAllOptions()
    {
        if (is_array($this->_options) && $this->_options !== []) {
            return $this->_options;
        }

        $options = [
            ['value' => '', 'label' => __('Please Select')],
        ];

        $collection = $this->supplierCollectionFactory->create();
        $collection->addFieldToSelect(['supplier_id', 'supplier_name']);
        $collection->setOrder('supplier_name', 'ASC');

        foreach ($collection as $supplier) {
            $supplierId = (string)$supplier->getData('supplier_id');
            $supplierName = (string)$supplier->getData('supplier_name');
            if ($supplierId === '' || $supplierName === '') {
                continue;
            }
            $options[] = ['value' => $supplierId, 'label' => $supplierName];
        }

        $this->_options = $options;

        return $this->_options;
    }

    /**
     * Supplier name for a supplier id, false when no supplier has that id.
     *
     * The parent falls back to the option at array index $value, which returns an option array
     * for ids of deleted suppliers.
     *
     * @param string|int|null $value
     * @return string|false
     */
    public function getOptionText($value)
    {
        if ($value === null || $value === '') {
            return false;
        }

        foreach ($this->getAllOptions() as $option) {
            if ((string)$option['value'] === (string)$value) {
                return (string)$option['label'];
            }
        }

        return false;
    }
}
