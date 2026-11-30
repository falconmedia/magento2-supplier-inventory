<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api;

use FalconMedia\SupplierInventory\Api\Data\ImportReportInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

interface ImportReportRepositoryInterface
{
    /**
     * @throws LocalizedException
     */
    public function save(ImportReportInterface $report): ImportReportInterface;

    /**
     * @throws LocalizedException
     */
    public function get(int $entityId): ImportReportInterface;

    /**
     * @return \Magento\Framework\Api\SearchResultsInterface
     * @throws LocalizedException
     */
    public function getList(SearchCriteriaInterface $searchCriteria);

    /**
     * @throws LocalizedException
     */
    public function delete(ImportReportInterface $report): bool;

    /**
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function deleteById(int $entityId): bool;
}

