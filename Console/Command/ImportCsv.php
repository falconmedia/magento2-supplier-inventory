<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Console\Command;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Model\Import\SupplierStockImportProcessor;
use FalconMedia\SupplierInventory\Model\Importer;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\CollectionFactory as SupplierCollectionFactory;
use FalconMedia\SupplierInventory\Model\SupplierRepository;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\ImportExport\Model\Import;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ImportCsv extends Command
{
    private const NAME_ARGUMENT = 'ID';

    private SupplierRepository $supplierRepository;

    private SupplierCollectionFactory $supplierCollectionFactory;

    private Importer $importer;

    private SupplierStockImportProcessor $supplierStockImportProcessor;

    private LoggerInterface $logger;

    private State $state;

    private string $behavior = Import::BEHAVIOR_ADD_UPDATE;

    private string $entityCode = 'catalog_product';

    public function __construct(
        SupplierRepository $supplierRepository,
        SupplierCollectionFactory $supplierCollectionFactory,
        Importer $importer,
        SupplierStockImportProcessor $supplierStockImportProcessor,
        LoggerInterface $logger,
        State $state
    ) {
        $this->supplierRepository = $supplierRepository;
        $this->supplierCollectionFactory = $supplierCollectionFactory;
        $this->importer = $importer;
        $this->supplierStockImportProcessor = $supplierStockImportProcessor;
        $this->logger = $logger;
        $this->state = $state;

        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('falconmedia:supplierstock:import');
        $this->setDescription('Import supplier stock per SKU from csv');
        $this->setDefinition(
            [
                new InputArgument(
                    self::NAME_ARGUMENT,
                    InputArgument::OPTIONAL,
                    'Supplier ID (omit to import all suppliers enabled for cron)'
                ),
            ]
        );
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            try {
                $this->state->setAreaCode(Area::AREA_ADMINHTML);
            } catch (LocalizedException $e) {
                // Area code may already be set in this process; safe to ignore.
            }

            $rows = $this->updateSupplierStock($input->getArgument(self::NAME_ARGUMENT));

            if ($rows !== []) {
                $output->writeln('<info>Supplier import summary:</info>');
                $table = new Table($output);
                $table
                    ->setHeaders(['Supplier ID', 'Supplier', 'Status'])
                    ->setRows($rows);
                $table->render();
            } else {
                $output->writeln('<comment>No suppliers were processed.</comment>');
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }
    }

    /**
     * @return array<int, array{0:int|string,1:string,2:string}>
     */
    private function updateSupplierStock(?string $supplierId): array
    {
        $rows = [];

        if (!$supplierId) {
            $collection = $this->supplierCollectionFactory->create();
            $collection->addFieldToFilter(SupplierInterface::INCLUDE_IN_CRON, 1);

            foreach ($collection as $supplierModel) {
                $rows[] = $this->importSupplier((string)$supplierModel->getId());
            }

            return array_values(array_filter($rows));
        }

        $row = $this->importSupplier($supplierId);

        return $row === null ? [] : [$row];
    }

    /**
     * @return array{0:int|string,1:string,2:string}|null
     */
    private function importSupplier(string $supplierId): ?array
    {
        try {
            $supplier = $this->supplierRepository->get($supplierId);

            // Keep legacy setters working for any external callers/tests that rely on Importer state.
            $this->importer->setBehavior($this->getBehavior());
            $this->importer->setEntityCode($this->getEntityCode());

            $this->supplierStockImportProcessor->execute($supplier);

            return [
                $supplier->getSupplierId(),
                (string)$supplier->getSupplierName(),
                'OK',
            ];
        } catch (\Throwable $e) {
            // Processor emits structured logs; only show the CLI message here.
            return [
                $supplierId,
                $this->safeSupplierName($supplierId),
                'FAILED: ' . $e->getMessage(),
            ];
        }
    }

    private function safeSupplierName(string $supplierId): string
    {
        try {
            $supplier = $this->supplierRepository->get($supplierId);
            return (string)$supplier->getSupplierName();
        } catch (\Throwable $e) {
            return '';
        }
    }

    public function getBehavior(): string
    {
        return $this->behavior;
    }

    public function setBehavior(string $behavior): void
    {
        $this->behavior = $behavior;
    }

    public function getEntityCode(): string
    {
        return $this->entityCode;
    }

    public function setEntityCode(string $entityCode): void
    {
        $this->entityCode = $entityCode;
    }
}
