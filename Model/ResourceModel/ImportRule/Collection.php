<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ResourceModel\ImportRule;

use FalconMedia\SupplierInventory\Model\ImportRule as Model;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportRule as ResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected $_idFieldName = 'entity_id';

    protected function _construct(): void
    {
        $this->_init(Model::class, ResourceModel::class);
    }
}

