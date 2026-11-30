<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface ImportRunSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \FalconMedia\SupplierInventory\Api\Data\ImportRunInterface[]
     */
    public function getItems();

    /**
     * @param \FalconMedia\SupplierInventory\Api\Data\ImportRunInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}

