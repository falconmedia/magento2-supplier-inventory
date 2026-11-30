<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl\Html;

use DOMDocument;
use DOMXPath;

/**
 * Loads portal HTML into an XPath object, tolerant of invalid markup.
 */
class HtmlLoader
{
    /**
     * Parse HTML as UTF-8.
     *
     * @param string $html
     *
     * @return DOMXPath
     */
    public function load(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        // The XML declaration makes libxml read the markup as UTF-8 instead of ISO-8859-1.
        $document->loadHTML(
            '<?xml encoding="UTF-8">' . $html,
            LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE | LIBXML_NOWARNING | LIBXML_NOERROR
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    /**
     * XPath condition that matches an element having a CSS class.
     *
     * @param string $class
     *
     * @return string
     */
    public function hasClass(string $class): string
    {
        return sprintf("contains(concat(' ', normalize-space(@class), ' '), ' %s ')", $class);
    }
}
