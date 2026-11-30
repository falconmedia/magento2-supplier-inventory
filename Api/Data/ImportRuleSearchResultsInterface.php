<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface ImportRuleSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \FalconMedia\SupplierInventory\Api\Data\ImportRuleInterface[]
     */
    public function getItems();

    /**
     * @param \FalconMedia\SupplierInventory\Api\Data\ImportRuleInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}

