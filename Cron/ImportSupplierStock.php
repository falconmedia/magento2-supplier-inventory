<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Cron;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Model\Import\SupplierStockImportProcessor;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\CollectionFactory as SupplierCollectionFactory;
use FalconMedia\SupplierInventory\Model\SupplierRepository;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;

class ImportSupplierStock
{
    private const CONFIG_LAST_RUN_AT = 'fm_supplier_inventory/cron/last_run_at';

    /** @var SupplierCollectionFactory */
    private $supplierCollectionFactory;

    /** @var SupplierRepository */
    private $supplierRepository;

    /** @var SupplierStockImportProcessor */
    private $supplierStockImportProcessor;

    /** @var WriterInterface */
    private $configWriter;

    /** @var DateTime */
    private $dateTime;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        SupplierCollectionFactory $supplierCollectionFactory,
        SupplierRepository $supplierRepository,
        SupplierStockImportProcessor $supplierStockImportProcessor,
        WriterInterface $configWriter,
        DateTime $dateTime,
        LoggerInterface $logger
    ) {
        $this->supplierCollectionFactory = $supplierCollectionFactory;
        $this->supplierRepository = $supplierRepository;
        $this->supplierStockImportProcessor = $supplierStockImportProcessor;
        $this->configWriter = $configWriter;
        $this->dateTime = $dateTime;
        $this->logger = $logger;
    }

    public function execute(): void
    {
        try {
            $collection = $this->supplierCollectionFactory->create();
            $collection->addFieldToFilter(SupplierInterface::INCLUDE_IN_CRON, 1);

            foreach ($collection as $supplierModel) {
                $supplierId = (string)$supplierModel->getId();

                try {
                    $supplier = $this->supplierRepository->get($supplierId);
                    $this->supplierStockImportProcessor->execute($supplier);
                } catch (\Throwable $e) {
                    // Processor already emits the structured failure log with
                    // full context. Swallow here so the cron continues with
                    // the next supplier instead of logging the same exception
                    // twice in var/log/exception.log.
                }
            }
        } finally {
            // Always record that the cron entrypoint ran (UTC).
            $this->configWriter->save(self::CONFIG_LAST_RUN_AT, $this->dateTime->gmtDate('Y-m-d H:i:s'));
        }
    }
}

