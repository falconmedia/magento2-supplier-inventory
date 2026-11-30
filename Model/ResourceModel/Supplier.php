<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Supplier extends AbstractDb
{
    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('falconmedia_supplierinventory_supplier', 'supplier_id');
    }

    /**
     * Switch cron imports on or off for the given suppliers with one UPDATE, so no other column is rewritten.
     *
     * @param int[] $supplierIds
     * @param bool $enabled
     *
     * @return int Number of changed rows
     */
    public function updateIncludeInCron(array $supplierIds, bool $enabled): int
    {
        $supplierIds = array_values(array_unique(array_filter(array_map('intval', $supplierIds))));
        if ($supplierIds === []) {
            return 0;
        }

        return $this->getConnection()->update(
            $this->getMainTable(),
            ['include_in_cron' => $enabled ? 1 : 0],
            ['supplier_id IN (?)' => $supplierIds]
        );
    }

    /**
     * Write cost crawl state columns directly, without loading or saving the full supplier.
     *
     * @param int $supplierId
     * @param array $state Column => value
     *
     * @return void
     */
    public function updateCostCrawlState(int $supplierId, array $state): void
    {
        $allowed = [
            'cost_crawl_run_requested',
            'cost_crawl_last_run_at',
            'cost_crawl_last_status',
            'cost_crawl_last_message',
        ];
        $state = array_intersect_key($state, array_flip($allowed));
        if ($supplierId <= 0 || !$state) {
            return;
        }

        $this->getConnection()->update($this->getMainTable(), $state, ['supplier_id = ?' => $supplierId]);
    }

    /**
     * Whether a supplier row exists.
     *
     * @param int $supplierId
     *
     * @return bool
     */
    public function supplierExists(int $supplierId): bool
    {
        if ($supplierId <= 0) {
            return false;
        }
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['supplier_id'])
            ->where('supplier_id = ?', $supplierId);

        return (bool)$connection->fetchOne($select);
    }
}
