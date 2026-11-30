<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierSearchResultsInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

interface SupplierRepositoryInterface
{
    /**
     * Save Supplier
     *
     * @param SupplierInterface $supplier
     *
     * @return SupplierInterface
     * @throws LocalizedException
     */
    public function save(
        SupplierInterface $supplier
    );

    /**
     * Retrieve Supplier
     *
     * @param string $supplierId
     *
     * @return SupplierInterface
     * @throws LocalizedException
     */
    public function get($supplierId);

    /**
     * Retrieve Supplier matching the specified criteria.
     *
     * @param SearchCriteriaInterface $searchCriteria
     *
     * @return SupplierSearchResultsInterface
     * @throws LocalizedException
     */
    public function getList(
        SearchCriteriaInterface $searchCriteria
    );

    /**
     * Delete Supplier
     *
     * @param SupplierInterface $supplier
     *
     * @return bool true on success
     * @throws LocalizedException
     */
    public function delete(
        SupplierInterface $supplier
    );

    /**
     * Delete Supplier by ID
     *
     * @param string $supplierId
     *
     * @return bool true on success
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function deleteById($supplierId);
}
