<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Data;

use FalconMedia\SupplierInventory\Api\Data\SupplierExtensionInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use Magento\Framework\Api\AbstractExtensibleObject;

class Supplier extends AbstractExtensibleObject implements SupplierInterface
{
    /**
     * Get supplier_id
     *
     * @return string|null
     */
    public function getSupplierId(): ?string
    {
        return $this->_get(self::SUPPLIER_ID);
    }

    /**
     * Set supplier_id
     *
     * @param string $supplierId
     *
     * @return SupplierInterface
     */
    public function setSupplierId($supplierId): SupplierInterface
    {
        return $this->setData(self::SUPPLIER_ID, $supplierId);
    }

    /**
     * Get include_in_cron
     *
     * @return int|null
     */
    public function getIncludeInCron(): ?int
    {
        $value = $this->_get(self::INCLUDE_IN_CRON);

        return $value === null ? null : (int)$value;
    }

    /**
     * Set include_in_cron
     *
     * @param int $includeInCron
     *
     * @return SupplierInterface
     */
    public function setIncludeInCron($includeInCron): SupplierInterface
    {
        return $this->setData(self::INCLUDE_IN_CRON, (int)$includeInCron);
    }

    /**
     * Get supplier_name
     *
     * @return string|null
     */
    public function getSupplierName(): ?string
    {
        return $this->_get(self::SUPPLIER_NAME);
    }

    /**
     * Set supplier_name
     *
     * @param string $supplierName
     *
     * @return SupplierInterface
     */
    public function setSupplierName($supplierName): SupplierInterface
    {
        return $this->setData(self::SUPPLIER_NAME, $supplierName);
    }

    /**
     * Retrieve existing extension attributes object or create a new one.
     *
     * @return SupplierExtensionInterface|null
     */
    public function getExtensionAttributes(): ?SupplierExtensionInterface
    {
        return $this->_getExtensionAttributes();
    }

    /**
     * Set an extension attributes object.
     *
     * @param SupplierExtensionInterface $extensionAttributes
     *
     * @return $this
     */
    public function setExtensionAttributes($extensionAttributes)
    {
        return $this->_setExtensionAttributes($extensionAttributes);
    }

    /**
     * Get supplier_shipping_days
     *
     * @return string|null
     */
    public function getSupplierShippingDays(): ?string
    {
        return $this->_get(self::SUPPLIER_SHIPPING_DAYS);
    }

    /**
     * Set supplier_shipping_days
     *
     * @param string $supplierShippingDays
     *
     * @return SupplierInterface
     */
    public function setSupplierShippingDays($supplierShippingDays): SupplierInterface
    {
        return $this->setData(self::SUPPLIER_SHIPPING_DAYS, $supplierShippingDays);
    }

    /**
     * Get supplier_feed_url
     *
     * @return string|null
     */
    public function getSupplierFeedUrl(): ?string
    {
        return $this->_get(self::SUPPLIER_FEED_URL);
    }

    /**
     * Set supplier_feed_url
     *
     * @param string $supplierFeedUrl
     *
     * @return SupplierInterface
     */
    public function setSupplierFeedUrl($supplierFeedUrl): SupplierInterface
    {
        return $this->setData(self::SUPPLIER_FEED_URL, $supplierFeedUrl);
    }

    /**
     * Get supplier_feed_separator
     *
     * @return string|null
     */
    public function getSupplierFeedSeparator(): ?string
    {
        return $this->_get(self::SUPPLIER_FEED_SEPARATOR);
    }

    /**
     * Set supplier_feed_separator
     *
     * @param string $supplierFeedSeparator
     *
     * @return SupplierInterface
     */
    public function setSupplierFeedSeparator($supplierFeedSeparator): SupplierInterface
    {
        return $this->setData(self::SUPPLIER_FEED_SEPARATOR, $supplierFeedSeparator);
    }

    /**
     * Get supplier_feed_sku_field
     *
     * @return string|null
     */
    public function getSupplierFeedSkuField(): ?string
    {
        return $this->_get(self::SUPPLIER_FEED_SKU_FIELD);
    }

    /**
     * Set supplier_feed_sku_field
     *
     * @param string $supplierFeedSkuField
     *
     * @return SupplierInterface
     */
    public function setSupplierFeedSkuField($supplierFeedSkuField): SupplierInterface
    {
        return $this->setData(self::SUPPLIER_FEED_SKU_FIELD, $supplierFeedSkuField);
    }

    /**
     * Get supplier_feed_stock_field
     *
     * @return string|null
     */
    public function getSupplierFeedStockField(): ?string
    {
        return $this->_get(self::SUPPLIER_FEED_STOCK_FIELD);
    }

    /**
     * Set supplier_feed_min_stock_field
     *
     * @param string $supplierFeedStockField
     *
     * @return SupplierInterface
     */
    public function setSupplierFeedStockField($supplierFeedStockField): SupplierInterface
    {
        return $this->setData(self::SUPPLIER_FEED_STOCK_FIELD, $supplierFeedStockField);
    }

    /**
     * Get supplier_feed_min_stock
     *
     * @return string|null
     */
    public function getSupplierFeedMinStock(): ?string
    {
        return $this->_get(self::SUPPLIER_FEED_MIN_STOCK);
    }

    /**
     * Set supplier_feed_min_stock
     *
     * @param string $supplierFeedMinStock
     *
     * @return SupplierInterface
     */
    public function setSupplierFeedMinStock($supplierFeedMinStock): SupplierInterface
    {
        return $this->setData(self::SUPPLIER_FEED_MIN_STOCK, $supplierFeedMinStock);
    }

    /**
     * Get supplier_portal_url
     *
     * @return string|null
     */
    public function getSupplierPortalUrl(): ?string
    {
        return $this->_get(self::SUPPLIER_PORTAL_URL);
    }

    /**
     * Set supplier_portal_url
     *
     * @param string|null $supplierPortalUrl
     *
     * @return SupplierInterface
     */
    public function setSupplierPortalUrl($supplierPortalUrl): SupplierInterface
    {
        return $this->setData(self::SUPPLIER_PORTAL_URL, $supplierPortalUrl);
    }

    /**
     * Get supplier_portal_username
     *
     * @return string|null
     */
    public function getSupplierPortalUsername(): ?string
    {
        return $this->_get(self::SUPPLIER_PORTAL_USERNAME);
    }

    /**
     * Set supplier_portal_username
     *
     * @param string|null $supplierPortalUsername
     *
     * @return SupplierInterface
     */
    public function setSupplierPortalUsername($supplierPortalUsername): SupplierInterface
    {
        return $this->setData(self::SUPPLIER_PORTAL_USERNAME, $supplierPortalUsername);
    }
}
