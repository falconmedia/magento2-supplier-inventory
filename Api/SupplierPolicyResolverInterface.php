<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierPolicyInterface;
use Magento\Framework\Exception\LocalizedException;

interface SupplierPolicyResolverInterface
{
    /**
     * Resolve policy for the given supplier.
     *
     * @param SupplierInterface $supplier
     * @return SupplierPolicyInterface
     * @throws LocalizedException
     */
    public function resolve(SupplierInterface $supplier): SupplierPolicyInterface;
}

