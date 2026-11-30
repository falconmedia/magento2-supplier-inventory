<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model;

use Exception;
use FalconMedia\SupplierInventory\Api\Data\ImportRunInterface;
use FalconMedia\SupplierInventory\Api\Data\ImportRunSearchResultsInterfaceFactory;
use FalconMedia\SupplierInventory\Api\ImportRunRepositoryInterface;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportRun as ResourceRun;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportRun\CollectionFactory as RunCollectionFactory;
use Magento\Framework\Api\ExtensibleDataObjectConverter;
use Magento\Framework\Api\ExtensionAttribute\JoinProcessorInterface;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

class ImportRunRepository implements ImportRunRepositoryInterface
{
    private ResourceRun $resource;
    private ImportRunFactory $runFactory;
    private ImportRunSearchResultsInterfaceFactory $searchResultsFactory;
    private RunCollectionFactory $collectionFactory;
    private ExtensibleDataObjectConverter $extensibleDataObjectConverter;
    private CollectionProcessorInterface $collectionProcessor;
    private JoinProcessorInterface $extensionAttributesJoinProcessor;

    public function __construct(
        ResourceRun $resource,
        ImportRunFactory $runFactory,
        ImportRunSearchResultsInterfaceFactory $searchResultsFactory,
        RunCollectionFactory $collectionFactory,
        ExtensibleDataObjectConverter $extensibleDataObjectConverter,
        CollectionProcessorInterface $collectionProcessor,
        JoinProcessorInterface $extensionAttributesJoinProcessor
    ) {
        $this->resource = $resource;
        $this->runFactory = $runFactory;
        $this->searchResultsFactory = $searchResultsFactory;
        $this->collectionFactory = $collectionFactory;
        $this->extensibleDataObjectConverter = $extensibleDataObjectConverter;
        $this->collectionProcessor = $collectionProcessor;
        $this->extensionAttributesJoinProcessor = $extensionAttributesJoinProcessor;
    }

    public function save(ImportRunInterface $run): ImportRunInterface
    {
        $data = $this->extensibleDataObjectConverter->toNestedArray(
            $run,
            [],
            ImportRunInterface::class
        );

        $model = $this->runFactory->create()->setData($data);

        try {
            $this->resource->save($model);
        } catch (Exception $exception) {
            throw new CouldNotSaveException(
                __('Could not save the import run: %1', $exception->getMessage())
            );
        }

        return $model->getDataModel();
    }

    public function get(int $entityId): ImportRunInterface
    {
        $model = $this->runFactory->create();
        $this->resource->load($model, $entityId);
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Import run with id "%1" does not exist.', $entityId));
        }

        return $model->getDataModel();
    }

    public function getList(SearchCriteriaInterface $searchCriteria)
    {
        $collection = $this->collectionFactory->create();

        $this->extensionAttributesJoinProcessor->process($collection, ImportRunInterface::class);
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

    public function delete(ImportRunInterface $run): bool
    {
        try {
            $model = $this->runFactory->create();
            $this->resource->load($model, (int)$run->getEntityId());
            $this->resource->delete($model);
        } catch (Exception $exception) {
            throw new CouldNotDeleteException(
                __('Could not delete the import run: %1', $exception->getMessage())
            );
        }

        return true;
    }

    public function deleteById(int $entityId): bool
    {
        return $this->delete($this->get($entityId));
    }
}

