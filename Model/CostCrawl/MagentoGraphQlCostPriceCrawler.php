<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl;

use FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl\PortalClient;
use FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl\PortalRequestException;
use FalconMedia\SupplierInventory\Model\CostCrawl\Http\PortalRequestPolicy;
use FalconMedia\SupplierInventory\Model\Supplier\PortalCredentials;
use InvalidArgumentException;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads customer specific prices from a supplier portal through Magento 2 GraphQL with a customer token.
 */
class MagentoGraphQlCostPriceCrawler extends AbstractPortalCostPriceCrawler
{
    public const PRICE_FIELD_FINAL = 'final_price';
    public const PRICE_FIELD_REGULAR = 'regular_price';

    private const MAX_PAGES = 100;
    private const REQUEST_TIMEOUT = 60;
    private const CONNECT_TIMEOUT = 10;

    private const TOKEN_MUTATION = 'mutation GenerateToken($email: String!, $password: String!) {'
        . ' generateCustomerToken(email: $email, password: $password) { token } }';

    private const REVOKE_MUTATION = 'mutation { revokeCustomerToken { result } }';

    private const PRODUCTS_QUERY = 'query CostPrices($skus: [String], $pageSize: Int, $currentPage: Int) {'
        . ' products(filter: {sku: {in: $skus}}, pageSize: $pageSize, currentPage: $currentPage) {'
        . ' total_count page_info { current_page total_pages }'
        . ' items { __typename sku price_range { minimum_price {'
        . ' regular_price { value currency } final_price { value currency } } }'
        . ' ... on ConfigurableProduct { variants { product { sku price_range { minimum_price {'
        . ' regular_price { value currency } final_price { value currency } } } } } } } } }';

    /** @var PortalClient */
    private $client;

    /** @var string */
    private $priceField;

    /** @var int */
    private $batchSize;

    /** @var int */
    private $maxRequests;

    /**
     * @param PortalClient $client
     * @param PortalCredentials $portalCredentials
     * @param ProductCostResource $productCostResource
     * @param LoggerInterface $logger
     * @param ScopeConfigInterface $scopeConfig
     * @param string[] $allowedHosts Portal hosts this crawler handles
     * @param string $skuPrefix Catalog SKU prefix of the supplier products
     * @param string $priceField Price of price_range.minimum_price used as cost
     * @param int $batchSize SKUs per portal request
     * @param bool $dryRun Report what would change without writing
     * @param string $expectedCurrency Portal price currency; empty uses the base currency of this shop
     * @param string $userAgent User-Agent sent on every portal request
     * @param int $maxRequests Request cap per crawl, 0 for none
     */
    public function __construct(
        PortalClient $client,
        PortalCredentials $portalCredentials,
        ProductCostResource $productCostResource,
        LoggerInterface $logger,
        ScopeConfigInterface $scopeConfig,
        array $allowedHosts = [],
        string $skuPrefix = '',
        string $priceField = self::PRICE_FIELD_FINAL,
        int $batchSize = 50,
        bool $dryRun = false,
        string $expectedCurrency = 'EUR',
        string $userAgent = '',
        int $maxRequests = 1000
    ) {
        if (!in_array($priceField, [self::PRICE_FIELD_FINAL, self::PRICE_FIELD_REGULAR], true)) {
            throw new InvalidArgumentException(sprintf('Unsupported price field "%s"', $priceField));
        }
        parent::__construct(
            $portalCredentials,
            $productCostResource,
            $logger,
            $scopeConfig,
            $allowedHosts,
            $skuPrefix,
            $dryRun,
            $expectedCurrency,
            $userAgent
        );
        $this->client = $client;
        $this->priceField = $priceField;
        $this->batchSize = max(1, $batchSize);
        $this->maxRequests = max(0, $maxRequests);
    }

    /**
     * @inheritdoc
     */
    protected function createPolicy(string $userAgent): PortalRequestPolicy
    {
        return new PortalRequestPolicy(
            $userAgent,
            self::REQUEST_TIMEOUT,
            self::CONNECT_TIMEOUT,
            0,
            $this->maxRequests
        );
    }

    /**
     * @inheritdoc
     */
    protected function getResultDetails(): array
    {
        return ['price_field' => $this->priceField];
    }

    /**
     * @inheritdoc
     */
    protected function fetchPortalPrices(
        string $origin,
        string $username,
        string $password,
        array $products,
        string $currency,
        PortalRequestPolicy $policy,
        array &$prices
    ): void {
        $endpoint = $origin . '/graphql';
        $this->setStage(self::STAGE_LOGIN);
        $data = $this->client->execute(
            $endpoint,
            self::TOKEN_MUTATION,
            ['email' => $username, 'password' => $password],
            null,
            $policy
        );
        $token = (string)($data['generateCustomerToken']['token'] ?? '');
        if ($token === '') {
            throw new PortalRequestException(PortalRequestException::REASON_GRAPHQL, 'No token in response');
        }
        $this->addSecret($token);

        $this->setStage(self::STAGE_PRICES);
        try {
            $this->fetchPrices($endpoint, $token, $this->collectQuerySkus($products), $currency, $policy, $prices);
        } finally {
            $this->logout($endpoint, $token, $policy);
        }
    }

    /**
     * SKUs to query: configurables, all linked parents, and both own and derived parent SKU for unlinked simples.
     *
     * A portal simple can be visible on its own or only through its parent, so both are queried.
     *
     * @param array[] $products
     *
     * @return string[]
     */
    private function collectQuerySkus(array $products): array
    {
        $skus = [];
        foreach ($products as $product) {
            $candidates = [];
            if ($product['type_id'] === self::CONFIGURABLE_TYPE) {
                $candidates[] = $product['sku'];
            } elseif (!empty($product['parent_skus'])) {
                $candidates = $product['parent_skus'];
            } else {
                $candidates[] = $product['sku'];
                $pos = strrpos($product['sku'], '-');
                if ($pos !== false && $pos > 0) {
                    $candidates[] = substr($product['sku'], 0, $pos);
                }
            }
            foreach ($candidates as $sku) {
                $skus[strtolower((string)$sku)] = (string)$sku;
            }
        }

        return array_values($skus);
    }

    /**
     * Revoke the customer token; a failure here does not affect the crawl outcome.
     *
     * @param string $endpoint
     * @param string $token
     * @param PortalRequestPolicy $policy
     *
     * @return void
     */
    private function logout(string $endpoint, string $token, PortalRequestPolicy $policy): void
    {
        try {
            $this->client->execute($endpoint, self::REVOKE_MUTATION, [], $token, $policy);
        } catch (PortalRequestException $e) {
            $this->logger->info('Supplier portal token revoke failed', ['reason' => $e->getSafeReason()]);
        }
    }

    /**
     * Fetch prices for the queried SKUs and their variants, paging through each batch.
     *
     * @param string $endpoint
     * @param string $token
     * @param string[] $skus
     * @param string $currency
     * @param PortalRequestPolicy $policy
     * @param array $prices
     *
     * @return void
     * @throws PortalRequestException
     */
    private function fetchPrices(
        string $endpoint,
        string $token,
        array $skus,
        string $currency,
        PortalRequestPolicy $policy,
        array &$prices
    ): void {
        foreach (array_chunk($skus, $this->batchSize) as $batch) {
            $page = 1;
            do {
                $data = $this->client->execute($endpoint, self::PRODUCTS_QUERY, [
                    'skus' => $batch,
                    'pageSize' => $this->batchSize,
                    'currentPage' => $page,
                ], $token, $policy);
                $result = $data['products'] ?? [];
                $items = (array)($result['items'] ?? []);
                if (!$items) {
                    break;
                }
                foreach ($items as $item) {
                    $this->collectItemPrices((array)$item, $currency, $prices);
                }
                $totalPages = min((int)($result['page_info']['total_pages'] ?? 1), self::MAX_PAGES);
                $page++;
            } while ($page <= $totalPages);
        }
    }

    /**
     * Add the variant prices of a configurable, or the item price of any other product type.
     *
     * @param array $item
     * @param string $currency
     * @param array $prices
     *
     * @return void
     */
    private function collectItemPrices(array $item, string $currency, array &$prices): void
    {
        $variants = $item['variants'] ?? null;
        if (is_array($variants)) {
            foreach ($variants as $variant) {
                $this->addPrice((array)($variant['product'] ?? []), $currency, $prices);
            }

            return;
        }
        $this->addPrice($item, $currency, $prices);
    }

    /**
     * Add one positive product price, or mark it skipped when the currency differs.
     *
     * @param array $product
     * @param string $currency
     * @param array $prices
     *
     * @return void
     */
    private function addPrice(array $product, string $currency, array &$prices): void
    {
        $sku = (string)($product['sku'] ?? '');
        $price = $product['price_range']['minimum_price'][$this->priceField] ?? [];
        $value = $price['value'] ?? null;
        if ($sku === '' || !is_numeric($value) || (float)$value <= 0) {
            return;
        }
        $priceCurrency = strtoupper((string)($price['currency'] ?? ''));
        $prices[strtolower($sku)] = $priceCurrency === $currency
            ? ['price' => (float)$value]
            : ['currency' => $priceCurrency];
    }
}
