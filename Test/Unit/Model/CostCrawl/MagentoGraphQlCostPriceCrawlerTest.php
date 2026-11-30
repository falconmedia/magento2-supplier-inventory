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
use FalconMedia\SupplierInventory\Model\CostCrawl\MagentoGraphQlCostPriceCrawler;
use FalconMedia\SupplierInventory\Model\CostCrawl\ProductCostResource;
use FalconMedia\SupplierInventory\Model\Supplier\PortalCredentials;
use Magento\Framework\App\Config\ScopeConfigInterface;
use FalconMedia\SupplierInventory\Model\CostCrawl\Http\PortalTransport;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class MagentoGraphQlCostPriceCrawlerTest extends TestCase
{
    use PortalHttpMockTrait;

    private const PORTAL = 'https://portal.example.com/';
    private const PASSWORD = 'p@ss"word';
    private const TOKEN = 'tok-123';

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

    public function testSupportsMatchesConfiguredHostOnly(): void
    {
        $crawler = $this->crawler([], []);

        self::assertTrue($crawler->supports($this->supplier('https://portal.example.com/')));
        self::assertTrue($crawler->supports($this->supplier('https://PORTAL.example.com/customer/account')));
        self::assertFalse($crawler->supports($this->supplier('https://portal.example.com.evil.example/')));
        self::assertFalse($crawler->supports($this->supplier('https://example.com/')));
        self::assertFalse($crawler->supports($this->supplier('')));
    }

    public function testTokenFailureReturnsSafeError(): void
    {
        $this->queue(200, [
            'errors' => [[
                'message' => 'The account sign-in was incorrect for shop@example.com',
                'extensions' => ['category' => 'graphql-authentication'],
            ]],
            'data' => ['generateCustomerToken' => null],
        ]);
        $crawler = $this->crawler($this->catalog(), []);

        $result = $crawler->crawl($this->supplier(self::PORTAL));

        self::assertSame(CrawlResult::STATUS_ERROR, $result->getStatus());
        self::assertSame('Supplier portal login failed (%1).', $result->getMessageKey());
        self::assertSame(['graphql'], $result->getMessageParams());
        self::assertCount(1, $this->history, 'No product query after a failed login');
        self::assertNull($this->saved);
        $log = json_encode($this->logged);
        self::assertStringNotContainsString(self::PASSWORD, $log);
        self::assertStringNotContainsString('shop@example.com', $log);
    }

    public function testHttpErrorOnLoginReturnsStatus(): void
    {
        $this->queue(503, 'Service Unavailable');
        $result = $this->crawler($this->catalog(), [])->crawl($this->supplier(self::PORTAL));

        self::assertSame(CrawlResult::STATUS_ERROR, $result->getStatus());
        self::assertSame(['http 503'], $result->getMessageParams());
    }

    public function testMapsVariantPricesAndWritesOnlyChangedCosts(): void
    {
        $this->queue(200, ['data' => ['generateCustomerToken' => ['token' => self::TOKEN]]]);
        $this->queue(200, ['data' => ['products' => [
            'total_count' => 1,
            'page_info' => ['current_page' => 1, 'total_pages' => 1],
            'items' => [[
                '__typename' => 'ConfigurableProduct',
                'sku' => 'SUPPLIER-02822-100',
                'price_range' => $this->priceRange(29.16),
                'variants' => [
                    ['product' => ['sku' => 'SUPPLIER-02822-100-4oz', 'price_range' => $this->priceRange(13.12)]],
                    ['product' => ['sku' => 'SUPPLIER-02822-100-6OZ', 'price_range' => $this->priceRange(14.50)]],
                    ['product' => ['sku' => 'SUPPLIER-02822-100-8oz', 'price_range' => $this->priceRange(15.00)]],
                ],
            ]],
        ]]]);
        $this->queue(200, ['data' => ['revokeCustomerToken' => ['result' => true]]]);

        $crawler = $this->crawler($this->catalog(), [11 => 13.12, 12 => 14.00]);
        $result = $crawler->crawl($this->supplier(self::PORTAL));

        self::assertSame(CrawlResult::STATUS_SUCCESS, $result->getStatus());
        self::assertSame(
            'Cost prices: %1 matched, %2 updated, %3 unchanged, %4 not found on the portal, '
                . '%5 skipped for currency.',
            $result->getMessageKey()
        );
        // 4oz unchanged, 6oz changed (case-insensitive SKU), 8oz new, 10oz missing on the portal.
        self::assertSame([3, 2, 1, 1, 0], $result->getMessageParams());
        self::assertSame(2, $result->getDetails()['changed']);
        self::assertSame([12 => 14.50, 13 => 15.00], $this->saved);

        self::assertCount(3, $this->history);
        self::assertSame('https://portal.example.com/graphql', (string)$this->sentRequest(0)->getUri());
        self::assertFalse($this->sentRequest(0)->hasHeader('Authorization'));
        self::assertSame('PortalTest/1.0', $this->sentRequest(0)->getHeaderLine('User-Agent'));
        self::assertSame(self::PASSWORD, $this->sentJson(0)['variables']['password']);
        self::assertSame('Bearer ' . self::TOKEN, $this->sentRequest(1)->getHeaderLine('Authorization'));
        self::assertSame(
            ['SUPPLIER-02822-100', 'SUPPLIER-09999-200-10oz', 'SUPPLIER-09999-200'],
            $this->sentJson(1)['variables']['skus']
        );
        self::assertStringContainsString('revokeCustomerToken', $this->sentJson(2)['query']);
    }

    public function testDryRunWritesNothing(): void
    {
        $this->queue(200, ['data' => ['generateCustomerToken' => ['token' => self::TOKEN]]]);
        $this->queue(200, ['data' => ['products' => [
            'page_info' => ['current_page' => 1, 'total_pages' => 1],
            'items' => [[
                'sku' => 'SUPPLIER-02822-100',
                'variants' => [
                    ['product' => ['sku' => 'SUPPLIER-02822-100-8oz', 'price_range' => $this->priceRange(15.00)]],
                ],
            ]],
        ]]]);
        $this->queue(200, ['data' => ['revokeCustomerToken' => ['result' => true]]]);

        $result = $this->crawler($this->catalog(), [])->crawlDryRun($this->supplier(self::PORTAL));

        self::assertSame([1, 1, 0, 3, 0], $result->getMessageParams());
        self::assertSame(
            [['sku' => 'SUPPLIER-02822-100-8oz', 'current' => null, 'portal' => 15.0]],
            $result->getDetails()['samples']
        );
        self::assertStringStartsWith('Dry run:', $result->getMessageKey());
        self::assertNull($this->saved);
    }

    public function testConfiguredDryRunWritesNothing(): void
    {
        $this->queue(200, ['data' => ['generateCustomerToken' => ['token' => self::TOKEN]]]);
        $this->queue(200, ['data' => ['products' => ['items' => [
            ['sku' => 'SUPPLIER-09999-200-10oz', 'price_range' => $this->priceRange(9.99)],
        ]]]]);
        $this->queue(200, ['data' => ['revokeCustomerToken' => ['result' => true]]]);

        $result = $this->crawler($this->catalog(), [], true)->crawl($this->supplier(self::PORTAL));

        self::assertSame([1, 1, 0, 3, 0], $result->getMessageParams());
        self::assertNull($this->saved);
    }

    public function testSkipsPricesInOtherCurrency(): void
    {
        $this->queue(200, ['data' => ['generateCustomerToken' => ['token' => self::TOKEN]]]);
        $this->queue(200, ['data' => ['products' => ['items' => [[
            'sku' => 'SUPPLIER-02822-100',
            'variants' => [
                ['product' => ['sku' => 'SUPPLIER-02822-100-4oz', 'price_range' => $this->priceRange(13.12, 'USD')]],
                ['product' => ['sku' => 'SUPPLIER-02822-100-6oz', 'price_range' => $this->priceRange(14.50)]],
            ],
        ]]]]]);
        $this->queue(200, ['data' => ['revokeCustomerToken' => ['result' => true]]]);

        $result = $this->crawler($this->catalog(), [])->crawl($this->supplier(self::PORTAL));

        self::assertSame([1, 1, 0, 2, 1], $result->getMessageParams());
        self::assertSame([12 => 14.50], $this->saved);
    }

    public function testEmptyCurrencyUsesBaseCurrency(): void
    {
        $this->queue(200, ['data' => ['generateCustomerToken' => ['token' => self::TOKEN]]]);
        $this->queue(200, ['data' => ['products' => ['items' => [
            ['sku' => 'SUPPLIER-09999-200-10oz', 'price_range' => $this->priceRange(9.99, 'GBP')],
        ]]]]);
        $this->queue(200, ['data' => ['revokeCustomerToken' => ['result' => true]]]);

        $result = $this->crawler($this->catalog(), [], false, self::PASSWORD, '', 'GBP')
            ->crawl($this->supplier(self::PORTAL));

        self::assertSame([1, 1, 0, 3, 0], $result->getMessageParams());
        self::assertSame('GBP', $result->getDetails()['currency']);
    }

    public function testQueriesEveryParentOfASimple(): void
    {
        $this->queue(200, ['data' => ['generateCustomerToken' => ['token' => self::TOKEN]]]);
        $this->queue(200, ['data' => ['products' => ['items' => []]]]);
        $this->queue(200, ['data' => ['revokeCustomerToken' => ['result' => true]]]);
        $catalog = [[
            'link_id' => 20,
            'sku' => 'SUPPLIER-1-S',
            'type_id' => 'simple',
            'parent_skus' => ['SUPPLIER-1', 'SUPPLIER-1-BUNDLE'],
        ]];

        $this->crawler($catalog, [])->crawl($this->supplier(self::PORTAL));

        self::assertSame(['SUPPLIER-1', 'SUPPLIER-1-BUNDLE'], $this->sentJson(1)['variables']['skus']);
    }

    public function testPagingStopsOnEmptyItemsAndAtThePageCap(): void
    {
        $this->queue(200, ['data' => ['generateCustomerToken' => ['token' => self::TOKEN]]]);
        $page = ['data' => ['products' => [
            'page_info' => ['total_pages' => 1000],
            'items' => [['sku' => 'SUPPLIER-X', 'price_range' => $this->priceRange(1.0)]],
        ]]];
        for ($i = 0; $i < 100; $i++) {
            $this->queue(200, $page);
        }
        $this->queue(200, ['data' => ['revokeCustomerToken' => ['result' => true]]]);
        $catalog = [['link_id' => 30, 'sku' => 'SUPPLIER-X', 'type_id' => 'configurable', 'parent_skus' => []]];
        $catalog[] = ['link_id' => 31, 'sku' => 'SUPPLIER-X-S', 'type_id' => 'simple', 'parent_skus' => ['SUPPLIER-X']];

        $this->crawler($catalog, [])->crawl($this->supplier(self::PORTAL));

        // Login, 100 capped product pages, revoke.
        self::assertCount(102, $this->history);
        self::assertStringContainsString('revokeCustomerToken', $this->sentJson(101)['query']);

        $this->portalTransport = $this->transport();
        $this->queue(200, ['data' => ['generateCustomerToken' => ['token' => self::TOKEN]]]);
        $this->queue(200, $page);
        $this->queue(200, ['data' => ['products' => ['page_info' => ['total_pages' => 1000], 'items' => []]]]);
        $this->queue(200, ['data' => ['revokeCustomerToken' => ['result' => true]]]);

        $this->crawler($catalog, [])->crawl($this->supplier(self::PORTAL));

        self::assertCount(4, $this->history);
    }

    public function testGraphQlErrorOnProductQueryStillRevokesToken(): void
    {
        $this->queue(200, ['data' => ['generateCustomerToken' => ['token' => self::TOKEN]]]);
        $this->queue(200, ['errors' => [['message' => 'Internal server error ' . self::TOKEN]]]);
        $this->queue(200, ['data' => ['revokeCustomerToken' => ['result' => true]]]);

        $result = $this->crawler($this->catalog(), [])->crawl($this->supplier(self::PORTAL));

        self::assertSame(CrawlResult::STATUS_ERROR, $result->getStatus());
        self::assertSame(
            'Supplier portal request failed (%1) after %2 portal prices; no cost prices were written.',
            $result->getMessageKey()
        );
        self::assertSame(['graphql', 0], $result->getMessageParams());
        self::assertCount(3, $this->history);
        self::assertStringNotContainsString(self::TOKEN, json_encode($this->logged));
        self::assertNull($this->saved);
    }

    public function testPersistent429StopsWithoutWritingAndReportsCounts(): void
    {
        $this->queue(200, ['data' => ['generateCustomerToken' => ['token' => self::TOKEN]]]);
        $this->queue(200, ['data' => ['products' => ['page_info' => ['total_pages' => 2], 'items' => [
            ['sku' => 'SUPPLIER-09999-200-10oz', 'price_range' => $this->priceRange(9.99)],
        ]]]]);
        for ($i = 0; $i < 4; $i++) {
            $this->queue(429, '', ['Retry-After' => '2']);
        }
        $this->queue(200, ['data' => ['revokeCustomerToken' => ['result' => true]]]);

        $result = $this->crawler($this->catalog(), [])->crawl($this->supplier(self::PORTAL));

        self::assertSame(CrawlResult::STATUS_ERROR, $result->getStatus());
        self::assertSame(['http 429', 1], $result->getMessageParams());
        self::assertNull($this->saved);
        self::assertContains(2000, $this->sleeps);
        self::assertStringContainsString('revokeCustomerToken', $this->sentJson(6)['query']);
    }

    public function testMissingPasswordDoesNotCallPortal(): void
    {
        $result = $this->crawler($this->catalog(), [], false, '')->crawl($this->supplier(self::PORTAL));

        self::assertSame(CrawlResult::STATUS_ERROR, $result->getStatus());
        self::assertCount(0, $this->history);
    }

    private function crawler(
        array $catalog,
        array $currentCosts,
        bool $dryRun = false,
        string $password = self::PASSWORD,
        string $expectedCurrency = 'EUR',
        string $baseCurrency = 'EUR'
    ): MagentoGraphQlCostPriceCrawler {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->with('currency/options/base')->willReturn($baseCurrency);
        $credentials = $this->createMock(PortalCredentials::class);
        $credentials->method('getPassword')->willReturn($password);
        $resource = $this->createMock(ProductCostResource::class);
        $resource->method('getProductsBySkuPrefix')->with('SUPPLIER-')->willReturn($catalog);
        $resource->method('getCosts')->willReturnCallback(function (array $ids) use ($currentCosts): array {
            return array_intersect_key($currentCosts, array_flip($ids));
        });
        $resource->method('saveCosts')->willReturnCallback(function (array $costs): void {
            $this->saved = $costs;
        });
        $logger = $this->createMock(LoggerInterface::class);
        $record = function (string $message, array $context = []): void {
            $this->logged[] = [$message, $context];
        };
        $logger->method('error')->willReturnCallback($record);
        $logger->method('info')->willReturnCallback($record);

        return new MagentoGraphQlCostPriceCrawler(
            new PortalClient($this->portalTransport),
            $credentials,
            $resource,
            $logger,
            $scopeConfig,
            ['portal.example.com'],
            'SUPPLIER-',
            MagentoGraphQlCostPriceCrawler::PRICE_FIELD_FINAL,
            50,
            $dryRun,
            $expectedCurrency,
            'PortalTest/1.0'
        );
    }

    private function supplier(string $portalUrl): SupplierInterface
    {
        $supplier = $this->createMock(SupplierInterface::class);
        $supplier->method('getSupplierId')->willReturn(2);
        $supplier->method('getSupplierPortalUrl')->willReturn($portalUrl);
        $supplier->method('getSupplierPortalUsername')->willReturn('shop@example.com');

        return $supplier;
    }

    private function priceRange(float $final, string $currency = 'EUR'): array
    {
        return ['minimum_price' => [
            'regular_price' => ['value' => 29.16, 'currency' => $currency],
            'final_price' => ['value' => $final, 'currency' => $currency],
        ]];
    }

    private function catalog(): array
    {
        return [
            ['link_id' => 10, 'sku' => 'SUPPLIER-02822-100', 'type_id' => 'configurable', 'parent_skus' => []],
            [
                'link_id' => 11,
                'sku' => 'SUPPLIER-02822-100-4oz',
                'type_id' => 'simple',
                'parent_skus' => ['SUPPLIER-02822-100'],
            ],
            [
                'link_id' => 12,
                'sku' => 'SUPPLIER-02822-100-6oz',
                'type_id' => 'simple',
                'parent_skus' => ['SUPPLIER-02822-100'],
            ],
            [
                'link_id' => 13,
                'sku' => 'SUPPLIER-02822-100-8oz',
                'type_id' => 'simple',
                'parent_skus' => ['SUPPLIER-02822-100'],
            ],
            ['link_id' => 14, 'sku' => 'SUPPLIER-09999-200-10oz', 'type_id' => 'simple', 'parent_skus' => []],
        ];
    }
}
