<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\CostCrawl\Html;

use FalconMedia\SupplierInventory\Model\CostCrawl\Html\HtmlLoader;
use FalconMedia\SupplierInventory\Model\CostCrawl\Html\LoginFormParser;
use FalconMedia\SupplierInventory\Model\CostCrawl\Html\PriceTableParser;
use FalconMedia\SupplierInventory\Model\CostCrawl\Html\SessionMarkerParser;
use PHPUnit\Framework\TestCase;

class PriceTableParserTest extends TestCase
{
    public function testParsesConfigurableAndSimpleRows(): void
    {
        $html = (string)file_get_contents(__DIR__ . '/../../../_files/portal-listing.html');

        $result = (new PriceTableParser(new HtmlLoader()))->parse($html, 'b2b-table-row', 'b2b-resellerprice');

        self::assertSame([99799 => 41.67, 99800 => 1041.67, 77500 => 6.25, 97997 => 8.33], $result['prices']);
        self::assertSame(5, $result['rows']);
        self::assertSame(1, $result['unparsed']);
        self::assertSame(301, $result['total']);
        self::assertSame(200, $result['page_size']);
    }

    /**
     * @dataProvider amounts
     */
    public function testParseAmount(string $text, ?float $expected): void
    {
        self::assertSame($expected, (new PriceTableParser(new HtmlLoader()))->parseAmount($text));
    }

    public static function amounts(): array
    {
        return [
            ['€83.33', 83.33],
            ['€1,234.56', 1234.56],
            ['1.234,56 €', 1234.56],
            ['12,5 €', 12.5],
            ['€1,234', 1234.0],
            ['€0.00', null],
            ['on request', null],
        ];
    }

    public function testSessionMarkers(): void
    {
        $parser = new SessionMarkerParser(new HtmlLoader());
        $listing = (string)file_get_contents(__DIR__ . '/../../../_files/portal-listing.html');
        $guest = str_replace('/customer/account/logout/">Sign Out', '/customer/account/login/">Sign In', $listing);

        self::assertTrue($parser->hasLogoutLink($listing));
        self::assertFalse($parser->hasLogoutLink($guest));
        self::assertTrue($parser->isAccountPage('<html><body class="account customer-account-index"></body></html>'));
        self::assertFalse($parser->isAccountPage('<html><body class="customer-account-login"></body></html>'));
    }

    public function testLoginForm(): void
    {
        $parser = new LoginFormParser(new HtmlLoader());

        $form = $parser->parse((string)file_get_contents(__DIR__ . '/../../../_files/portal-login.html'));
        self::assertSame([
            'action' => 'https://portal.example.com/customer/account/loginPost/',
            'hidden' => [
                'form_key' => 'FORMKEY123456789',
                'referer' => 'aHR0cHM6Ly93aG9sZXNhbGUtZXVyby52ZW51bS5jb20v',
            ],
            'form_key' => 'FORMKEY123456789',
            'captcha' => false,
        ], $form);

        $captcha = $parser->parse((string)file_get_contents(__DIR__ . '/../../../_files/portal-login-captcha.html'));
        self::assertTrue($captcha['captcha']);
        self::assertNull($parser->parse('<html><body><form><input name="q"></form></body></html>'));
    }
}
