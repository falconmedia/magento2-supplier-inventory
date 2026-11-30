<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ResourceModel\Product;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\ResourceConnection;

/**
 * Loads the children of configurable products that can be sold in the current store, in two queries.
 */
class SaleableChildren
{
    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var CollectionFactory
     */
    private $collectionFactory;

    /**
     * @param ResourceConnection $resourceConnection
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(ResourceConnection $resourceConnection, CollectionFactory $collectionFactory)
    {
        $this->resourceConnection = $resourceConnection;
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * Child product ids keyed by parent product id; parents without saleable children are left out.
     *
     * @param int[] $parentIds
     * @return array<int, int[]>
     */
    public function getChildIds(array $parentIds): array
    {
        $parentIds = array_values(array_unique(array_filter(array_map('intval', $parentIds))));

        if (!$parentIds) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(
                ['link' => $this->resourceConnection->getTableName('catalog_product_super_link')],
                ['parent_id', 'product_id']
            )
            ->join(
                ['stock' => $this->resourceConnection->getTableName('cataloginventory_stock_status')],
                'stock.product_id = link.product_id',
                []
            )
            ->where('link.parent_id IN (?)', $parentIds)
            ->where('stock.stock_status = ?', 1)
            ->where('stock.website_id = ?', 0);

        $rows = $connection->fetchAll($select);

        if (!$rows) {
            return [];
        }

        $enabledIds = array_flip($this->filterEnabledInStore(array_column($rows, 'product_id')));
        $result = [];

        foreach ($rows as $row) {
            if (isset($enabledIds[(int) $row['product_id']])) {
                $result[(int) $row['parent_id']][] = (int) $row['product_id'];
            }
        }

        return $result;
    }

    /**
     * The given products that are enabled and assigned to the website of the current store.
     *
     * @param array<int|string> $productIds
     * @return int[]
     */
    private function filterEnabledInStore(array $productIds): array
    {
        $collection = $this->collectionFactory->create();
        $collection->setFlag('has_stock_status_filter', true);
        $collection->addStoreFilter()
            ->addIdFilter($productIds)
            ->addAttributeToFilter('status', ['eq' => Status::STATUS_ENABLED]);

        return array_map('intval', $collection->getAllIds());
    }
}
