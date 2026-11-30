<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl\Html;

/**
 * Detects a logged-in Magento customer in page HTML.
 */
class SessionMarkerParser
{
    /** @var HtmlLoader */
    private $htmlLoader;

    /**
     * @param HtmlLoader $htmlLoader
     */
    public function __construct(HtmlLoader $htmlLoader)
    {
        $this->htmlLoader = $htmlLoader;
    }

    /**
     * Check for a sign-out link, which Magento only renders for a logged-in customer.
     *
     * @param string $html
     *
     * @return bool
     */
    public function hasLogoutLink(string $html): bool
    {
        $links = $this->htmlLoader->load($html)->query("//a[contains(@href, '/customer/account/logout')]");

        return $links !== false && $links->length > 0;
    }

    /**
     * Check for the customer account page: a sign-out link or the customer-account body class.
     *
     * @param string $html
     *
     * @return bool
     */
    public function isAccountPage(string $html): bool
    {
        $xpath = $this->htmlLoader->load($html);
        $nodes = $xpath->query(
            "//a[contains(@href, '/customer/account/logout')]"
            . ' | //body[' . $this->htmlLoader->hasClass('customer-account')
            . ' or ' . $this->htmlLoader->hasClass('customer-account-index') . ']'
        );

        return $nodes !== false && $nodes->length > 0;
    }
}
