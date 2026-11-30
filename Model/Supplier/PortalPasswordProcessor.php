<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Supplier;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use Magento\Framework\Encryption\EncryptorInterface;

/**
 * Turns the admin form password fields into the encrypted column value.
 */
class PortalPasswordProcessor
{
    /** ACL resource required to change the supplier portal login. */
    public const ACL_RESOURCE = 'FalconMedia_SupplierInventory::Supplier_save';

    public const FIELD_NEW_PASSWORD = 'supplier_portal_password_new';
    public const FIELD_CLEAR_PASSWORD = 'supplier_portal_password_clear';

    /** @var EncryptorInterface */
    private $encryptor;

    /**
     * @param EncryptorInterface $encryptor
     */
    public function __construct(EncryptorInterface $encryptor)
    {
        $this->encryptor = $encryptor;
    }

    /**
     * Resolve the encrypted password for save; an empty submit keeps the existing value.
     *
     * Clear wins over a new value. A raw supplier_portal_password key in the input is always discarded.
     *
     * @param array $data Submitted form data
     * @param string|null $existingEncrypted Currently stored encrypted value
     *
     * @return array Data without the form helper fields, with the column value set
     */
    public function process(array $data, ?string $existingEncrypted): array
    {
        $newPassword = isset($data[self::FIELD_NEW_PASSWORD]) ? (string)$data[self::FIELD_NEW_PASSWORD] : '';
        $clear = $this->isTruthy($data[self::FIELD_CLEAR_PASSWORD] ?? null);

        $data = $this->stripPasswordFields($data);

        if ($clear) {
            $data[SupplierInterface::SUPPLIER_PORTAL_PASSWORD] = null;
        } elseif ($newPassword !== '') {
            $data[SupplierInterface::SUPPLIER_PORTAL_PASSWORD] = $this->encryptor->encrypt($newPassword);
        } elseif ($existingEncrypted !== null && $existingEncrypted !== '') {
            $data[SupplierInterface::SUPPLIER_PORTAL_PASSWORD] = $existingEncrypted;
        }

        return $data;
    }

    /**
     * Remove the stored password and the form helper fields from a data array.
     *
     * @param array $data
     *
     * @return array
     */
    public function stripPasswordFields(array $data): array
    {
        unset(
            $data[SupplierInterface::SUPPLIER_PORTAL_PASSWORD],
            $data[self::FIELD_NEW_PASSWORD],
            $data[self::FIELD_CLEAR_PASSWORD]
        );

        return $data;
    }

    /**
     * Check a checkbox or toggle value.
     *
     * @param mixed $value
     *
     * @return bool
     */
    private function isTruthy($value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
    }
}
