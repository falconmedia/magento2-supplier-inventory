<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

interface SupplierInterface extends ExtensibleDataInterface
{
    public const SUPPLIER_ID      = 'supplier_id',
        INCLUDE_IN_CRON           = 'include_in_cron',
        SUPPLIER_FEED_SKU_FIELD   = 'supplier_feed_sku_field',
        SUPPLIER_FEED_STOCK_FIELD = 'supplier_feed_stock_field',
        SUPPLIER_FEED_MIN_STOCK   = 'supplier_feed_min_stock',
        SUPPLIER_NAME             = 'supplier_name',
        SUPPLIER_SHIPPING_DAYS    = 'supplier_shipping_days',
        SUPPLIER_FEED_SEPARATOR   = 'supplier_feed_separator',
        SUPPLIER_FEED_URL         = 'supplier_feed_url',
        SUPPLIER_PORTAL_URL       = 'supplier_portal_url',
        SUPPLIER_PORTAL_USERNAME  = 'supplier_portal_username',
        // Encrypted column; deliberately without getter or setter so it never reaches webapi output.
        SUPPLIER_PORTAL_PASSWORD  = 'supplier_portal_password';

    /**
     * Get supplier_id
     *
     * @return string|null
     */
    public function getSupplierId();

    /**
     * Set supplier_id
     *
     * @param string $supplierId
     *
     * @return SupplierInterface
     */
    public function setSupplierId($supplierId);

    /**
     * Get include_in_cron
     *
     * @return int|null
     */
    public function getIncludeInCron();

    /**
     * Set include_in_cron
     *
     * @param int $includeInCron
     *
     * @return SupplierInterface
     */
    public function setIncludeInCron($includeInCron);

    /**
     * Get supplier_name
     *
     * @return string|null
     */
    public function getSupplierName();

    /**
     * Set supplier_name
     *
     * @param string $supplierName
     *
     * @return SupplierInterface
     */
    public function setSupplierName($supplierName);

    /**
     * Retrieve existing extension attributes object or create a new one.
     *
     * @return \FalconMedia\SupplierInventory\Api\Data\SupplierExtensionInterface|null
     */
    public function getExtensionAttributes();

    /**
     * Set an extension attributes object.
     *
     * @param \FalconMedia\SupplierInventory\Api\Data\SupplierExtensionInterface $extensionAttributes
     *
     * @return $this
     */
    public function setExtensionAttributes($extensionAttributes);

    /**
     * Get supplier_shipping_days
     *
     * @return string|null
     */
    public function getSupplierShippingDays();

    /**
     * Set supplier_shipping_days
     *
     * @param string $supplierShippingDays
     *
     * @return SupplierInterface
     */
    public function setSupplierShippingDays($supplierShippingDays);

    /**
     * Get supplier_feed_url
     *
     * @return string|null
     */
    public function getSupplierFeedUrl();

    /**
     * Set supplier_feed_url
     *
     * @param string $supplierFeedUrl
     *
     * @return SupplierInterface
     */
    public function setSupplierFeedUrl($supplierFeedUrl);

    /**
     * Get supplier_feed_separator
     *
     * @return string|null
     */
    public function getSupplierFeedSeparator();

    /**
     * Set supplier_feed_separator
     *
     * @param string $supplierFeedSeparator
     *
     * @return SupplierInterface
     */
    public function setSupplierFeedSeparator($supplierFeedSeparator);

    /**
     * Get supplier_feed_sku_field
     *
     * @return string|null
     */
    public function getSupplierFeedSkuField();

    /**
     * Set supplier_feed_sku_field
     *
     * @param string $supplierFeedSkuField
     *
     * @return SupplierInterface
     */
    public function setSupplierFeedSkuField($supplierFeedSkuField);

    /**
     * Get supplier_feed_stock_field
     *
     * @return string|null
     */
    public function getSupplierFeedStockField();

    /**
     * Set supplier_feed_stock_field
     *
     * @param string $supplierFeedStockField
     *
     * @return SupplierInterface
     */
    public function setSupplierFeedStockField($supplierFeedStockField);

    /**
     * Get supplier_feed_min_stock
     *
     * @return string|null
     */
    public function getSupplierFeedMinStock();

    /**
     * Set supplier_feed_min_stock
     *
     * @param string $supplierFeedMinStock
     *
     * @return SupplierInterface
     */
    public function setSupplierFeedMinStock($supplierFeedMinStock);

    /**
     * Get supplier_portal_url
     *
     * @return string|null
     */
    public function getSupplierPortalUrl();

    /**
     * Set supplier_portal_url
     *
     * @param string|null $supplierPortalUrl
     *
     * @return SupplierInterface
     */
    public function setSupplierPortalUrl($supplierPortalUrl);

    /**
     * Get supplier_portal_username
     *
     * @return string|null
     */
    public function getSupplierPortalUsername();

    /**
     * Set supplier_portal_username
     *
     * @param string|null $supplierPortalUsername
     *
     * @return SupplierInterface
     */
    public function setSupplierPortalUsername($supplierPortalUsername);
}
