<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Product;

use FalconMedia\SupplierInventory\Api\MagentoProductDataProviderInterface;
use Magento\Framework\App\ResourceConnection;
use Zend_Db_Expr;

class MagentoProductDataProvider implements MagentoProductDataProviderInterface
{
    private const DEFAULT_CHUNK_SIZE = 500;

    /** @var ResourceConnection */
    private $resourceConnection;

    public function __construct(ResourceConnection $resourceConnection)
    {
        $this->resourceConnection = $resourceConnection;
    }

    public function getBySkus(array $skus, int $storeId = 0): array
    {
        $skus = array_values(
            array_unique(
                array_filter(
                    array_map('strval', $skus),
                    static function ($s) {
                        return $s !== '';
                    }
                )
            )
        );
        if (!$skus) {
            return [];
        }

        $conn = $this->resourceConnection->getConnection();

        $productEntityTypeId = (int)$conn->fetchOne(
            $conn->select()
                ->from($this->resourceConnection->getTableName('eav_entity_type'), 'entity_type_id')
                ->where('entity_type_code = ?', 'catalog_product')
                ->limit(1)
        );

        $attributeMeta = $this->getProductAttributeMeta(['supplier', 'supplier_stock']);
        $supplierAttrId = $attributeMeta['supplier']['attribute_id'] ?? null;
        $supplierStockAttrId = $attributeMeta['supplier_stock']['attribute_id'] ?? null;
        $eavOptionTable = $this->resourceConnection->getTableName('eav_attribute_option');
        $eavOptionValueTable = $this->resourceConnection->getTableName('eav_attribute_option_value');

        $result = [];
        foreach (array_chunk($skus, self::DEFAULT_CHUNK_SIZE) as $chunk) {
            $select = $conn->select()
                ->from(['e' => $this->resourceConnection->getTableName('catalog_product_entity')], [
                    'product_id' => 'entity_id',
                    'sku' => 'sku',
                    'product_type' => 'type_id',
                ])
                ->joinLeft(
                    ['eas' => $this->resourceConnection->getTableName('eav_attribute_set')],
                    $conn->quoteInto(
                        'eas.attribute_set_id = e.attribute_set_id AND eas.entity_type_id = ?',
                        $productEntityTypeId
                    ),
                    ['attribute_set_code' => 'attribute_set_name']
                )
                ->joinLeft(
                    ['si' => $this->resourceConnection->getTableName('cataloginventory_stock_item')],
                    'si.product_id = e.entity_id AND si.stock_id = 1',
                    [
                        'qty' => 'si.qty',
                        'is_in_stock' => 'si.is_in_stock',
                        'backorders' => 'si.backorders',
                    ]
                )
                ->where('e.sku IN (?)', $chunk);

            if ($supplierAttrId) {
                $select->joinLeft(
                    ['asup' => $this->resourceConnection->getTableName('catalog_product_entity_int')],
                    $conn->quoteInto('asup.entity_id = e.entity_id AND asup.attribute_id = ? AND asup.store_id = 0', (int)$supplierAttrId),
                    ['supplier_option_id' => 'asup.value']
                );
                $select->joinLeft(
                    ['sopt' => $eavOptionTable],
                    $conn->quoteInto('sopt.option_id = asup.value AND sopt.attribute_id = ?', (int)$supplierAttrId),
                    []
                );
                $select->joinLeft(
                    ['soptv' => $eavOptionValueTable],
                    'soptv.option_id = sopt.option_id AND soptv.store_id = 0',
                    ['supplier_option_admin_value' => 'soptv.value']
                );
            } else {
                $select->columns([
                    'supplier_option_id' => new Zend_Db_Expr('NULL'),
                    'supplier_option_admin_value' => new Zend_Db_Expr('NULL'),
                ]);
            }

            if ($supplierStockAttrId) {
                $select->joinLeft(
                    ['astock' => $this->resourceConnection->getTableName('catalog_product_entity_varchar')],
                    $conn->quoteInto('astock.entity_id = e.entity_id AND astock.attribute_id = ? AND astock.store_id = 0', (int)$supplierStockAttrId),
                    ['supplier_stock' => 'astock.value']
                );
            } else {
                $select->columns(['supplier_stock' => new Zend_Db_Expr('NULL')]);
            }

            $rows = $conn->fetchAll($select);
            foreach ($rows as $row) {
                $sku = (string)($row['sku'] ?? '');
                if ($sku === '') {
                    continue;
                }

                $supplierOptionId = isset($row['supplier_option_id']) && $row['supplier_option_id'] !== null
                    ? (int)$row['supplier_option_id']
                    : null;
                $adminOptionValue = isset($row['supplier_option_admin_value'])
                    ? trim((string)$row['supplier_option_admin_value'])
                    : '';
                $supplierOwnerId = null;
                if ($adminOptionValue !== '' && ctype_digit($adminOptionValue)) {
                    $supplierOwnerId = (int)$adminOptionValue;
                }

                $result[$sku] = [
                    'product_id' => (int)($row['product_id'] ?? 0),
                    'sku' => $sku,
                    'product_type' => isset($row['product_type']) ? (string)$row['product_type'] : '',
                    'attribute_set_code' => isset($row['attribute_set_code']) ? (string)$row['attribute_set_code'] : '',
                    'qty' => isset($row['qty']) ? (float)$row['qty'] : null,
                    'is_in_stock' => isset($row['is_in_stock']) ? (int)$row['is_in_stock'] : null,
                    'backorders' => isset($row['backorders']) ? (int)$row['backorders'] : null,
                    'supplier_option_id' => $supplierOptionId,
                    'supplier_owner_id' => $supplierOwnerId,
                    'supplier_stock' => isset($row['supplier_stock']) ? (string)$row['supplier_stock'] : null,
                ];
            }
        }

        return $result;
    }

    /**
     * @param string[] $attributeCodes
     * @return array<string, array{attribute_id:int, backend_type:string}>
     */
    private function getProductAttributeMeta(array $attributeCodes): array
    {
        $conn = $this->resourceConnection->getConnection();

        $select = $conn->select()
            ->from(['ea' => $this->resourceConnection->getTableName('eav_attribute')], [
                'attribute_code',
                'attribute_id',
                'backend_type',
            ])
            ->join(
                ['et' => $this->resourceConnection->getTableName('eav_entity_type')],
                'et.entity_type_id = ea.entity_type_id',
                []
            )
            ->where('et.entity_type_code = ?', 'catalog_product')
            ->where('ea.attribute_code IN (?)', $attributeCodes);

        $rows = $conn->fetchAll($select);
        $meta = [];
        foreach ($rows as $row) {
            $code = (string)$row['attribute_code'];
            $meta[$code] = [
                'attribute_id' => (int)$row['attribute_id'],
                'backend_type' => (string)$row['backend_type'],
            ];
        }

        return $meta;
    }
}

