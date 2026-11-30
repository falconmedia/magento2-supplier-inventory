<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\EntityManager\MetadataPool;
use RuntimeException;
use Throwable;

/**
 * Reads catalog products by SKU prefix and writes the global cost attribute without a product save.
 */
class ProductCostResource
{
    private const COST_ATTRIBUTE = 'cost';
    private const CHUNK_SIZE = 500;

    /** @var ResourceConnection */
    private $resourceConnection;

    /** @var MetadataPool */
    private $metadataPool;

    /** @var int|null */
    private $costAttributeId;

    /**
     * @param ResourceConnection $resourceConnection
     * @param MetadataPool $metadataPool
     */
    public function __construct(ResourceConnection $resourceConnection, MetadataPool $metadataPool)
    {
        $this->resourceConnection = $resourceConnection;
        $this->metadataPool = $metadataPool;
    }

    /**
     * Products whose SKU starts with the prefix, with the SKUs of all their configurable parents.
     *
     * @param string $skuPrefix
     *
     * @return array[] Each: link_id, sku, type_id, parent_skus (string[])
     */
    public function getProductsBySkuPrefix(string $skuPrefix): array
    {
        if ($skuPrefix === '') {
            return [];
        }
        $connection = $this->resourceConnection->getConnection();
        $linkField = $this->getLinkField();
        $entityTable = $this->resourceConnection->getTableName('catalog_product_entity');

        $select = $connection->select()
            ->from(['e' => $entityTable], ['link_id' => 'e.' . $linkField, 'sku', 'type_id'])
            ->joinLeft(
                ['sl' => $this->resourceConnection->getTableName('catalog_product_super_link')],
                'sl.product_id = e.entity_id',
                []
            )
            ->joinLeft(['p' => $entityTable], 'p.' . $linkField . ' = sl.parent_id', ['parent_sku' => 'p.sku'])
            ->where('e.sku LIKE ?', addcslashes($skuPrefix, '\\%_') . '%')
            ->order('e.entity_id');

        // A simple linked to several parents comes back once per parent.
        $products = [];
        foreach ($connection->fetchAll($select) as $row) {
            $linkId = (int)$row['link_id'];
            if (!isset($products[$linkId])) {
                $products[$linkId] = [
                    'link_id' => $linkId,
                    'sku' => (string)$row['sku'],
                    'type_id' => (string)$row['type_id'],
                    'parent_skus' => [],
                ];
            }
            if ($row['parent_sku'] !== null && $row['parent_sku'] !== '') {
                $products[$linkId]['parent_skus'][] = (string)$row['parent_sku'];
            }
        }

        return array_values($products);
    }

    /**
     * Current store 0 cost per product link id; products without a value are absent.
     *
     * @param int[] $linkIds
     *
     * @return float[] Keyed by link id
     */
    public function getCosts(array $linkIds): array
    {
        if (!$linkIds) {
            return [];
        }
        $attributeId = $this->getCostAttributeId();
        $connection = $this->resourceConnection->getConnection();
        $linkField = $this->getLinkField();
        $costs = [];
        foreach (array_chunk($linkIds, self::CHUNK_SIZE) as $chunk) {
            $select = $connection->select()
                ->from($this->resourceConnection->getTableName('catalog_product_entity_decimal'), [$linkField, 'value'])
                ->where('attribute_id = ?', $attributeId)
                ->where('store_id = ?', 0)
                ->where($linkField . ' IN (?)', $chunk);
            foreach ($connection->fetchPairs($select) as $linkId => $value) {
                if ($value !== null) {
                    $costs[(int)$linkId] = (float)$value;
                }
            }
        }

        return $costs;
    }

    /**
     * Write store 0 cost values; cost is not part of the price index, so no reindex is needed.
     *
     * @param float[] $costs Keyed by link id
     *
     * @return void
     */
    public function saveCosts(array $costs): void
    {
        if (!$costs) {
            return;
        }
        $attributeId = $this->getCostAttributeId();
        $connection = $this->resourceConnection->getConnection();
        $linkField = $this->getLinkField();
        $table = $this->resourceConnection->getTableName('catalog_product_entity_decimal');

        $connection->beginTransaction();
        try {
            foreach (array_chunk($costs, self::CHUNK_SIZE, true) as $chunk) {
                $rows = [];
                foreach ($chunk as $linkId => $cost) {
                    $rows[] = [
                        'attribute_id' => $attributeId,
                        'store_id' => 0,
                        $linkField => (int)$linkId,
                        'value' => $cost,
                    ];
                }
                $connection->insertOnDuplicate($table, $rows, ['value']);
            }
            $connection->commit();
        } catch (Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
    }

    /**
     * Attribute id of the product cost attribute.
     *
     * @return int
     * @throws RuntimeException When the attribute does not exist
     */
    private function getCostAttributeId(): int
    {
        if ($this->costAttributeId === null) {
            $connection = $this->resourceConnection->getConnection();
            $select = $connection->select()
                ->from(['ea' => $this->resourceConnection->getTableName('eav_attribute')], 'attribute_id')
                ->join(
                    ['et' => $this->resourceConnection->getTableName('eav_entity_type')],
                    'et.entity_type_id = ea.entity_type_id',
                    []
                )
                ->where('et.entity_type_code = ?', 'catalog_product')
                ->where('ea.attribute_code = ?', self::COST_ATTRIBUTE);
            $attributeId = (int)$connection->fetchOne($select);
            if ($attributeId <= 0) {
                throw new RuntimeException('Product attribute "cost" does not exist');
            }
            $this->costAttributeId = $attributeId;
        }

        return $this->costAttributeId;
    }

    /**
     * Column that links EAV values to products: entity_id, or row_id on staging editions.
     *
     * @return string
     */
    private function getLinkField(): string
    {
        return $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
    }
}
