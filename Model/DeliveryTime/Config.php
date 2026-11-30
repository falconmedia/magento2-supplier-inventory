<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\DeliveryTime;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const XML_PATH_FALLBACK_SHIPPING_DAYS = 'falconmedia_supplierinventory/delivery_time/fallback_shipping_days';

    public const DEFAULT_FALLBACK_SHIPPING_DAYS = '3-5';

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Shipping days used for supplier products whose supplier has no shipping days set.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getFallbackShippingDays(?int $storeId = null): string
    {
        $value = trim((string) $this->scopeConfig->getValue(
            self::XML_PATH_FALLBACK_SHIPPING_DAYS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));

        return $value !== '' ? $value : self::DEFAULT_FALLBACK_SHIPPING_DAYS;
    }
}
