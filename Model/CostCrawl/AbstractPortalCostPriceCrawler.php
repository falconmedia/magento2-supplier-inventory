<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\DryRunCostPriceCrawlerInterface;
use FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl\PortalRequestException;
use FalconMedia\SupplierInventory\Model\CostCrawl\Http\PortalRequestPolicy;
use FalconMedia\SupplierInventory\Model\Supplier\PortalCredentials;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Psr\Log\LoggerInterface;

/**
 * Shared flow for portal crawlers: validation, catalog lookup, price comparison and safe error reporting.
 *
 * Subclasses only fetch portal prices; nothing is written when fetching fails.
 */
abstract class AbstractPortalCostPriceCrawler implements DryRunCostPriceCrawlerInterface
{
    protected const CONFIGURABLE_TYPE = 'configurable';
    protected const STAGE_PREPARE = 'prepare';
    protected const STAGE_LOGIN = 'login';
    protected const STAGE_PRICES = 'prices';

    private const PRICE_PRECISION = 4;
    private const LOG_SAMPLE_SIZE = 5;
    private const XML_PATH_BASE_CURRENCY = 'currency/options/base';

    /** @var PortalCredentials */
    private $portalCredentials;

    /** @var ProductCostResource */
    private $productCostResource;

    /** @var LoggerInterface */
    protected $logger;

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    /** @var string[] */
    private $allowedHosts;

    /** @var string */
    private $skuPrefix;

    /** @var bool */
    private $dryRun;

    /** @var string */
    private $expectedCurrency;

    /** @var string */
    private $userAgent;

    /** @var string */
    private $stage = self::STAGE_PREPARE;

    /** @var string[] */
    private $secrets = [];

    /**
     * @param PortalCredentials $portalCredentials
     * @param ProductCostResource $productCostResource
     * @param LoggerInterface $logger
     * @param ScopeConfigInterface $scopeConfig
     * @param string[] $allowedHosts Portal hosts this crawler handles
     * @param string $skuPrefix Catalog SKU prefix of the supplier products
     * @param bool $dryRun Report what would change without writing
     * @param string $expectedCurrency Portal price currency; empty uses the base currency of this shop
     * @param string $userAgent User-Agent sent on every portal request
     */
    public function __construct(
        PortalCredentials $portalCredentials,
        ProductCostResource $productCostResource,
        LoggerInterface $logger,
        ScopeConfigInterface $scopeConfig,
        array $allowedHosts,
        string $skuPrefix,
        bool $dryRun,
        string $expectedCurrency,
        string $userAgent
    ) {
        $this->portalCredentials = $portalCredentials;
        $this->productCostResource = $productCostResource;
        $this->logger = $logger;
        $this->scopeConfig = $scopeConfig;
        $this->allowedHosts = array_values(array_filter(array_map([$this, 'normalizeHost'], $allowedHosts)));
        $this->skuPrefix = $skuPrefix;
        $this->dryRun = $dryRun;
        $this->expectedCurrency = strtoupper(trim($expectedCurrency));
        $this->userAgent = trim($userAgent);
    }

    /**
     * @inheritdoc
     */
    public function supports(SupplierInterface $supplier): bool
    {
        $host = $this->normalizeHost((string)parse_url((string)$supplier->getSupplierPortalUrl(), PHP_URL_HOST));

        return $host !== '' && in_array($host, $this->allowedHosts, true);
    }

    /**
     * @inheritdoc
     */
    public function crawl(SupplierInterface $supplier): CrawlResult
    {
        return $this->run($supplier, $this->dryRun);
    }

    /**
     * @inheritdoc
     */
    public function crawlDryRun(SupplierInterface $supplier): CrawlResult
    {
        return $this->run($supplier, true);
    }

    /**
     * Fetch portal prices into $prices, keyed by lowercase SKU.
     *
     * Each entry is ['price' => float], or ['currency' => string] when the price is in another currency.
     * Entries collected before an exception are counted in the error result.
     *
     * @param string $origin Portal origin, for example https://portal.example.com
     * @param string $username
     * @param string $password
     * @param array[] $products Catalog products from ProductCostResource
     * @param string $currency Expected price currency
     * @param PortalRequestPolicy $policy
     * @param array $prices
     *
     * @return void
     * @throws PortalRequestException
     */
    abstract protected function fetchPortalPrices(
        string $origin,
        string $username,
        string $password,
        array $products,
        string $currency,
        PortalRequestPolicy $policy,
        array &$prices
    ): void;

    /**
     * Request policy for one crawl.
     *
     * @param string $userAgent
     *
     * @return PortalRequestPolicy
     */
    abstract protected function createPolicy(string $userAgent): PortalRequestPolicy;

    /**
     * Mark the crawl stage, which decides the error message.
     *
     * @param string $stage One of the STAGE_* constants
     *
     * @return void
     */
    protected function setStage(string $stage): void
    {
        $this->stage = $stage;
    }

    /**
     * Register a session secret (token, cookie, form key) that must never reach a log.
     *
     * @param string $secret
     *
     * @return void
     */
    protected function addSecret(string $secret): void
    {
        if ($secret !== '') {
            $this->secrets[] = $secret;
        }
    }

    /**
     * Log in, fetch portal prices and apply them to the catalog.
     *
     * @param SupplierInterface $supplier
     * @param bool $dryRun
     *
     * @return CrawlResult
     */
    private function run(SupplierInterface $supplier, bool $dryRun): CrawlResult
    {
        $this->stage = self::STAGE_PREPARE;
        $this->secrets = [];
        $supplierId = (int)$supplier->getSupplierId();
        $origin = $this->getOrigin((string)$supplier->getSupplierPortalUrl());
        if ($origin === null) {
            return new CrawlResult(CrawlResult::STATUS_ERROR, 'The supplier portal URL is not valid.');
        }
        $username = trim((string)$supplier->getSupplierPortalUsername());
        $password = (string)$this->portalCredentials->getPassword($supplierId);
        if ($username === '' || $password === '') {
            return new CrawlResult(CrawlResult::STATUS_ERROR, 'The supplier portal username or password is missing.');
        }
        $this->addSecret($password);
        $this->addSecret($username);

        $products = $this->productCostResource->getProductsBySkuPrefix($this->skuPrefix);
        $simples = array_filter($products, static function (array $product): bool {
            return $product['type_id'] !== self::CONFIGURABLE_TYPE;
        });
        if (!$simples) {
            return new CrawlResult(
                CrawlResult::STATUS_SKIPPED,
                'No catalog products found with SKU prefix "%1".',
                [$this->skuPrefix]
            );
        }

        $currency = $this->getExpectedCurrency();
        $policy = $this->createPolicy($this->userAgent);
        $prices = [];
        try {
            $this->fetchPortalPrices($origin, $username, $password, $products, $currency, $policy, $prices);
        } catch (PortalRequestException $e) {
            return $this->failure($supplierId, $e, count($prices), $policy->getRequestCount());
        }

        return $this->applyPrices($supplierId, $simples, $prices, $currency, $dryRun, $policy->getRequestCount());
    }

    /**
     * Error result and masked log entry for a failed crawl.
     *
     * @param int $supplierId
     * @param PortalRequestException $e
     * @param int $priceCount
     * @param int $requestCount
     *
     * @return CrawlResult
     */
    private function failure(
        int $supplierId,
        PortalRequestException $e,
        int $priceCount,
        int $requestCount
    ): CrawlResult {
        $details = [
            'supplier_id' => $supplierId,
            'stage' => $this->stage,
            'reason' => $e->getSafeReason(),
            'portal_prices' => $priceCount,
            'requests' => $requestCount,
        ] + $this->getResultDetails();
        // Diagnostics may quote portal text; keep credentials and session values out.
        array_walk_recursive($details, function (&$value): void {
            if (is_string($value)) {
                $value = str_replace($this->secrets, '***', $value);
            }
        });
        $this->logger->error(
            'Supplier cost price crawl failed',
            $details + ['message' => str_replace($this->secrets, '***', $e->getMessage())]
        );
        if ($this->stage === self::STAGE_LOGIN) {
            return new CrawlResult(
                CrawlResult::STATUS_ERROR,
                'Supplier portal login failed (%1).',
                [$e->getSafeReason()],
                $details
            );
        }

        return new CrawlResult(
            CrawlResult::STATUS_ERROR,
            'Supplier portal request failed (%1) after %2 portal prices; no cost prices were written.',
            [$e->getSafeReason(), $priceCount],
            $details
        );
    }

    /**
     * Compare portal prices with current costs and write the changed ones.
     *
     * @param int $supplierId
     * @param array[] $simples
     * @param array $portalPrices
     * @param string $currency
     * @param bool $dryRun
     * @param int $requestCount
     *
     * @return CrawlResult
     */
    private function applyPrices(
        int $supplierId,
        array $simples,
        array $portalPrices,
        string $currency,
        bool $dryRun,
        int $requestCount
    ): CrawlResult {
        $matched = [];
        $notFound = 0;
        $wrongCurrency = 0;
        foreach ($simples as $product) {
            $entry = $portalPrices[strtolower($product['sku'])] ?? null;
            if ($entry === null) {
                $notFound++;
            } elseif (isset($entry['price'])) {
                $matched[$product['link_id']] = ['sku' => $product['sku'], 'price' => $entry['price']];
            } else {
                $wrongCurrency++;
            }
        }

        $currentCosts = $this->productCostResource->getCosts(array_keys($matched));
        $changes = [];
        $samples = [];
        foreach ($matched as $linkId => $match) {
            $current = $currentCosts[$linkId] ?? null;
            if ($current !== null
                && round($current, self::PRICE_PRECISION) === round($match['price'], self::PRICE_PRECISION)
            ) {
                continue;
            }
            $changes[$linkId] = $match['price'];
            if (count($samples) < self::LOG_SAMPLE_SIZE) {
                $samples[] = ['sku' => $match['sku'], 'current' => $current, 'portal' => $match['price']];
            }
        }
        if (!$dryRun) {
            $this->productCostResource->saveCosts($changes);
        }

        $counts = [
            count($matched),
            count($changes),
            count($matched) - count($changes),
            $notFound,
            $wrongCurrency,
        ];
        $details = [
            'supplier_id' => $supplierId,
            'currency' => $currency,
            'dry_run' => $dryRun,
            'requests' => $requestCount,
            'portal_prices' => count($portalPrices),
            'matched' => $counts[0],
            'changed' => $counts[1],
            'unchanged' => $counts[2],
            'not_found' => $counts[3],
            'currency_mismatch' => $counts[4],
        ] + $this->getResultDetails() + ['samples' => $samples];
        $this->logger->info('Supplier cost price crawl finished', $details);

        return new CrawlResult(
            CrawlResult::STATUS_SUCCESS,
            $dryRun
                ? 'Dry run: %1 matched, %2 would change, %3 unchanged, %4 not found on the portal, '
                    . '%5 skipped for currency.'
                : 'Cost prices: %1 matched, %2 updated, %3 unchanged, %4 not found on the portal, '
                    . '%5 skipped for currency.',
            $counts,
            $details
        );
    }

    /**
     * Extra non-secret details of the last fetch, for example the price field used.
     *
     * @return array
     */
    protected function getResultDetails(): array
    {
        return [];
    }

    /**
     * Currency portal prices must have: the configured one, else the base currency of this shop.
     *
     * @return string
     */
    private function getExpectedCurrency(): string
    {
        if ($this->expectedCurrency !== '') {
            return $this->expectedCurrency;
        }

        return strtoupper((string)$this->scopeConfig->getValue(self::XML_PATH_BASE_CURRENCY));
    }

    /**
     * Portal origin; HTTPS only, because the password is sent.
     *
     * @param string $portalUrl
     *
     * @return string|null
     */
    private function getOrigin(string $portalUrl): ?string
    {
        $parts = parse_url(trim($portalUrl));
        if (!is_array($parts) || empty($parts['host']) || ($parts['scheme'] ?? '') !== 'https') {
            return null;
        }
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return 'https://' . $parts['host'] . $port;
    }

    /**
     * Lowercase host without a trailing dot.
     *
     * @param mixed $host
     *
     * @return string
     */
    private function normalizeHost($host): string
    {
        return rtrim(strtolower(trim((string)$host)), '.');
    }
}
