<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Supplier;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\ImportRuleRepositoryInterface;
use FalconMedia\SupplierInventory\Model\CostCrawl\ScheduleFieldsProcessor;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\Collection;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\CollectionFactory;
use FalconMedia\SupplierInventory\Model\Supplier;
use Magento\Framework\App\Request\DataPersistorInterface;

class DataProvider extends \Magento\Ui\DataProvider\AbstractDataProvider
{
    /** @var Collection */
    protected $collection;

    /** @var DataPersistorInterface */
    protected $dataPersistor;

    private ImportRuleRepositoryInterface $importRuleRepository;
    /** @var PortalPasswordProcessor */
    private PortalPasswordProcessor $portalPasswordProcessor;

    /** @var AuthorizationInterface */
    private AuthorizationInterface $authorization;

    /** @var ScheduleFieldsProcessor */
    private ScheduleFieldsProcessor $scheduleFieldsProcessor;

    /** @var array|null */
    protected $loadedData;

    /**
     * Constructor
     *
     * @param string                 $name
     * @param string                 $primaryFieldName
     * @param string                 $requestFieldName
     * @param CollectionFactory      $collectionFactory
     * @param DataPersistorInterface $dataPersistor
     * @param ImportRuleRepositoryInterface $importRuleRepository
     * @param PortalPasswordProcessor $portalPasswordProcessor
     * @param AuthorizationInterface $authorization
     * @param ScheduleFieldsProcessor $scheduleFieldsProcessor
     * @param array                  $meta
     * @param array                  $data
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collectionFactory,
        DataPersistorInterface $dataPersistor,
        ImportRuleRepositoryInterface $importRuleRepository,
        PortalPasswordProcessor $portalPasswordProcessor,
        AuthorizationInterface $authorization,
        ScheduleFieldsProcessor $scheduleFieldsProcessor,
        array $meta = [],
        array $data = []
    ) {
        $this->collection    = $collectionFactory->create();
        $this->dataPersistor = $dataPersistor;
        $this->importRuleRepository = $importRuleRepository;
        $this->portalPasswordProcessor = $portalPasswordProcessor;
        $this->authorization = $authorization;
        $this->scheduleFieldsProcessor = $scheduleFieldsProcessor;
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * Get data
     *
     * @return array
     */
    public function getData()
    {
        if (isset($this->loadedData)) {
            return $this->loadedData;
        }

        /** @var Supplier[] $items */
        $items = $this->collection->getItems();

        foreach ($items as $model) {
            $this->loadedData[$model->getId()] = $this->formData($model->getData());

            try {
                $rule = $this->importRuleRepository->getBySupplierId((int)$model->getId());
                $this->loadedData[$model->getId()]['conflict_supplier_policy'] = $rule->getConflictSupplierPolicy();
                $this->loadedData[$model->getId()]['local_stock_behavior'] = $rule->getLocalStockBehavior();
                $this->loadedData[$model->getId()]['unchanged_status_supplier_stock_policy'] = $rule->getUnchangedStatusSupplierStockPolicy();
                $this->loadedData[$model->getId()]['supplier_available_backorders'] = (int)$rule->getSupplierAvailableBackorders();
                $this->loadedData[$model->getId()]['out_of_stock_backorders'] = (int)$rule->getOutOfStockBackorders();
                $this->loadedData[$model->getId()]['is_active'] = (int)$rule->getIsActive();
            } catch (NoSuchEntityException $e) {
                // Rules are optional for existing suppliers until created.
            }
        }

        $data = $this->dataPersistor->get('falconmedia_supplierinventory_supplier');

        if (!empty($data)) {
            /** @var Supplier $model */
            $model = $this->collection->getNewEmptyItem();
            $model->setData($data);
            $this->loadedData[$model->getId()] = $this->formData($model->getData());
            $this->dataPersistor->clear('falconmedia_supplierinventory_supplier');
        }

        return $this->loadedData;
    }

    /**
     * Disable the portal login and crawl schedule fields when the admin user may not change them.
     *
     * @return array
     */
    public function getMeta()
    {
        $meta = parent::getMeta();
        if ($this->authorization->isAllowed(PortalPasswordProcessor::ACL_RESOURCE)) {
            return $meta;
        }

        $fields = [
            SupplierInterface::SUPPLIER_PORTAL_URL,
            SupplierInterface::SUPPLIER_PORTAL_USERNAME,
            PortalPasswordProcessor::FIELD_NEW_PASSWORD,
            PortalPasswordProcessor::FIELD_CLEAR_PASSWORD,
        ];
        foreach ($fields as $field) {
            $meta['supplier_portal']['children'][$field]['arguments']['data']['config']['disabled'] = true;
        }
        $scheduleFields = [
            ScheduleFieldsProcessor::FIELD_ENABLED,
            ScheduleFieldsProcessor::FIELD_FREQUENCY,
            ScheduleFieldsProcessor::FIELD_TIME,
        ];
        foreach ($scheduleFields as $field) {
            $meta['cost_crawl']['children'][$field]['arguments']['data']['config']['disabled'] = true;
        }

        return $meta;
    }

    /**
     * Never send the stored password to the form; the password inputs always start empty.
     *
     * @param array $data
     *
     * @return array
     */
    private function formData(array $data): array
    {
        $data = $this->scheduleFieldsProcessor->toFormData(
            $this->portalPasswordProcessor->stripPasswordFields($data)
        );
        $data[PortalPasswordProcessor::FIELD_NEW_PASSWORD] = '';
        $data[PortalPasswordProcessor::FIELD_CLEAR_PASSWORD] = '0';

        return $data;
    }
}
