<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model;

use FalconMedia\SupplierInventory\Api\Data\ImportReportInterface;
use FalconMedia\SupplierInventory\Api\Data\ImportReportInterfaceFactory;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportReport\Collection;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;

class ImportReport extends AbstractModel
{
    protected $_eventPrefix = 'fm_supplier_import_report';

    private ImportReportInterfaceFactory $reportDataFactory;
    private DataObjectHelper $dataObjectHelper;

    public function __construct(
        Context $context,
        Registry $registry,
        ImportReportInterfaceFactory $reportDataFactory,
        DataObjectHelper $dataObjectHelper,
        ResourceModel\ImportReport $resource,
        Collection $resourceCollection,
        array $data = []
    ) {
        $this->reportDataFactory = $reportDataFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    public function getDataModel(): ImportReportInterface
    {
        $dataObject = $this->reportDataFactory->create();
        $this->dataObjectHelper->populateWithArray(
            $dataObject,
            $this->getData(),
            ImportReportInterface::class
        );

        return $dataObject;
    }
}

