<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Supplier;

use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\FlagManager;

/**
 * Converts product "supplier" values from the former fixed option list to supplier_id values.
 *
 * Only correct on a database that still uses the fixed list; it cannot detect that itself, so it is run
 * by hand after a dry run and refuses a second run.
 */
class LegacyAttributeValueRemapper
{
    public const ACTION_MAP = 'map';
    public const ACTION_DELETE = 'delete';
    public const ACTION_KEEP = 'keep';

    public const FLAG_CODE = 'falconmedia_supplier_legacy_remap';

    private const LEGACY_PATCH_NAME =
        'FalconMedia\\SupplierInventory\\Setup\\Patch\\Data\\RemapLegacySupplierAttributeValues';

    /**
     * Option values of the former fixed source model, keyed by stored value.
     */
    public const LEGACY_OPTIONS = [
        1 => 'Legacy supplier 1',
        2 => 'Legacy supplier 2',
        3 => 'Legacy supplier 3',
        4 => 'Legacy supplier 4',
        5 => 'Legacy supplier 5',
        6 => 'Legacy supplier 6',
        7 => 'Legacy supplier 7',
        8 => 'Legacy supplier 8',
        9 => 'Legacy supplier 9',
        10 => 'Legacy supplier 10',
        11 => 'Legacy supplier 11',
    ];

    private const SUPPLIER_TABLE = 'falconmedia_supplierinventory_supplier';

    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly EavConfig $eavConfig,
        private readonly FlagManager $flagManager
    ) {
    }

    public function isApplied(): bool
    {
        if ($this->flagManager->getFlagData(self::FLAG_CODE)) {
            return true;
        }
        // The data patch RemapLegacySupplierAttributeValues performed the same remap.
        $connection = $this->resourceConnection->getConnection();
        return (bool)$connection->fetchOne(
            $connection->select()
                ->from($this->resourceConnection->getTableName('patch_list'), ['patch_id'])
                ->where('patch_name = ?', self::LEGACY_PATCH_NAME)
        );
    }

    /**
     * Lists every stored value with its row count and what applying would do with it.
     *
     * @return list<array{value: ?int, rows: int, legacy_name: ?string, action: string,
     *     target_id: ?int, target_name: ?string}>
     * @throws LocalizedException
     */
    public function plan(): array
    {
        [$attributeId, $table] = $this->getAttributeStorage();
        $suppliers = $this->getSuppliersByName();
        $connection = $this->resourceConnection->getConnection();

        $counts = $connection->fetchPairs(
            $connection->select()
                ->from($table, ['value', 'rows' => 'COUNT(*)'])
                ->where('attribute_id = ?', $attributeId)
                ->group('value')
                ->order('value')
        );

        $plan = [];
        foreach ($counts as $value => $rows) {
            $value = $value === '' || $value === null ? null : (int)$value;
            $legacyName = $value === null ? null : (self::LEGACY_OPTIONS[$value] ?? null);
            $target = $legacyName === null ? null : ($suppliers[mb_strtolower($legacyName)] ?? null);
            $plan[] = [
                'value' => $value,
                'rows' => (int)$rows,
                'legacy_name' => $legacyName,
                'action' => $legacyName === null
                    ? self::ACTION_KEEP
                    : ($target === null ? self::ACTION_DELETE : self::ACTION_MAP),
                'target_id' => $target['id'] ?? null,
                'target_name' => $target['name'] ?? null,
            ];
        }

        return $plan;
    }

    /**
     * Applies a plan from plan() in one transaction and returns the number of changed and deleted rows.
     *
     * @param list<array{value: ?int, action: string, target_id: ?int}> $plan
     * @return array{mapped: int, deleted: int}
     * @throws LocalizedException
     */
    public function apply(array $plan): array
    {
        if ($this->isApplied()) {
            throw new LocalizedException(__('The legacy supplier values were already remapped on this database.'));
        }
        [$attributeId, $table] = $this->getAttributeStorage();
        $connection = $this->resourceConnection->getConnection();

        $cases = [];
        $toDelete = [];
        foreach ($plan as $row) {
            if ($row['action'] === self::ACTION_MAP) {
                $cases[$connection->quoteInto('value = ?', $row['value'])] = (int)$row['target_id'];
            } elseif ($row['action'] === self::ACTION_DELETE) {
                $toDelete[] = $row['value'];
            }
        }

        $result = ['mapped' => 0, 'deleted' => 0];
        $connection->beginTransaction();
        try {
            if ($toDelete !== []) {
                $result['deleted'] = $connection->delete(
                    $table,
                    ['attribute_id = ?' => $attributeId, 'value IN (?)' => $toDelete]
                );
            }
            if ($cases !== []) {
                // One CASE statement, so a value that is both a source and a target is converted only once.
                $result['mapped'] = $connection->update(
                    $table,
                    ['value' => $connection->getCaseSql('', $cases, 'value')],
                    [
                        'attribute_id = ?' => $attributeId,
                        'value IN (?)' => array_keys(array_filter(
                            array_column($plan, 'action', 'value'),
                            static fn (string $action): bool => $action === self::ACTION_MAP
                        )),
                    ]
                );
            }
            $this->flagManager->saveFlag(self::FLAG_CODE, date('c'));
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return $result;
    }

    /**
     * Suppliers with a feed URL that are not included in the scheduled import yet.
     *
     * @return array<int, string> supplier name keyed by supplier_id
     */
    public function getSuppliersToEnableForCron(): array
    {
        $connection = $this->resourceConnection->getConnection();

        return array_map('strval', $connection->fetchPairs(
            $connection->select()
                ->from(
                    $this->resourceConnection->getTableName(self::SUPPLIER_TABLE),
                    ['supplier_id', 'supplier_name']
                )
                ->where('include_in_cron = 0')
                ->where("TRIM(COALESCE(supplier_feed_url, '')) <> ''")
                ->order('supplier_id')
        ));
    }

    /**
     * @param int[] $supplierIds
     */
    public function enableForCron(array $supplierIds): int
    {
        if ($supplierIds === []) {
            return 0;
        }

        return $this->resourceConnection->getConnection()->update(
            $this->resourceConnection->getTableName(self::SUPPLIER_TABLE),
            ['include_in_cron' => 1],
            ['supplier_id IN (?)' => $supplierIds]
        );
    }

    /**
     * @return array{int, string} attribute id and value table
     * @throws LocalizedException
     */
    private function getAttributeStorage(): array
    {
        $attribute = $this->eavConfig->getAttribute(Product::ENTITY, 'supplier');
        if (!$attribute->getId()) {
            throw new LocalizedException(__('The product attribute "%1" does not exist.', 'supplier'));
        }
        if ($attribute->getBackendType() !== 'int') {
            throw new LocalizedException(
                __(
                    'The product attribute "%1" has backend type "%2"; expected "int".',
                    'supplier',
                    $attribute->getBackendType()
                )
            );
        }

        return [(int)$attribute->getId(), (string)$attribute->getBackendTable()];
    }

    /**
     * @return array<string, array{id: int, name: string}> keyed by lower-case supplier name
     * @throws LocalizedException
     */
    private function getSuppliersByName(): array
    {
        $connection = $this->resourceConnection->getConnection();
        $rows = $connection->fetchPairs(
            $connection->select()->from(
                $this->resourceConnection->getTableName(self::SUPPLIER_TABLE),
                ['supplier_id', 'supplier_name']
            )
        );
        if ($rows === []) {
            throw new LocalizedException(__('The supplier table is empty; there is nothing to map the values to.'));
        }

        $suppliers = [];
        foreach ($rows as $supplierId => $name) {
            $name = trim((string)$name);
            $suppliers[mb_strtolower($name)] = ['id' => (int)$supplierId, 'name' => $name];
        }

        return $suppliers;
    }
}
