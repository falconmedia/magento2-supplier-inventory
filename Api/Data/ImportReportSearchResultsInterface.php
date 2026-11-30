<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface ImportReportSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \FalconMedia\SupplierInventory\Api\Data\ImportReportInterface[]
     */
    public function getItems();

    /**
     * @param \FalconMedia\SupplierInventory\Api\Data\ImportReportInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}

