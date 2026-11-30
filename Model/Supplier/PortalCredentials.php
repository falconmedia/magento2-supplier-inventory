<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Supplier;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier as SupplierResource;
use FalconMedia\SupplierInventory\Model\SupplierFactory;
use Magento\Framework\Encryption\EncryptorInterface;

/**
 * Backend-only access to the decrypted supplier portal password.
 */
class PortalCredentials
{
    /** @var SupplierFactory */
    private $supplierFactory;

    /** @var SupplierResource */
    private $supplierResource;

    /** @var EncryptorInterface */
    private $encryptor;

    /**
     * @param SupplierFactory $supplierFactory
     * @param SupplierResource $supplierResource
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        SupplierFactory $supplierFactory,
        SupplierResource $supplierResource,
        EncryptorInterface $encryptor
    ) {
        $this->supplierFactory = $supplierFactory;
        $this->supplierResource = $supplierResource;
        $this->encryptor = $encryptor;
    }

    /**
     * Get the decrypted portal password, or null when none is stored.
     *
     * @param int $supplierId
     *
     * @return string|null
     */
    public function getPassword(int $supplierId): ?string
    {
        $encrypted = $this->getEncryptedPassword($supplierId);
        if ($encrypted === null) {
            return null;
        }

        return $this->encryptor->decrypt($encrypted);
    }

    /**
     * Check whether a portal password is stored.
     *
     * @param int $supplierId
     *
     * @return bool
     */
    public function hasPassword(int $supplierId): bool
    {
        return $this->getEncryptedPassword($supplierId) !== null;
    }

    /**
     * Load the encrypted column value.
     *
     * @param int $supplierId
     *
     * @return string|null
     */
    private function getEncryptedPassword(int $supplierId): ?string
    {
        if ($supplierId <= 0) {
            return null;
        }

        $supplier = $this->supplierFactory->create();
        $this->supplierResource->load($supplier, $supplierId);
        $value = $supplier->getData(SupplierInterface::SUPPLIER_PORTAL_PASSWORD);

        return $value === null || $value === '' ? null : (string)$value;
    }
}
