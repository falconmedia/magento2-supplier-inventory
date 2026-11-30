<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model;

use FalconMedia\SupplierInventory\Api\Data\ImportRunInterface;
use FalconMedia\SupplierInventory\Api\Data\ImportRunInterfaceFactory;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportRun\Collection;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;

class ImportRun extends AbstractModel
{
    protected $_eventPrefix = 'fm_supplier_import_run';

    private ImportRunInterfaceFactory $runDataFactory;
    private DataObjectHelper $dataObjectHelper;

    public function __construct(
        Context $context,
        Registry $registry,
        ImportRunInterfaceFactory $runDataFactory,
        DataObjectHelper $dataObjectHelper,
        ResourceModel\ImportRun $resource,
        Collection $resourceCollection,
        array $data = []
    ) {
        $this->runDataFactory = $runDataFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    public function getDataModel(): ImportRunInterface
    {
        $dataObject = $this->runDataFactory->create();
        $this->dataObjectHelper->populateWithArray(
            $dataObject,
            $this->getData(),
            ImportRunInterface::class
        );

        return $dataObject;
    }
}

