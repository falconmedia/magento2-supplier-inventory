<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api\Data;

interface SupplierImportDecisionInterface
{
    public const SKU = 'sku';
    public const CATEGORY = 'category';
    public const DECISION_CODE = 'decision_code';
    public const ACTION_CODE = 'action_code';
    public const INFORMATION = 'information';
    public const IS_GOING_TO_IMPORT = 'is_going_to_import';
    public const IMPORT_ROW = 'import_row';

    /**
     * Get sku
     *
     * @return string
     */
    public function getSku(): string;

    /**
     * Get category
     *
     * @return string
     */
    public function getCategory(): string;

    /**
     * Get decision_code
     *
     * @return string
     */
    public function getDecisionCode(): string;

    /**
     * Get action_code
     *
     * @return string
     */
    public function getActionCode(): string;

    /**
     * Get information
     *
     * @return string
     */
    public function getInformation(): string;

    /**
     * Get is_going_to_import
     *
     * @return bool
     */
    public function getIsGoingToImport(): bool;

    /**
     * Get import_row
     *
     * @return array<string, mixed>|null
     */
    public function getImportRow(): ?array;
}
