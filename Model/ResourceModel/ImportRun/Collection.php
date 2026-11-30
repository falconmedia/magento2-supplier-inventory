<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ResourceModel\ImportRun;

use FalconMedia\SupplierInventory\Model\ImportRun as Model;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportRun as ResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected $_idFieldName = 'entity_id';

    protected function _construct(): void
    {
        $this->_init(Model::class, ResourceModel::class);
    }
}

