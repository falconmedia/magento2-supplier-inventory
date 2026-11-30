<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierPolicyInterface;
use FalconMedia\SupplierInventory\Api\Data\SupplierPolicyInterfaceFactory;
use FalconMedia\SupplierInventory\Api\ImportRuleRepositoryInterface;
use FalconMedia\SupplierInventory\Api\SupplierPolicyResolverInterface;
use FalconMedia\SupplierInventory\Model\ImportRules\Source\ConflictSupplierPolicy;
use FalconMedia\SupplierInventory\Model\ImportRules\Source\LocalStockBehavior;
use FalconMedia\SupplierInventory\Model\ImportRules\Source\UnchangedStatusSupplierStockPolicy;
use Magento\Framework\Exception\NoSuchEntityException;

class SupplierPolicyResolver implements SupplierPolicyResolverInterface
{
    private ImportRuleRepositoryInterface $importRuleRepository;
    private SupplierPolicyInterfaceFactory $policyFactory;

    public function __construct(
        ImportRuleRepositoryInterface $importRuleRepository,
        SupplierPolicyInterfaceFactory $policyFactory
    ) {
        $this->importRuleRepository = $importRuleRepository;
        $this->policyFactory = $policyFactory;
    }

    public function resolve(SupplierInterface $supplier): SupplierPolicyInterface
    {
        $supplierId = (int)$supplier->getSupplierId();

        $defaults = [
            SupplierPolicyInterface::CONFLICT_SUPPLIER_POLICY => ConflictSupplierPolicy::REASSIGN_AND_REPORT,
            SupplierPolicyInterface::LOCAL_STOCK_BEHAVIOR => LocalStockBehavior::UPDATE_SUPPLIER_STOCK_ONLY,
            SupplierPolicyInterface::UNCHANGED_STATUS_SUPPLIER_STOCK_POLICY => UnchangedStatusSupplierStockPolicy::STATUS_AND_SUPPLIER_STOCK,
            SupplierPolicyInterface::MIN_STOCK_QTY => (int)$supplier->getSupplierFeedMinStock(),
            SupplierPolicyInterface::SUPPLIER_AVAILABLE_BACKORDERS => 0,
            SupplierPolicyInterface::OUT_OF_STOCK_BACKORDERS => 0,
            SupplierPolicyInterface::IS_ACTIVE => 1,
        ];

        try {
            $rule = $this->importRuleRepository->getBySupplierId($supplierId);

            // If rule set is disabled, treat as "no active rules" and use defaults.
            if ((int)$rule->getIsActive() !== 1) {
                return $this->createPolicy($defaults);
            }

            $resolved = $defaults;
            $resolved[SupplierPolicyInterface::CONFLICT_SUPPLIER_POLICY] = (string)$rule->getConflictSupplierPolicy();
            $resolved[SupplierPolicyInterface::LOCAL_STOCK_BEHAVIOR] = (string)$rule->getLocalStockBehavior();
            $resolved[SupplierPolicyInterface::UNCHANGED_STATUS_SUPPLIER_STOCK_POLICY] = (string)$rule->getUnchangedStatusSupplierStockPolicy();
            $resolved[SupplierPolicyInterface::SUPPLIER_AVAILABLE_BACKORDERS] = (int)$rule->getSupplierAvailableBackorders();
            $resolved[SupplierPolicyInterface::OUT_OF_STOCK_BACKORDERS] = (int)$rule->getOutOfStockBackorders();
            $resolved[SupplierPolicyInterface::IS_ACTIVE] = 1;

            return $this->createPolicy($resolved);
        } catch (NoSuchEntityException $e) {
            return $this->createPolicy($defaults);
        }
    }

    private function createPolicy(array $data): SupplierPolicyInterface
    {
        // AbstractSimpleObject::setData() requires ($key, $value); populate via constructor $data.
        return $this->policyFactory->create(['data' => $data]);
    }
}

