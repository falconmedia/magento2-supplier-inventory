<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl;

use FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl\PortalClient;
use FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl\PortalRequestException;
use FalconMedia\SupplierInventory\Model\CostCrawl\Html\LoginFormParser;
use FalconMedia\SupplierInventory\Model\CostCrawl\Html\PriceTableParser;
use FalconMedia\SupplierInventory\Model\CostCrawl\Html\SessionMarkerParser;
use FalconMedia\SupplierInventory\Model\CostCrawl\Http\PortalRequestPolicy;
use FalconMedia\SupplierInventory\Model\CostCrawl\Http\PortalTransport;
use FalconMedia\SupplierInventory\Model\Supplier\PortalCredentials;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads customer prices from the category listings of a Magento 2 portal after a regular website login.
 *
 * Anonymous GraphQL supplies the listing categories and the product id to SKU map; the listing rows supply the
 * price per product id. For portals that refuse API tokens for the customer account.
 */
class MagentoSessionCostPriceCrawler extends AbstractPortalCostPriceCrawler
{
    private const LOGIN_PATH = '/customer/account/login/';
    private const ACCOUNT_PATH = '/customer/account/';
    private const LOGOUT_PATH = '/customer/account/logout/';
    private const MAX_PAGES = 100;
    private const REQUEST_TIMEOUT = 120;
    private const CONNECT_TIMEOUT = 15;
    private const FORM_KEY_LENGTH = 16;
    private const FORM_KEY_CHARS = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    private const MESSAGES_COOKIE = 'mage-messages';
    private const BROWSER_HEADERS = [
        'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        'Accept-Language' => 'en-US,en;q=0.9',
    ];

    private const STORE_QUERY = '{ storeConfig { default_display_currency_code } }';

    private const CATEGORY_QUERY = 'query Listings($id: String) { categories(filters: {ids: {eq: $id}}) {'
        . ' items { children { id url_path url_suffix product_count } } } }';

    private const PRODUCT_ID_QUERY = 'query ProductIds($categoryId: String, $pageSize: Int, $currentPage: Int) {'
        . ' products(filter: {category_id: {eq: $categoryId}}, pageSize: $pageSize, currentPage: $currentPage) {'
        . ' page_info { total_pages } items { id sku'
        . ' ... on ConfigurableProduct { variants { product { id sku } } } } } }';

    /** @var PortalClient */
    private $graphQlClient;

    /** @var PortalTransport */
    private $transport;

    /** @var LoginFormParser */
    private $loginFormParser;

    /** @var PriceTableParser */
    private $priceTableParser;

    /** @var SessionMarkerParser */
    private $sessionMarkerParser;

    /** @var string */
    private $rootCategoryId;

    /** @var string */
    private $rowClass;

    /** @var string */
    private $priceClass;

    /** @var int */
    private $listingLimit;

    /** @var int */
    private $mappingPageSize;

    /** @var int */
    private $requestDelayMs;

    /** @var int */
    private $maxRequests;

    /** @var array */
    private $stats = [];

    /**
     * @param PortalClient $graphQlClient
     * @param PortalTransport $transport
     * @param LoginFormParser $loginFormParser
     * @param PriceTableParser $priceTableParser
     * @param SessionMarkerParser $sessionMarkerParser
     * @param PortalCredentials $portalCredentials
     * @param ProductCostResource $productCostResource
     * @param LoggerInterface $logger
     * @param ScopeConfigInterface $scopeConfig
     * @param string[] $allowedHosts Portal hosts this crawler handles
     * @param string $skuPrefix Catalog SKU prefix of the supplier products
     * @param string $rootCategoryId Portal root category; its children are crawled as listings
     * @param string $rowClass CSS class of a listing row with one product price
     * @param string $priceClass CSS class of the price element inside a row
     * @param int $listingLimit product_list_limit per listing page; must be allowed by the portal
     * @param bool $dryRun Report what would change without writing
     * @param string $expectedCurrency Portal price currency; empty uses the base currency of this shop
     * @param string $userAgent User-Agent sent on every portal request
     * @param int $requestDelayMs Pause between portal requests
     * @param int $maxRequests Request cap per crawl, 0 for none
     * @param int $mappingPageSize Products per anonymous GraphQL id lookup page
     */
    public function __construct(
        PortalClient $graphQlClient,
        PortalTransport $transport,
        LoginFormParser $loginFormParser,
        PriceTableParser $priceTableParser,
        SessionMarkerParser $sessionMarkerParser,
        PortalCredentials $portalCredentials,
        ProductCostResource $productCostResource,
        LoggerInterface $logger,
        ScopeConfigInterface $scopeConfig,
        array $allowedHosts = [],
        string $skuPrefix = '',
        string $rootCategoryId = '',
        string $rowClass = '',
        string $priceClass = '',
        int $listingLimit = 200,
        bool $dryRun = false,
        string $expectedCurrency = 'EUR',
        string $userAgent = '',
        int $requestDelayMs = 1000,
        int $maxRequests = 300,
        int $mappingPageSize = 200
    ) {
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
        $this->graphQlClient = $graphQlClient;
        $this->transport = $transport;
        $this->loginFormParser = $loginFormParser;
        $this->priceTableParser = $priceTableParser;
        $this->sessionMarkerParser = $sessionMarkerParser;
        $this->rootCategoryId = trim($rootCategoryId);
        $this->rowClass = trim($rowClass);
        $this->priceClass = trim($priceClass);
        $this->listingLimit = max(1, $listingLimit);
        $this->requestDelayMs = max(0, $requestDelayMs);
        $this->maxRequests = max(0, $maxRequests);
        $this->mappingPageSize = max(1, $mappingPageSize);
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
            $this->requestDelayMs,
            $this->maxRequests
        );
    }

    /**
     * @inheritdoc
     */
    protected function getResultDetails(): array
    {
        return $this->stats;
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
        $this->stats = [
            'price_source' => $this->priceClass,
            'listings' => 0,
            'listing_pages' => 0,
            'rows' => 0,
            'unparsed_rows' => 0,
            'unmapped_ids' => 0,
        ];
        if ($this->rootCategoryId === '' || $this->rowClass === '' || $this->priceClass === '') {
            throw new PortalRequestException(
                PortalRequestException::REASON_LOGIN_FORM,
                'rootCategoryId, rowClass and priceClass must be configured'
            );
        }
        $endpoint = $origin . '/graphql';
        $this->assertCurrency($endpoint, $currency, $policy);
        $listings = $this->getListingUrls($origin, $endpoint, $policy);
        $skuById = $this->getSkuById($endpoint, $policy);
        $this->stats['listings'] = count($listings);
        $this->stats['mapped_ids'] = count($skuById);

        $jar = new CookieJar();
        $this->setStage(self::STAGE_LOGIN);
        $this->login($origin, $username, $password, $jar, $policy);
        $this->setStage(self::STAGE_PRICES);
        try {
            foreach ($listings as $url => $productCount) {
                $this->crawlListing($url, $productCount, $skuById, $jar, $policy, $prices);
            }
        } finally {
            $this->logout($origin, $jar, $policy);
        }
    }

    /**
     * Stop when the portal displays another currency than expected.
     *
     * @param string $endpoint
     * @param string $currency
     * @param PortalRequestPolicy $policy
     *
     * @return void
     * @throws PortalRequestException
     */
    private function assertCurrency(string $endpoint, string $currency, PortalRequestPolicy $policy): void
    {
        $data = $this->graphQlClient->execute($endpoint, self::STORE_QUERY, [], null, $policy);
        $portalCurrency = strtoupper((string)($data['storeConfig']['default_display_currency_code'] ?? ''));
        if ($portalCurrency !== $currency) {
            throw new PortalRequestException(
                PortalRequestException::REASON_CURRENCY,
                sprintf('Portal displays %s, expected %s', $portalCurrency, $currency)
            );
        }
    }

    /**
     * Listing URLs of the children of the root category that contain products.
     *
     * @param string $origin
     * @param string $endpoint
     * @param PortalRequestPolicy $policy
     *
     * @return int[] Product count keyed by URL
     * @throws PortalRequestException
     */
    private function getListingUrls(string $origin, string $endpoint, PortalRequestPolicy $policy): array
    {
        $data = $this->graphQlClient->execute(
            $endpoint,
            self::CATEGORY_QUERY,
            ['id' => $this->rootCategoryId],
            null,
            $policy
        );
        $urls = [];
        foreach ((array)($data['categories']['items'][0]['children'] ?? []) as $child) {
            $path = trim((string)($child['url_path'] ?? ''), '/');
            if ($path === '' || (int)($child['product_count'] ?? 0) <= 0) {
                continue;
            }
            $urls[$origin . '/' . $path . (string)($child['url_suffix'] ?? '')] = (int)$child['product_count'];
        }

        return $urls;
    }

    /**
     * Map portal product ids of the root category, including configurable variants, to SKUs.
     *
     * @param string $endpoint
     * @param PortalRequestPolicy $policy
     *
     * @return string[] Keyed by product id
     * @throws PortalRequestException
     */
    private function getSkuById(string $endpoint, PortalRequestPolicy $policy): array
    {
        $skuById = [];
        $page = 1;
        do {
            $data = $this->graphQlClient->execute($endpoint, self::PRODUCT_ID_QUERY, [
                'categoryId' => $this->rootCategoryId,
                'pageSize' => $this->mappingPageSize,
                'currentPage' => $page,
            ], null, $policy);
            $items = (array)($data['products']['items'] ?? []);
            if (!$items) {
                break;
            }
            foreach ($items as $item) {
                $this->addSku((array)$item, $skuById);
                foreach ((array)($item['variants'] ?? []) as $variant) {
                    $this->addSku((array)($variant['product'] ?? []), $skuById);
                }
            }
            $totalPages = min((int)($data['products']['page_info']['total_pages'] ?? 1), self::MAX_PAGES);
            $page++;
        } while ($page <= $totalPages);

        return $skuById;
    }

    /**
     * Add one id and SKU pair.
     *
     * @param array $product
     * @param string[] $skuById
     *
     * @return void
     */
    private function addSku(array $product, array &$skuById): void
    {
        $id = (int)($product['id'] ?? 0);
        $sku = (string)($product['sku'] ?? '');
        if ($id > 0 && $sku !== '') {
            $skuById[$id] = $sku;
        }
    }

    /**
     * Log in through the website form and confirm the session on the account page.
     *
     * @param string $origin
     * @param string $username
     * @param string $password
     * @param CookieJar $jar
     * @param PortalRequestPolicy $policy
     *
     * @return void
     * @throws PortalRequestException
     */
    private function login(
        string $origin,
        string $username,
        string $password,
        CookieJar $jar,
        PortalRequestPolicy $policy
    ): void {
        $loginUrl = $origin . self::LOGIN_PATH;
        $response = $this->get($loginUrl, $jar, $policy);
        if ($response->getStatusCode() !== 200) {
            throw $this->httpError($response);
        }
        $form = $this->loginFormParser->parse((string)$response->getBody());
        if ($form === null) {
            throw new PortalRequestException(PortalRequestException::REASON_LOGIN_FORM, 'Login form not found');
        }
        $formKey = $form['form_key'] !== '' ? $form['form_key'] : $this->generateFormKey();
        $this->addSecret($formKey);
        if ($form['captcha']) {
            throw new PortalRequestException(PortalRequestException::REASON_CAPTCHA, 'Login form requires a captcha');
        }
        // Never post the password to another host than the portal itself.
        if (strpos($form['action'], $origin . '/') !== 0) {
            throw new PortalRequestException(PortalRequestException::REASON_LOGIN_FORM, 'Login form posts elsewhere');
        }

        // With full page cache Magento takes the session form key from the form_key cookie that its JavaScript
        // sets in a browser, so the cookie must carry the posted value.
        $jar->setCookie(new SetCookie([
            'Name' => 'form_key',
            'Value' => $formKey,
            'Domain' => (string)parse_url($origin, PHP_URL_HOST),
            'Path' => '/',
        ]));
        $fields = array_merge($form['hidden'], [
            'form_key' => $formKey,
            'login[username]' => $username,
            'login[password]' => $password,
            'send' => '',
        ]);
        $response = $this->transport->request('POST', $form['action'], [
            'cookies' => $jar,
            'headers' => self::BROWSER_HEADERS + ['Referer' => $loginUrl, 'Origin' => $origin],
            'form_params' => $fields,
        ], $policy);
        $this->registerCookies($jar);
        // Magento redirects after success and failure; failure goes back to the login page.
        $location = $response->getHeaderLine('Location');
        if ($response->getStatusCode() !== 302 || $this->isLoginUrl($location)) {
            $messages = $this->portalMessages($jar);
            $this->stats['login_redirect_path'] = (string)parse_url($location, PHP_URL_PATH);
            $this->stats['login_messages'] = $messages;
            throw new PortalRequestException(
                PortalRequestException::REASON_LOGIN,
                sprintf(
                    'Login post answered HTTP %d to %s; portal messages: %s',
                    $response->getStatusCode(),
                    $this->stats['login_redirect_path'] !== '' ? $this->stats['login_redirect_path'] : '-',
                    $messages ? implode(' | ', $messages) : 'none'
                ),
                $response->getStatusCode()
            );
        }

        $response = $this->get($origin . self::ACCOUNT_PATH, $jar, $policy);
        if ($response->getStatusCode() !== 200
            || !$this->sessionMarkerParser->isAccountPage((string)$response->getBody())
        ) {
            throw new PortalRequestException(
                PortalRequestException::REASON_LOGIN,
                'Account page answered HTTP ' . $response->getStatusCode(),
                $response->getStatusCode()
            );
        }
    }

    /**
     * Read all pages of one listing.
     *
     * @param string $url
     * @param int $productCount Products in the category according to GraphQL
     * @param string[] $skuById
     * @param CookieJar $jar
     * @param PortalRequestPolicy $policy
     * @param array $prices
     *
     * @return void
     * @throws PortalRequestException
     */
    private function crawlListing(
        string $url,
        int $productCount,
        array $skuById,
        CookieJar $jar,
        PortalRequestPolicy $policy,
        array &$prices
    ): void {
        $seen = [];
        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $query = http_build_query(['product_list_limit' => $this->listingLimit, 'p' => $page]);
            $response = $this->get($url . '?' . $query, $jar, $policy);
            if ($response->getStatusCode() === 302 && $this->isLoginUrl($response->getHeaderLine('Location'))) {
                throw new PortalRequestException(PortalRequestException::REASON_SESSION, 'Redirected to login');
            }
            if ($response->getStatusCode() !== 200) {
                throw $this->httpError($response);
            }
            $html = (string)$response->getBody();
            // A guest page carries a sign-in link instead; its prices are public prices, not customer prices.
            if (!$this->sessionMarkerParser->hasLogoutLink($html)) {
                throw new PortalRequestException(
                    PortalRequestException::REASON_SESSION,
                    'No logged-in marker on ' . $url
                );
            }
            $this->stats['listing_pages']++;
            $result = $this->priceTableParser->parse($html, $this->rowClass, $this->priceClass);
            if ($page === 1 && $result['rows'] === 0 && $productCount > 0) {
                throw new PortalRequestException(
                    PortalRequestException::REASON_SESSION,
                    'No price rows on the first page of ' . $url
                );
            }
            $this->stats['rows'] += $result['rows'];
            $this->stats['unparsed_rows'] += $result['unparsed'];

            $new = 0;
            foreach ($result['prices'] as $id => $price) {
                if (!isset($seen[$id])) {
                    $seen[$id] = true;
                    $new++;
                }
                if (!isset($skuById[$id])) {
                    $this->stats['unmapped_ids']++;
                    continue;
                }
                $prices[strtolower($skuById[$id])] = ['price' => $price];
            }
            $pageSize = $result['page_size'] ?? $this->listingLimit;
            $lastPage = $result['total'] !== null
                ? (int)ceil($result['total'] / $pageSize)
                : self::MAX_PAGES;
            if ($result['rows'] === 0 || $new === 0 || $page >= $lastPage) {
                return;
            }
        }
    }

    /**
     * End the portal session; a failure here does not affect the crawl outcome.
     *
     * @param string $origin
     * @param CookieJar $jar
     * @param PortalRequestPolicy $policy
     *
     * @return void
     */
    private function logout(string $origin, CookieJar $jar, PortalRequestPolicy $policy): void
    {
        try {
            $this->get($origin . self::LOGOUT_PATH, $jar, $policy);
        } catch (PortalRequestException $e) {
            $this->logger->info('Supplier portal logout failed', ['reason' => $e->getSafeReason()]);
        }
    }

    /**
     * GET with the session cookies.
     *
     * @param string $url
     * @param CookieJar $jar
     * @param PortalRequestPolicy $policy
     *
     * @return ResponseInterface
     * @throws PortalRequestException
     */
    private function get(string $url, CookieJar $jar, PortalRequestPolicy $policy): ResponseInterface
    {
        $response = $this->transport->request(
            'GET',
            $url,
            ['cookies' => $jar, 'headers' => self::BROWSER_HEADERS],
            $policy
        );
        $this->registerCookies($jar);

        return $response;
    }

    /**
     * Message texts from the Magento mage-messages cookie, for example "Invalid Form Key. Please refresh the page.".
     *
     * @param CookieJar $jar
     *
     * @return string[]
     */
    private function portalMessages(CookieJar $jar): array
    {
        $messages = [];
        foreach ($jar->toArray() as $cookie) {
            if (($cookie['Name'] ?? '') !== self::MESSAGES_COOKIE) {
                continue;
            }
            $decoded = json_decode(rawurldecode((string)($cookie['Value'] ?? '')), true);
            foreach (is_array($decoded) ? $decoded : [] as $message) {
                $text = trim(strip_tags((string)($message['text'] ?? '')));
                if ($text !== '') {
                    $messages[] = substr($text, 0, 200);
                }
            }
        }

        return $messages;
    }

    /**
     * Random form key in Magento's format, for a login form without one.
     *
     * @return string
     */
    private function generateFormKey(): string
    {
        $key = '';
        $max = strlen(self::FORM_KEY_CHARS) - 1;
        for ($i = 0; $i < self::FORM_KEY_LENGTH; $i++) {
            $key .= self::FORM_KEY_CHARS[random_int(0, $max)];
        }

        return $key;
    }

    /**
     * Keep cookie values out of logs.
     *
     * @param CookieJar $jar
     *
     * @return void
     */
    private function registerCookies(CookieJar $jar): void
    {
        foreach ($jar->toArray() as $cookie) {
            $value = (string)($cookie['Value'] ?? '');
            // Short values are flags such as "1"; masking them would garble the log.
            if (strlen($value) >= 8) {
                $this->addSecret($value);
            }
        }
    }

    /**
     * Check whether a redirect points to the login page.
     *
     * @param string $location
     *
     * @return bool
     */
    private function isLoginUrl(string $location): bool
    {
        return $location === '' || strpos($location, '/customer/account/login') !== false;
    }

    /**
     * Exception for an unexpected HTTP status.
     *
     * @param ResponseInterface $response
     *
     * @return PortalRequestException
     */
    private function httpError(ResponseInterface $response): PortalRequestException
    {
        return new PortalRequestException(
            PortalRequestException::REASON_HTTP,
            'HTTP status ' . $response->getStatusCode(),
            $response->getStatusCode()
        );
    }
}
