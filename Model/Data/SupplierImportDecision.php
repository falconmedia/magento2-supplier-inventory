<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Data;

use FalconMedia\SupplierInventory\Api\Data\SupplierImportDecisionInterface;

class SupplierImportDecision implements SupplierImportDecisionInterface
{
    /** @var string */
    private $sku;

    /** @var string */
    private $category;

    /** @var string */
    private $decisionCode;

    /** @var string */
    private $actionCode;

    /** @var string */
    private $information;

    /** @var bool */
    private $isGoingToImport;

    /** @var array<string, mixed>|null */
    private $importRow;

    /**
     * @param array<string, mixed>|null $importRow
     */
    public function __construct(
        string $sku,
        string $category,
        string $decisionCode,
        string $actionCode,
        string $information,
        bool $isGoingToImport,
        ?array $importRow = null
    ) {
        $this->sku = $sku;
        $this->category = $category;
        $this->decisionCode = $decisionCode;
        $this->actionCode = $actionCode;
        $this->information = $information;
        $this->isGoingToImport = $isGoingToImport;
        $this->importRow = $importRow;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getDecisionCode(): string
    {
        return $this->decisionCode;
    }

    public function getActionCode(): string
    {
        return $this->actionCode;
    }

    public function getInformation(): string
    {
        return $this->information;
    }

    public function getIsGoingToImport(): bool
    {
        return $this->isGoingToImport;
    }

    public function getImportRow(): ?array
    {
        return $this->importRow;
    }
}
