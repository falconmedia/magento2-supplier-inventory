<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model;

use Exception;
use FalconMedia\SupplierInventory\Api\Data\ImportReportInterface;
use FalconMedia\SupplierInventory\Api\Data\ImportReportSearchResultsInterfaceFactory;
use FalconMedia\SupplierInventory\Api\ImportReportRepositoryInterface;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportReport as ResourceReport;
use FalconMedia\SupplierInventory\Model\ResourceModel\ImportReport\CollectionFactory as ReportCollectionFactory;
use Magento\Framework\Api\ExtensibleDataObjectConverter;
use Magento\Framework\Api\ExtensionAttribute\JoinProcessorInterface;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

class ImportReportRepository implements ImportReportRepositoryInterface
{
    private ResourceReport $resource;
    private ImportReportFactory $reportFactory;
    private ImportReportSearchResultsInterfaceFactory $searchResultsFactory;
    private ReportCollectionFactory $collectionFactory;
    private ExtensibleDataObjectConverter $extensibleDataObjectConverter;
    private CollectionProcessorInterface $collectionProcessor;
    private JoinProcessorInterface $extensionAttributesJoinProcessor;

    public function __construct(
        ResourceReport $resource,
        ImportReportFactory $reportFactory,
        ImportReportSearchResultsInterfaceFactory $searchResultsFactory,
        ReportCollectionFactory $collectionFactory,
        ExtensibleDataObjectConverter $extensibleDataObjectConverter,
        CollectionProcessorInterface $collectionProcessor,
        JoinProcessorInterface $extensionAttributesJoinProcessor
    ) {
        $this->resource = $resource;
        $this->reportFactory = $reportFactory;
        $this->searchResultsFactory = $searchResultsFactory;
        $this->collectionFactory = $collectionFactory;
        $this->extensibleDataObjectConverter = $extensibleDataObjectConverter;
        $this->collectionProcessor = $collectionProcessor;
        $this->extensionAttributesJoinProcessor = $extensionAttributesJoinProcessor;
    }

    public function save(ImportReportInterface $report): ImportReportInterface
    {
        $data = $this->extensibleDataObjectConverter->toNestedArray(
            $report,
            [],
            ImportReportInterface::class
        );

        $model = $this->reportFactory->create()->setData($data);

        try {
            $this->resource->save($model);
        } catch (Exception $exception) {
            throw new CouldNotSaveException(
                __('Could not save the import report: %1', $exception->getMessage())
            );
        }

        return $model->getDataModel();
    }

    public function get(int $entityId): ImportReportInterface
    {
        $model = $this->reportFactory->create();
        $this->resource->load($model, $entityId);
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Import report with id "%1" does not exist.', $entityId));
        }

        return $model->getDataModel();
    }

    public function getList(SearchCriteriaInterface $searchCriteria)
    {
        $collection = $this->collectionFactory->create();

        $this->extensionAttributesJoinProcessor->process($collection, ImportReportInterface::class);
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

    public function delete(ImportReportInterface $report): bool
    {
        try {
            $model = $this->reportFactory->create();
            $this->resource->load($model, (int)$report->getEntityId());
            $this->resource->delete($model);
        } catch (Exception $exception) {
            throw new CouldNotDeleteException(
                __('Could not delete the import report: %1', $exception->getMessage())
            );
        }

        return true;
    }

    public function deleteById(int $entityId): bool
    {
        return $this->delete($this->get($entityId));
    }
}

