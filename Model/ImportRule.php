<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model;

use FalconMedia\SupplierInventory\Api\Data\ImportRuleInterface;
use FalconMedia\SupplierInventory\Api\Data\ImportRuleInterfaceFactory;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportRule\Collection;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;

class ImportRule extends AbstractModel
{
    protected $_eventPrefix = 'fm_supplier_import_rule';

    private ImportRuleInterfaceFactory $ruleDataFactory;
    private DataObjectHelper $dataObjectHelper;

    public function __construct(
        Context $context,
        Registry $registry,
        ImportRuleInterfaceFactory $ruleDataFactory,
        DataObjectHelper $dataObjectHelper,
        ResourceModel\ImportRule $resource,
        Collection $resourceCollection,
        array $data = []
    ) {
        $this->ruleDataFactory = $ruleDataFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    public function getDataModel(): ImportRuleInterface
    {
        $dataObject = $this->ruleDataFactory->create();
        $this->dataObjectHelper->populateWithArray(
            $dataObject,
            $this->getData(),
            ImportRuleInterface::class
        );

        return $dataObject;
    }
}

