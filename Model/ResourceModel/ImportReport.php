<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class ImportReport extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('fm_supplier_import_reports', 'entity_id');
    }
}

