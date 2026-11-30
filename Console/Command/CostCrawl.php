<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Console\Command;

use FalconMedia\SupplierInventory\Api\DryRunCostPriceCrawlerInterface;
use FalconMedia\SupplierInventory\Api\SupplierRepositoryInterface;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlerPool;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlResult;
use FalconMedia\SupplierInventory\Model\CostCrawl\CrawlRunner;
use Magento\Framework\Exception\NoSuchEntityException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Runs the cost price crawl for one supplier; the dry run reports changes without writing anything.
 */
class CostCrawl extends Command
{
    private const ARGUMENT_SUPPLIER_ID = 'supplier_id';
    private const OPTION_DRY_RUN = 'dry-run';

    // Symfony Console 4.4 on Magento 2.4.2 has no self::EXIT_SUCCESS and self::EXIT_FAILURE.
    private const EXIT_SUCCESS = 0;
    private const EXIT_FAILURE = 1;

    /** @var CrawlRunner */
    private $crawlRunner;

    /** @var CrawlerPool */
    private $crawlerPool;

    /** @var SupplierRepositoryInterface */
    private $supplierRepository;

    /**
     * @param CrawlRunner $crawlRunner
     * @param CrawlerPool $crawlerPool
     * @param SupplierRepositoryInterface $supplierRepository
     */
    public function __construct(
        CrawlRunner $crawlRunner,
        CrawlerPool $crawlerPool,
        SupplierRepositoryInterface $supplierRepository
    ) {
        $this->crawlRunner = $crawlRunner;
        $this->crawlerPool = $crawlerPool;
        $this->supplierRepository = $supplierRepository;
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('falconmedia:supplier:cost-crawl');
        $this->setDescription('Crawl supplier portal cost prices for one supplier');
        $this->addArgument(self::ARGUMENT_SUPPLIER_ID, InputArgument::REQUIRED, 'Supplier ID');
        $this->addOption(
            self::OPTION_DRY_RUN,
            null,
            InputOption::VALUE_NONE,
            'Report counts and samples without writing cost values or crawl status'
        );
        parent::configure();
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $supplierId = (int)$input->getArgument(self::ARGUMENT_SUPPLIER_ID);
        if ($input->getOption(self::OPTION_DRY_RUN)) {
            $result = $this->dryRun($supplierId, $output);
        } else {
            $result = $this->crawlRunner->run($supplierId);
            if ($result === null) {
                $output->writeln('<comment>Another crawl for this supplier is running.</comment>');

                return self::EXIT_FAILURE;
            }
        }
        if ($result === null) {
            return self::EXIT_FAILURE;
        }

        $output->writeln(sprintf(
            '%s: %s',
            $result->getStatus(),
            (string)__($result->getMessageKey(), ...$result->getMessageParams())
        ));
        $this->writeDetails($result, $output);

        return $result->getStatus() === CrawlResult::STATUS_ERROR ? self::EXIT_FAILURE : self::EXIT_SUCCESS;
    }

    /**
     * Run the crawler in dry run mode without the runner, so the supplier crawl status stays untouched.
     *
     * @param int $supplierId
     * @param OutputInterface $output
     *
     * @return CrawlResult|null
     */
    private function dryRun(int $supplierId, OutputInterface $output): ?CrawlResult
    {
        try {
            $supplier = $this->supplierRepository->get($supplierId);
        } catch (NoSuchEntityException $e) {
            $output->writeln(sprintf('<error>Supplier %d does not exist.</error>', $supplierId));

            return null;
        }
        $crawler = $this->crawlerPool->get($supplier);
        if (!$crawler instanceof DryRunCostPriceCrawlerInterface) {
            $output->writeln('<error>The crawler for this supplier does not support a dry run.</error>');

            return null;
        }

        return $crawler->crawlDryRun($supplier);
    }

    /**
     * Print counts and price samples; details never contain credentials or tokens.
     *
     * @param CrawlResult $result
     * @param OutputInterface $output
     *
     * @return void
     */
    private function writeDetails(CrawlResult $result, OutputInterface $output): void
    {
        foreach ($result->getDetails() as $key => $value) {
            if ($key === 'samples') {
                continue;
            }
            $output->writeln(sprintf('  %s: %s', $key, is_bool($value) ? ($value ? 'yes' : 'no') : (string)$value));
        }
        foreach ($result->getDetails()['samples'] ?? [] as $sample) {
            $output->writeln(sprintf(
                '  sample %s: current %s, portal %s',
                $sample['sku'],
                $sample['current'] === null ? '-' : number_format((float)$sample['current'], 4, '.', ''),
                number_format((float)$sample['portal'], 4, '.', '')
            ));
        }
    }
}
