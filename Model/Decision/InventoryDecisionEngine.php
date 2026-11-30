<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Decision;

use FalconMedia\SupplierInventory\Api\Data\SupplierImportDecisionInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierPolicyInterface;
use FalconMedia\SupplierInventory\Api\InventoryDecisionEngineInterface;
use FalconMedia\SupplierInventory\Model\Data\SupplierImportDecision;
use FalconMedia\SupplierInventory\Model\ImportRules\Source\ConflictSupplierPolicy;
use FalconMedia\SupplierInventory\Model\ImportRules\Source\LocalStockBehavior;
use FalconMedia\SupplierInventory\Model\ImportRules\Source\UnchangedStatusSupplierStockPolicy;
use Magento\CatalogInventory\Model\Stock;

class InventoryDecisionEngine implements InventoryDecisionEngineInterface
{
    private const CATEGORY_ERROR = 'error';
    private const CATEGORY_WARNING = 'warning';
    private const CATEGORY_MISSING = 'missing';
    private const CATEGORY_INFO = 'info';
    private const CATEGORY_SUCCESS = 'success';

    private const DECISION_MISSING_PRODUCT = 'missing_product';
    private const DECISION_SUPPLIER_MISMATCH = 'supplier_mismatch';
    private const DECISION_UNCHANGED_STATUS_SKIP = 'unchanged_status_skip';
    private const DECISION_IMPORT_ROW = 'import_row';

    private const ACTION_SKIP = 'skip';
    private const ACTION_REPORT = 'report';
    private const ACTION_IMPORT = 'import';

    public function evaluate(
        string $sku,
        $supplierQty,
        string $supplierQtyRaw,
        ?array $productRow,
        SupplierInterface $supplier,
        SupplierPolicyInterface $policy
    ): SupplierImportDecisionInterface {
        if ($productRow === null) {
            return new SupplierImportDecision(
                $sku,
                self::CATEGORY_MISSING,
                self::DECISION_MISSING_PRODUCT,
                self::ACTION_SKIP,
                'SKU does not exist in Magento catalog.',
                false,
                null
            );
        }

        $runningSupplierId = (int)$supplier->getSupplierId();
        $supplierImportLabel = trim((string)$supplier->getSupplierName());
        $assignedSupplierId = isset($productRow['supplier_owner_id']) && $productRow['supplier_owner_id'] !== null
            ? (int)$productRow['supplier_owner_id']
            : 0;

        $magentoQty = isset($productRow['qty']) ? (float)$productRow['qty'] : 0.0;
        $currentSupplierStock = isset($productRow['supplier_stock']) ? (string)$productRow['supplier_stock'] : '';
        $currentIsInStock = isset($productRow['is_in_stock']) ? (int)$productRow['is_in_stock'] : 0;

        $minStockQty = (int)$policy->getMinStockQty();
        $supplierHasMinStock = $this->supplierMeetsMinStock((float)$supplierQty, $minStockQty);

        $desiredIsInStock = ($magentoQty > 0) ? 1 : ($supplierHasMinStock ? 1 : 0);
        $desiredAllowBackorders = $supplierHasMinStock
            ? $this->normalizeBackordersPolicy((int)$policy->getSupplierAvailableBackorders())
            : $this->normalizeBackordersPolicy((int)$policy->getOutOfStockBackorders());

        $isMismatch = $assignedSupplierId > 0 && $assignedSupplierId !== $runningSupplierId;

        if ($isMismatch) {
            return $this->evaluateMismatch(
                $sku,
                $supplierQtyRaw,
                $policy,
                $magentoQty,
                $currentSupplierStock,
                $desiredIsInStock,
                $desiredAllowBackorders,
                $assignedSupplierId,
                $runningSupplierId,
                $productRow,
                $supplierImportLabel
            );
        }

        if ($currentIsInStock === $desiredIsInStock
            && (string)$policy->getUnchangedStatusSupplierStockPolicy() === UnchangedStatusSupplierStockPolicy::DO_NOTHING
        ) {
            return new SupplierImportDecision(
                $sku,
                self::CATEGORY_INFO,
                self::DECISION_UNCHANGED_STATUS_SKIP,
                self::ACTION_SKIP,
                'No import: stock status unchanged and unchanged_status_supplier_stock_policy=do_nothing.',
                false,
                null
            );
        }

        if ($currentIsInStock === $desiredIsInStock
            && (string)$policy->getUnchangedStatusSupplierStockPolicy() === UnchangedStatusSupplierStockPolicy::STATUS_AND_SUPPLIER_STOCK
        ) {
            $nextSupplierStock = $this->normalizeSupplierStockForCompare($supplierQtyRaw);
            $currentSupplierStockNorm = $this->normalizeSupplierStockForCompare($currentSupplierStock);

            if ($currentSupplierStockNorm === $nextSupplierStock) {
                return new SupplierImportDecision(
                    $sku,
                    self::CATEGORY_INFO,
                    self::DECISION_UNCHANGED_STATUS_SKIP,
                    self::ACTION_SKIP,
                    'No import: stock status unchanged and supplier stock unchanged.',
                    false,
                    null
                );
            }

            $importRow = [
                'sku' => $sku,
                'supplier_stock' => $supplierQtyRaw,
                'product_type' => (string)($productRow['product_type'] ?? 'simple'),
                'attribute_set_code' => (string)($productRow['attribute_set_code'] ?? ''),
                // `_store` must be empty for default-scope rows. `0` is a foot-gun in Magento import validation.
                '_store' => '',
            ];

            return new SupplierImportDecision(
                $sku,
                self::CATEGORY_SUCCESS,
                self::DECISION_IMPORT_ROW,
                self::ACTION_IMPORT,
                'Import row generated (status unchanged; update supplier stock only).',
                true,
                $importRow
            );
        }

        $importRow = $this->buildFullImportRow(
            $sku,
            $supplierQtyRaw,
            $supplierImportLabel,
            $desiredIsInStock,
            $desiredAllowBackorders,
            $productRow
        );

        return new SupplierImportDecision(
            $sku,
            self::CATEGORY_SUCCESS,
            self::DECISION_IMPORT_ROW,
            self::ACTION_IMPORT,
            'Import row generated.',
            true,
            $importRow
        );
    }

    private function evaluateMismatch(
        string $sku,
        string $supplierQtyRaw,
        SupplierPolicyInterface $policy,
        float $magentoQty,
        string $currentSupplierStock,
        int $desiredIsInStock,
        int $desiredAllowBackorders,
        int $assignedSupplierId,
        int $runningSupplierId,
        array $productRow,
        string $supplierImportLabel
    ): SupplierImportDecisionInterface {
        $conflictPolicy = (string)$policy->getConflictSupplierPolicy();

        if ($conflictPolicy === ConflictSupplierPolicy::ERROR_AND_REPORT) {
            return new SupplierImportDecision(
                $sku,
                self::CATEGORY_ERROR,
                self::DECISION_SUPPLIER_MISMATCH,
                self::ACTION_REPORT,
                sprintf(
                    'Supplier mismatch: assigned_supplier_id=%d running_supplier_id=%d',
                    $assignedSupplierId,
                    $runningSupplierId
                ),
                false,
                null
            );
        }

        if ($conflictPolicy === ConflictSupplierPolicy::SKIP_AND_REPORT) {
            return new SupplierImportDecision(
                $sku,
                self::CATEGORY_WARNING,
                self::DECISION_SUPPLIER_MISMATCH,
                self::ACTION_SKIP,
                sprintf(
                    'Skipped due to supplier mismatch: assigned_supplier_id=%d running_supplier_id=%d',
                    $assignedSupplierId,
                    $runningSupplierId
                ),
                false,
                null
            );
        }

        if ($conflictPolicy === ConflictSupplierPolicy::REPORT_ONLY) {
            return new SupplierImportDecision(
                $sku,
                self::CATEGORY_INFO,
                self::DECISION_SUPPLIER_MISMATCH,
                self::ACTION_REPORT,
                sprintf(
                    'Report only: supplier mismatch assigned_supplier_id=%d running_supplier_id=%d',
                    $assignedSupplierId,
                    $runningSupplierId
                ),
                false,
                null
            );
        }

        // REASSIGN_AND_REPORT (default) and any unknown value: behave like legacy "always write supplier fields".
        if ($magentoQty > 0) {
            return $this->evaluateLocalStockBehaviorMismatch(
                $sku,
                $supplierQtyRaw,
                $policy,
                $currentSupplierStock,
                $desiredIsInStock,
                $desiredAllowBackorders,
                $productRow,
                $supplierImportLabel
            );
        }

        $importRow = $this->buildFullImportRow(
            $sku,
            $supplierQtyRaw,
            $supplierImportLabel,
            $desiredIsInStock,
            $desiredAllowBackorders,
            $productRow
        );

        return new SupplierImportDecision(
            $sku,
            self::CATEGORY_SUCCESS,
            self::DECISION_IMPORT_ROW,
            self::ACTION_IMPORT,
            'Import row generated (supplier mismatch; Magento qty <= 0).',
            true,
            $importRow
        );
    }

    private function evaluateLocalStockBehaviorMismatch(
        string $sku,
        string $supplierQtyRaw,
        SupplierPolicyInterface $policy,
        string $currentSupplierStock,
        int $desiredIsInStock,
        int $desiredAllowBackorders,
        array $productRow,
        string $supplierImportLabel
    ): SupplierImportDecisionInterface {
        $localBehavior = (string)$policy->getLocalStockBehavior();

        if ($localBehavior === LocalStockBehavior::DO_NOTHING) {
            $nextSupplierStock = $this->normalizeSupplierStockForCompare($supplierQtyRaw);
            $currentSupplierStockNorm = $this->normalizeSupplierStockForCompare($currentSupplierStock);

            if ($currentSupplierStockNorm === $nextSupplierStock) {
                return new SupplierImportDecision(
                    $sku,
                    self::CATEGORY_INFO,
                    self::DECISION_UNCHANGED_STATUS_SKIP,
                    self::ACTION_SKIP,
                    'No import: local stock > 0 and local_stock_behavior=do_nothing (supplier stock unchanged).',
                    false,
                    null
                );
            }
        }

        if ($localBehavior === LocalStockBehavior::UPDATE_SUPPLIER_STOCK_ONLY) {
            $importRow = [
                'sku' => $sku,
                'supplier_stock' => $supplierQtyRaw,
                'product_type' => (string)($productRow['product_type'] ?? 'simple'),
                'attribute_set_code' => (string)($productRow['attribute_set_code'] ?? ''),
                '_store' => '',
            ];

            return new SupplierImportDecision(
                $sku,
                self::CATEGORY_SUCCESS,
                self::DECISION_IMPORT_ROW,
                self::ACTION_IMPORT,
                'Import row generated (supplier mismatch; local stock > 0; update supplier stock only).',
                true,
                $importRow
            );
        }

        // UPDATE_SUPPLIER_AND_STOCK (and unknown): full row.
        $importRow = $this->buildFullImportRow(
            $sku,
            $supplierQtyRaw,
            $supplierImportLabel,
            $desiredIsInStock,
            $desiredAllowBackorders,
            $productRow
        );

        return new SupplierImportDecision(
            $sku,
            self::CATEGORY_SUCCESS,
            self::DECISION_IMPORT_ROW,
            self::ACTION_IMPORT,
            'Import row generated (supplier mismatch; local stock > 0; update supplier and stock fields).',
            true,
            $importRow
        );
    }

    private function buildFullImportRow(
        string $sku,
        string $supplierQtyRaw,
        string $supplierImportLabel,
        int $desiredIsInStock,
        int $desiredAllowBackorders,
        array $productRow
    ): array {
        return [
            'sku' => $sku,
            'supplier_stock' => $supplierQtyRaw,
            // Catalog import validates select attributes against admin option labels/values, not FalconMedia supplier_id.
            'supplier' => $supplierImportLabel,
            'is_in_stock' => $desiredIsInStock,
            'allow_backorders' => $desiredAllowBackorders,
            'product_type' => (string)($productRow['product_type'] ?? 'simple'),
            'attribute_set_code' => (string)($productRow['attribute_set_code'] ?? ''),
            '_store' => '',
        ];
    }

    private function supplierMeetsMinStock(float $supplierQty, int $minStockQty): bool
    {
        return $supplierQty >= (float)$minStockQty;
    }

    private function normalizeBackordersPolicy(int $value): int
    {
        if ($value === (int)Stock::BACKORDERS_YES_NONOTIFY) {
            return (int)Stock::BACKORDERS_YES_NONOTIFY;
        }

        if ($value === (int)Stock::BACKORDERS_YES_NOTIFY) {
            return (int)Stock::BACKORDERS_YES_NOTIFY;
        }

        return (int)Stock::BACKORDERS_NO;
    }

    private function normalizeSupplierStockForCompare(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        if (is_numeric($trimmed)) {
            return (string)(0 + $trimmed);
        }

        return $trimmed;
    }
}
