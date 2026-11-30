<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ResourceModel\ImportReport;

use FalconMedia\SupplierInventory\Model\ImportReport as Model;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportReport as ResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected $_idFieldName = 'entity_id';

    protected function _construct(): void
    {
        $this->_init(Model::class, ResourceModel::class);
    }
}

