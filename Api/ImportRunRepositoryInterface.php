<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api;

use FalconMedia\SupplierInventory\Api\Data\ImportRunInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

interface ImportRunRepositoryInterface
{
    /**
     * @throws LocalizedException
     */
    public function save(ImportRunInterface $run): ImportRunInterface;

    /**
     * @throws LocalizedException
     */
    public function get(int $entityId): ImportRunInterface;

    /**
     * @return \Magento\Framework\Api\SearchResultsInterface
     * @throws LocalizedException
     */
    public function getList(SearchCriteriaInterface $searchCriteria);

    /**
     * @throws LocalizedException
     */
    public function delete(ImportRunInterface $run): bool;

    /**
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function deleteById(int $entityId): bool;
}

