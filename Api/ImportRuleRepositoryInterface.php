<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api;

use FalconMedia\SupplierInventory\Api\Data\ImportRuleInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

interface ImportRuleRepositoryInterface
{
    /**
     * @throws LocalizedException
     */
    public function save(ImportRuleInterface $rule): ImportRuleInterface;

    /**
     * @throws LocalizedException
     */
    public function get(int $entityId): ImportRuleInterface;

    /**
     * Convenience lookup by supplier_id (rules are 1:1 with supplier).
     *
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function getBySupplierId(int $supplierId): ImportRuleInterface;

    /**
     * @return \Magento\Framework\Api\SearchResultsInterface
     * @throws LocalizedException
     */
    public function getList(SearchCriteriaInterface $searchCriteria);

    /**
     * @throws LocalizedException
     */
    public function delete(ImportRuleInterface $rule): bool;

    /**
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function deleteById(int $entityId): bool;
}

