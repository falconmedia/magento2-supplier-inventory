<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl\Html;

use DOMElement;
use DOMXPath;

/**
 * Reads per product prices from listing pages that render one table row per (child) product.
 *
 * A row is an element with the row class; its product id comes from an input data-product-id, an input named
 * qty[<id>-<option>] or, for a simple product row, the product input of its item; its price from the element with
 * the price class.
 */
class PriceTableParser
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
     * Parse a listing page.
     *
     * @param string $html
     * @param string $rowClass
     * @param string $priceClass
     *
     * @return array Keys: prices (float[] keyed by product id), rows (int), unparsed (int), total (int|null),
     *               page_size (int|null, the selected limiter option)
     */
    public function parse(string $html, string $rowClass, string $priceClass): array
    {
        $xpath = $this->htmlLoader->load($html);
        $prices = [];
        $rows = 0;
        $unparsed = 0;
        $nodes = $xpath->query('//*[' . $this->htmlLoader->hasClass($rowClass) . ']');
        foreach ($nodes ?: [] as $row) {
            $rows++;
            $productId = $this->productId($xpath, $row);
            $price = $this->price($xpath, $row, $priceClass);
            if ($productId === null || $price === null) {
                $unparsed++;
                continue;
            }
            $prices[$productId] = $price;
        }

        return [
            'prices' => $prices,
            'rows' => $rows,
            'unparsed' => $unparsed,
            'total' => $this->totalItems($xpath),
            'page_size' => $this->pageSize($xpath),
        ];
    }

    /**
     * Product id of a row.
     *
     * @param DOMXPath $xpath
     * @param DOMElement $row
     *
     * @return int|null
     */
    private function productId(DOMXPath $xpath, DOMElement $row): ?int
    {
        $inputs = $xpath->query('.//input[@data-product-id]', $row);
        if ($inputs !== false && $inputs->length > 0) {
            $value = trim($inputs->item(0)->getAttribute('data-product-id'));
            if (ctype_digit($value)) {
                return (int)$value;
            }
        }
        $inputs = $xpath->query(".//input[starts-with(@name, 'qty[')]", $row);
        foreach ($inputs ?: [] as $input) {
            if (preg_match('/^qty\[(\d+)(?:-\d+)?\]$/', $input->getAttribute('name'), $match)) {
                return (int)$match[1];
            }
        }

        // A simple product row (plain "qty" input, for example when out of stock) uses the product id of its item.
        $simple = $xpath->query(".//input[@name='qty']", $row);
        if ($simple !== false && $simple->length > 0) {
            $products = $xpath->query(
                'ancestor::*[' . $this->htmlLoader->hasClass('product-item-info') . "][1]//input[@name='product']",
                $row
            );
            if ($products !== false && $products->length === 1) {
                $value = trim($products->item(0)->getAttribute('value'));
                if (ctype_digit($value)) {
                    return (int)$value;
                }
            }
        }

        return null;
    }

    /**
     * Price of a row.
     *
     * @param DOMXPath $xpath
     * @param DOMElement $row
     * @param string $priceClass
     *
     * @return float|null
     */
    private function price(DOMXPath $xpath, DOMElement $row, string $priceClass): ?float
    {
        $cells = $xpath->query('.//*[' . $this->htmlLoader->hasClass($priceClass) . ']', $row);
        if ($cells === false || $cells->length === 0) {
            return null;
        }

        return $this->parseAmount((string)$cells->item(0)->textContent);
    }

    /**
     * Amount from text such as "€1,234.56", "1.234,56 €" or "83.33".
     *
     * @param string $text
     *
     * @return float|null
     */
    public function parseAmount(string $text): ?float
    {
        $number = preg_replace('/[^0-9.,]/', '', $text);
        if ($number === null || $number === '' || !preg_match('/\d/', $number)) {
            return null;
        }
        $lastDot = strrpos($number, '.');
        $lastComma = strrpos($number, ',');
        if ($lastDot !== false && $lastComma !== false) {
            $decimal = $lastDot > $lastComma ? '.' : ',';
        } else {
            // A single separator followed by one or two digits is decimal; otherwise it groups thousands.
            $separator = $lastDot !== false ? '.' : ',';
            $position = $lastDot !== false ? $lastDot : $lastComma;
            $decimal = $position !== false
                && substr_count($number, $separator) === 1
                && strlen($number) - $position - 1 <= 2
                ? $separator
                : '';
        }
        $number = str_replace($decimal === ',' ? '.' : ',', '', $number);
        if ($decimal === ',') {
            $number = str_replace(',', '.', $number);
        } elseif ($decimal === '') {
            $number = str_replace('.', '', $number);
        }
        if (!is_numeric($number)) {
            return null;
        }
        $amount = (float)$number;

        return $amount > 0 ? $amount : null;
    }

    /**
     * Products per page from the selected limiter option, or null when absent.
     *
     * The number of rendered items is no substitute: the portal hides some products, so a page of 200 can show 79.
     *
     * @param DOMXPath $xpath
     *
     * @return int|null
     */
    private function pageSize(DOMXPath $xpath): ?int
    {
        $options = $xpath->query("(//select[@id='limiter'])[1]/option[@selected]");
        if ($options === false || $options->length === 0) {
            return null;
        }
        $value = trim($options->item(0)->getAttribute('value'));

        return ctype_digit($value) && (int)$value > 0 ? (int)$value : null;
    }

    /**
     * Total item count from the Magento toolbar ("Items 1-20 of 301"), or null when absent.
     *
     * @param DOMXPath $xpath
     *
     * @return int|null
     */
    private function totalItems(DOMXPath $xpath): ?int
    {
        $numbers = $xpath->query(
            "(//*[@id='toolbar-amount'])[1]//*[" . $this->htmlLoader->hasClass('toolbar-number') . ']'
        );
        if ($numbers === false || $numbers->length === 0) {
            return null;
        }
        $value = preg_replace('/\D/', '', (string)$numbers->item($numbers->length - 1)->textContent);

        return $value === '' ? null : (int)$value;
    }
}
