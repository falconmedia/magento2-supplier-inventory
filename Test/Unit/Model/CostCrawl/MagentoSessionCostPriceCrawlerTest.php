<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\CostCrawl;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlResult;
use FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl\PortalClient;
use FalconMedia\SupplierInventory\Model\CostCrawl\Html\HtmlLoader;
use FalconMedia\SupplierInventory\Model\CostCrawl\Html\LoginFormParser;
use FalconMedia\SupplierInventory\Model\CostCrawl\Html\PriceTableParser;
use FalconMedia\SupplierInventory\Model\CostCrawl\Html\SessionMarkerParser;
use FalconMedia\SupplierInventory\Model\CostCrawl\Http\PortalTransport;
use FalconMedia\SupplierInventory\Model\CostCrawl\MagentoSessionCostPriceCrawler;
use FalconMedia\SupplierInventory\Model\CostCrawl\ProductCostResource;
use FalconMedia\SupplierInventory\Model\Supplier\PortalCredentials;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class MagentoSessionCostPriceCrawlerTest extends TestCase
{
    use PortalHttpMockTrait;

    private const ORIGIN = 'https://portal.example.com';
    private const PASSWORD = 'p@ss"word';
    private const SESSION = 'sessioncookievalue123';
    private const USER_AGENT = 'PortalTest/1.0 (+https://example.com)';

    /** @var PortalTransport */
    private $portalTransport;

    /** @var array */
    private $logged = [];

    /** @var array|null */
    private $saved;

    protected function setUp(): void
    {
        $this->portalTransport = $this->transport();
        $this->logged = [];
        $this->saved = null;
    }

    public function testReadsListingPricesAfterLogin(): void
    {
        $this->queuePreparation();
        $this->queueLogin();
        $this->queue(200, $this->fixture('portal-listing.html'));
        $this->queue(200, $this->fixture('portal-listing.html'));
        $this->queue(302, '', ['Location' => self::ORIGIN . '/']);

        $result = $this->crawler()->crawl($this->supplier());

        self::assertSame(CrawlResult::STATUS_SUCCESS, $result->getStatus());
        self::assertSame([2, 2, 0, 2, 0], $result->getMessageParams());
        self::assertSame([11 => 41.67, 12 => 1041.67], $this->saved);
        $details = $result->getDetails();
        self::assertSame(1, $details['listings']);
        self::assertSame(2, $details['listing_pages']);
        self::assertSame(2, $details['unmapped_ids']);
        self::assertSame(10, $details['rows']);
        self::assertSame(2, $details['unparsed_rows']);
        self::assertSame(9, $details['requests']);

        self::assertCount(9, $this->history);
        foreach ($this->history as $entry) {
            self::assertSame(self::USER_AGENT, $entry['request']->getHeaderLine('User-Agent'));
        }
        $post = $this->sentRequest(4);
        self::assertSame('POST', $post->getMethod());
        self::assertSame(self::ORIGIN . '/customer/account/loginPost/', (string)$post->getUri());
        parse_str((string)$post->getBody(), $form);
        self::assertSame('FORMKEY123456789', $form['form_key']);
        self::assertSame('aHR0cHM6Ly93aG9sZXNhbGUtZXVyby52ZW51bS5jb20v', $form['referer']);
        self::assertSame('shop@example.com', $form['login']['username']);
        self::assertStringContainsString('PHPSESSID=' . self::SESSION, $post->getHeaderLine('Cookie'));
        self::assertStringContainsString('form_key=FORMKEY123456789', $post->getHeaderLine('Cookie'));
        self::assertSame(self::ORIGIN . '/customer/account/login/', $post->getHeaderLine('Referer'));
        self::assertSame(self::ORIGIN, $post->getHeaderLine('Origin'));
        self::assertStringStartsWith('text/html', $post->getHeaderLine('Accept'));
        self::assertNotSame('', $post->getHeaderLine('Accept-Language'));
        self::assertSame(
            self::ORIGIN . '/equipment.html?product_list_limit=200&p=2',
            (string)$this->sentRequest(7)->getUri()
        );
        self::assertSame(self::ORIGIN . '/customer/account/logout/', (string)$this->sentRequest(8)->getUri());
        $this->assertNoSecretsLogged();
    }

    public function testDryRunWritesNothing(): void
    {
        $this->queuePreparation();
        $this->queueLogin();
        $this->queue(200, $this->fixture('portal-listing.html'));
        $this->queue(200, $this->fixture('portal-listing.html'));
        $this->queue(302);

        $result = $this->crawler()->crawlDryRun($this->supplier());

        self::assertSame([2, 2, 0, 2, 0], $result->getMessageParams());
        self::assertNull($this->saved);
    }

    public function testConfiguredDryRunReportsWithoutWriting(): void
    {
        $this->queuePreparation();
        $this->queueLogin();
        $this->queue(200, $this->fixture('portal-listing.html'));
        $this->queue(200, $this->fixture('portal-listing.html'));
        $this->queue(302);

        $result = $this->crawler(true)->crawl($this->supplier());

        self::assertStringStartsWith('Dry run:', $result->getMessageKey());
        self::assertNull($this->saved);
        $details = $result->getDetails();
        self::assertTrue($details['dry_run']);
        self::assertSame(9, $details['requests']);
        self::assertSame(2, $details['listing_pages']);
        self::assertSame(2, $details['unmapped_ids']);
        self::assertCount(2, $details['samples']);
        self::assertSame('Supplier cost price crawl finished', $this->logged[0][0]);
        self::assertSame($details['samples'], $this->logged[0][1]['samples']);
    }

    public function testLastPageFollowsTheSelectedPageSize(): void
    {
        $this->queuePreparation();
        $this->queueLogin();
        $page = str_replace(
            'value="200" selected="selected"',
            'value="100" selected="selected"',
            $this->fixture('portal-listing.html')
        );
        $this->queue(200, $page);
        $this->queue(200, str_replace(['99799', '99800', '77500', '97997'], ['1', '2', '3', '4'], $page));
        $this->queue(200, str_replace(['99799', '99800', '77500', '97997'], ['5', '6', '7', '8'], $page));
        $this->queue(200, str_replace(['99799', '99800', '77500', '97997'], ['9', '10', '11', '12'], $page));
        $this->queue(302);

        $result = $this->crawler(true)->crawl($this->supplier());

        // 301 items at 100 per page is four pages.
        self::assertSame(4, $result->getDetails()['listing_pages']);
        self::assertSame(
            self::ORIGIN . '/equipment.html?product_list_limit=200&p=4',
            (string)$this->sentRequest(9)->getUri()
        );
    }

    public function testGuestListingIsTreatedAsLostSession(): void
    {
        $this->queuePreparation();
        $this->queueLogin();
        $this->queue(200, str_replace(
            '/customer/account/logout/">Sign Out',
            '/customer/account/login/">Sign In',
            $this->fixture('portal-listing.html')
        ));
        $this->queue(302);

        $result = $this->crawler()->crawl($this->supplier());

        self::assertSame(['session-lost', 0], $result->getMessageParams());
        self::assertNull($this->saved);
    }

    public function testEmptyFirstPageOfFilledCategoryIsTreatedAsLostSession(): void
    {
        $this->queuePreparation();
        $this->queueLogin();
        $this->queue(200, '<html><body><a href="https://portal.example.com/customer/account/logout/">Sign Out</a>'
            . '</body></html>');
        $this->queue(302);

        $result = $this->crawler()->crawl($this->supplier());

        self::assertSame(['session-lost', 0], $result->getMessageParams());
    }

    public function testAccountPageWithoutMarkerRejectsLogin(): void
    {
        $this->queuePreparation();
        $this->queue(
            200,
            $this->fixture('portal-login.html'),
            ['Set-Cookie' => 'PHPSESSID=' . self::SESSION . '; path=/']
        );
        $this->queue(302, '', ['Location' => self::ORIGIN . '/customer/account/']);
        $this->queue(200, '<html><body class="cms-index-index">Home</body></html>');

        $result = $this->crawler()->crawl($this->supplier());

        self::assertSame(['login-rejected'], $result->getMessageParams());
    }

    public function testGeneratesFormKeyWhenTheFormHasNone(): void
    {
        $this->queuePreparation();
        $this->queue(200, str_replace('value="FORMKEY123456789"', 'value=""', $this->fixture('portal-login.html')));
        $this->queue(302, '', ['Location' => self::ORIGIN . '/customer/account/login/']);

        $this->crawler()->crawl($this->supplier());

        parse_str((string)$this->sentRequest(4)->getBody(), $form);
        self::assertMatchesRegularExpression('/^[0-9a-zA-Z]{16}$/', $form['form_key']);
        self::assertStringContainsString(
            'form_key=' . $form['form_key'],
            $this->sentRequest(4)->getHeaderLine('Cookie')
        );
        self::assertStringNotContainsString($form['form_key'], (string)json_encode($this->logged));
    }

    public function testCaptchaStopsBeforePostingCredentials(): void
    {
        $this->queuePreparation();
        $this->queue(200, $this->fixture('portal-login-captcha.html'));

        $result = $this->crawler()->crawl($this->supplier());

        self::assertSame(CrawlResult::STATUS_ERROR, $result->getStatus());
        self::assertSame('Supplier portal login failed (%1).', $result->getMessageKey());
        self::assertSame(['captcha'], $result->getMessageParams());
        self::assertCount(4, $this->history);
        self::assertNull($this->saved);
        $this->assertNoSecretsLogged();
    }

    public function testRejectedLoginIsReported(): void
    {
        $this->queuePreparation();
        $this->queue(
            200,
            $this->fixture('portal-login.html'),
            ['Set-Cookie' => 'PHPSESSID=' . self::SESSION . '; path=/']
        );
        $messages = rawurlencode((string)json_encode([
            ['type' => 'error', 'text' => 'Invalid Form Key. Please refresh the page.'],
            ['type' => 'error', 'text' => 'Unknown account shop@example.com'],
        ]));
        $this->queue(302, '', [
            'Location' => self::ORIGIN . '/customer/account/login/?x=1',
            'Set-Cookie' => 'mage-messages=' . $messages . '; path=/',
        ]);

        $result = $this->crawler()->crawl($this->supplier());

        self::assertSame(['login-rejected'], $result->getMessageParams());
        self::assertCount(5, $this->history, 'No account page request after a redirect back to login');
        self::assertNull($this->saved);
        $details = $result->getDetails();
        self::assertSame('/customer/account/login/', $details['login_redirect_path']);
        self::assertSame(
            ['Invalid Form Key. Please refresh the page.', 'Unknown account ***'],
            $details['login_messages']
        );
        self::assertStringContainsString('Invalid Form Key', (string)json_encode($this->logged));
        $this->assertNoSecretsLogged();
    }

    public function testLostSessionStopsWithoutWriting(): void
    {
        $this->queuePreparation();
        $this->queueLogin();
        $this->queue(302, '', ['Location' => self::ORIGIN . '/customer/account/login/']);
        $this->queue(302);

        $result = $this->crawler()->crawl($this->supplier());

        self::assertSame(['session-lost', 0], $result->getMessageParams());
        self::assertNull($this->saved);
        self::assertSame(self::ORIGIN . '/customer/account/logout/', (string)$this->sentRequest(7)->getUri());
    }

    public function testPersistent429StopsWithCountsSoFar(): void
    {
        $this->queuePreparation();
        $this->queueLogin();
        $this->queue(200, $this->fixture('portal-listing.html'));
        for ($i = 0; $i < 4; $i++) {
            $this->queue(429, '', ['Retry-After' => '5']);
        }
        $this->queue(302);

        $result = $this->crawler()->crawl($this->supplier());

        self::assertSame(CrawlResult::STATUS_ERROR, $result->getStatus());
        self::assertSame(['http 429', 3], $result->getMessageParams());
        self::assertNull($this->saved);
        self::assertSame([5000, 5000, 5000], array_values(array_filter($this->sleeps, static function (int $ms): bool {
            return $ms > 2000;
        })));
    }

    public function testOtherDisplayCurrencyStops(): void
    {
        $this->queue(200, ['data' => ['storeConfig' => ['default_display_currency_code' => 'USD']]]);

        $result = $this->crawler()->crawl($this->supplier());

        self::assertSame(['currency', 0], $result->getMessageParams());
        self::assertCount(1, $this->history);
    }

    private function queuePreparation(): void
    {
        $this->queue(200, ['data' => ['storeConfig' => ['default_display_currency_code' => 'EUR']]]);
        $this->queue(200, ['data' => ['categories' => ['items' => [['children' => [
            ['id' => 1021, 'url_path' => 'equipment', 'url_suffix' => '.html', 'product_count' => 301],
            ['id' => 1099, 'url_path' => 'empty', 'url_suffix' => '.html', 'product_count' => 0],
        ]]]]]]);
        $this->queue(200, ['data' => ['products' => [
            'page_info' => ['total_pages' => 1],
            'items' => [
                ['id' => 99925, 'sku' => 'SUPPLIER-1392-611', 'variants' => [
                    ['product' => ['id' => 99799, 'sku' => 'SUPPLIER-1392-611-8oz']],
                    ['product' => ['id' => 99800, 'sku' => 'SUPPLIER-1392-611-10oz']],
                    ['product' => ['id' => 99801, 'sku' => 'SUPPLIER-1392-611-12oz']],
                ]],
                ['id' => 77500, 'sku' => 'RH-00049-001'],
            ],
        ]]]);
    }

    private function queueLogin(): void
    {
        $this->queue(
            200,
            $this->fixture('portal-login.html'),
            ['Set-Cookie' => 'PHPSESSID=' . self::SESSION . '; path=/']
        );
        $this->queue(302, '', ['Location' => self::ORIGIN . '/customer/account/']);
        $this->queue(200, '<html><body class="account customer-account-index">My Account</body></html>');
    }

    private function assertNoSecretsLogged(): void
    {
        $log = json_encode($this->logged);
        foreach ([self::PASSWORD, self::SESSION, 'FORMKEY123456789', 'shop@example.com'] as $secret) {
            self::assertStringNotContainsString($secret, (string)$log);
        }
    }

    private function fixture(string $name): string
    {
        return (string)file_get_contents(__DIR__ . '/../../_files/' . $name);
    }

    private function crawler(bool $dryRun = false): MagentoSessionCostPriceCrawler
    {
        $credentials = $this->createMock(PortalCredentials::class);
        $credentials->method('getPassword')->willReturn(self::PASSWORD);
        $resource = $this->createMock(ProductCostResource::class);
        $resource->method('getProductsBySkuPrefix')->with('SUPPLIER-')->willReturn([
            ['link_id' => 10, 'sku' => 'SUPPLIER-1392-611', 'type_id' => 'configurable', 'parent_skus' => []],
            ['link_id' => 11, 'sku' => 'SUPPLIER-1392-611-8OZ', 'type_id' => 'simple', 'parent_skus' => []],
            ['link_id' => 12, 'sku' => 'SUPPLIER-1392-611-10oz', 'type_id' => 'simple', 'parent_skus' => []],
            ['link_id' => 13, 'sku' => 'SUPPLIER-1392-611-12oz', 'type_id' => 'simple', 'parent_skus' => []],
            ['link_id' => 14, 'sku' => 'SUPPLIER-0000-000-S', 'type_id' => 'simple', 'parent_skus' => []],
        ]);
        $resource->method('getCosts')->willReturn([]);
        $resource->method('saveCosts')->willReturnCallback(function (array $costs): void {
            $this->saved = $costs;
        });
        $logger = $this->createMock(LoggerInterface::class);
        $record = function (string $message, array $context = []): void {
            $this->logged[] = [$message, $context];
        };
        $logger->method('error')->willReturnCallback($record);
        $logger->method('info')->willReturnCallback($record);
        $loader = new HtmlLoader();

        return new MagentoSessionCostPriceCrawler(
            new PortalClient($this->portalTransport),
            $this->portalTransport,
            new LoginFormParser($loader),
            new PriceTableParser($loader),
            new SessionMarkerParser($loader),
            $credentials,
            $resource,
            $logger,
            $this->createMock(ScopeConfigInterface::class),
            ['portal.example.com'],
            'SUPPLIER-',
            '1002',
            'b2b-table-row',
            'b2b-resellerprice',
            200,
            $dryRun,
            'EUR',
            self::USER_AGENT,
            1500
        );
    }

    private function supplier(): SupplierInterface
    {
        $supplier = $this->createMock(SupplierInterface::class);
        $supplier->method('getSupplierId')->willReturn(2);
        $supplier->method('getSupplierPortalUrl')->willReturn(self::ORIGIN . '/');
        $supplier->method('getSupplierPortalUsername')->willReturn('shop@example.com');

        return $supplier;
    }
}
