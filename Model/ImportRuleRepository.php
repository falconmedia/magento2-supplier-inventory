<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model;

use Exception;
use FalconMedia\SupplierInventory\Api\Data\ImportRuleInterface;
use FalconMedia\SupplierInventory\Api\Data\ImportRuleSearchResultsInterfaceFactory;
use FalconMedia\SupplierInventory\Api\ImportRuleRepositoryInterface;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportRule as ResourceRule;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportRule\CollectionFactory as RuleCollectionFactory;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Api\ExtensibleDataObjectConverter;
use Magento\Framework\Api\ExtensionAttribute\JoinProcessorInterface;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

class ImportRuleRepository implements ImportRuleRepositoryInterface
{
    private ResourceRule $resource;
    private ImportRuleFactory $ruleFactory;
    private ImportRuleSearchResultsInterfaceFactory $searchResultsFactory;
    private RuleCollectionFactory $collectionFactory;
    private ExtensibleDataObjectConverter $extensibleDataObjectConverter;
    private CollectionProcessorInterface $collectionProcessor;
    private JoinProcessorInterface $extensionAttributesJoinProcessor;
    private DataObjectHelper $dataObjectHelper;

    public function __construct(
        ResourceRule $resource,
        ImportRuleFactory $ruleFactory,
        ImportRuleSearchResultsInterfaceFactory $searchResultsFactory,
        RuleCollectionFactory $collectionFactory,
        ExtensibleDataObjectConverter $extensibleDataObjectConverter,
        CollectionProcessorInterface $collectionProcessor,
        JoinProcessorInterface $extensionAttributesJoinProcessor,
        DataObjectHelper $dataObjectHelper
    ) {
        $this->resource = $resource;
        $this->ruleFactory = $ruleFactory;
        $this->searchResultsFactory = $searchResultsFactory;
        $this->collectionFactory = $collectionFactory;
        $this->extensibleDataObjectConverter = $extensibleDataObjectConverter;
        $this->collectionProcessor = $collectionProcessor;
        $this->extensionAttributesJoinProcessor = $extensionAttributesJoinProcessor;
        $this->dataObjectHelper = $dataObjectHelper;
    }

    public function save(ImportRuleInterface $rule): ImportRuleInterface
    {
        $data = $this->extensibleDataObjectConverter->toNestedArray(
            $rule,
            [],
            ImportRuleInterface::class
        );

        $model = $this->ruleFactory->create()->setData($data);

        try {
            $this->resource->save($model);
        } catch (Exception $exception) {
            throw new CouldNotSaveException(
                __('Could not save the import rule: %1', $exception->getMessage())
            );
        }

        return $model->getDataModel();
    }

    public function get(int $entityId): ImportRuleInterface
    {
        $model = $this->ruleFactory->create();
        $this->resource->load($model, $entityId);
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Import rule with id "%1" does not exist.', $entityId));
        }

        return $model->getDataModel();
    }

    public function getBySupplierId(int $supplierId): ImportRuleInterface
    {
        $model = $this->ruleFactory->create();
        $this->resource->load($model, $supplierId, ImportRuleInterface::SUPPLIER_ID);
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Import rule for supplier "%1" does not exist.', $supplierId));
        }

        return $model->getDataModel();
    }

    public function getList(SearchCriteriaInterface $searchCriteria)
    {
        $collection = $this->collectionFactory->create();

        $this->extensionAttributesJoinProcessor->process($collection, ImportRuleInterface::class);
        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);

        $items = [];
        foreach ($collection as $model) {
            $items[] = $model->getDataModel();
        }

        $searchResults->setItems($items);
        $searchResults->setTotalCount((int)$collection->getSize());

        return $searchResults;
    }

    public function delete(ImportRuleInterface $rule): bool
    {
        try {
            $model = $this->ruleFactory->create();
            $this->resource->load($model, (int)$rule->getEntityId());
            $this->resource->delete($model);
        } catch (Exception $exception) {
            throw new CouldNotDeleteException(
                __('Could not delete the import rule: %1', $exception->getMessage())
            );
        }

        return true;
    }

    public function deleteById(int $entityId): bool
    {
        return $this->delete($this->get($entityId));
    }
}

