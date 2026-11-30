<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class ImportRule extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('fm_supplier_import_rules', 'entity_id');
    }
}

