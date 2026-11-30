<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\Grid;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

/**
 * Supplier grid collection that never selects the encrypted portal password.
 */
class Collection extends SearchResult
{
    /**
     * Columns that must not reach the grid JSON.
     *
     * @var string[]
     */
    private $excludedColumns = [SupplierInterface::SUPPLIER_PORTAL_PASSWORD];

    /**
     * @inheritdoc
     */
    protected function _initSelect()
    {
        parent::_initSelect();

        $columns = array_diff(
            array_keys($this->getConnection()->describeTable($this->getMainTable())),
            $this->excludedColumns
        );
        $this->getSelect()->reset(Select::COLUMNS)->columns(array_values($columns), 'main_table');

        return $this;
    }
}
