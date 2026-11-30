<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Controller\Adminhtml\Supplier;

use Exception;
use FalconMedia\SupplierInventory\Model\CostCrawl\ScheduleFieldsProcessor;
use InvalidArgumentException;
use FalconMedia\SupplierInventory\Api\Data\ImportRuleInterfaceFactory;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\ImportRuleRepositoryInterface;
use FalconMedia\SupplierInventory\Model\Supplier;
use FalconMedia\SupplierInventory\Model\ImportRules\Source\ConflictSupplierPolicy;
use FalconMedia\SupplierInventory\Model\ImportRules\Source\LocalStockBehavior;
use FalconMedia\SupplierInventory\Model\ImportRules\Source\UnchangedStatusSupplierStockPolicy;
use FalconMedia\SupplierInventory\Model\Supplier\PortalPasswordProcessor;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\HTTP\PhpEnvironment\Request;

class Save extends Action
{
    public const ADMIN_RESOURCE = 'FalconMedia_SupplierInventory::Supplier_save';

    /** @var DataPersistorInterface */
    protected $dataPersistor;

    private ImportRuleRepositoryInterface $importRuleRepository;
    private ImportRuleInterfaceFactory $importRuleFactory;
    /** @var PortalPasswordProcessor */
    private PortalPasswordProcessor $portalPasswordProcessor;

    /** @var ScheduleFieldsProcessor */
    private ScheduleFieldsProcessor $scheduleFieldsProcessor;

    /**
     * @param Context                $context
     * @param DataPersistorInterface $dataPersistor
     * @param ImportRuleRepositoryInterface $importRuleRepository
     * @param ImportRuleInterfaceFactory $importRuleFactory
     * @param PortalPasswordProcessor $portalPasswordProcessor
     * @param ScheduleFieldsProcessor $scheduleFieldsProcessor
     */
    public function __construct(
        Context $context,
        DataPersistorInterface $dataPersistor,
        ImportRuleRepositoryInterface $importRuleRepository,
        ImportRuleInterfaceFactory $importRuleFactory,
        PortalPasswordProcessor $portalPasswordProcessor,
        ScheduleFieldsProcessor $scheduleFieldsProcessor
    ) {
        $this->dataPersistor = $dataPersistor;
        $this->importRuleRepository = $importRuleRepository;
        $this->importRuleFactory = $importRuleFactory;
        $this->portalPasswordProcessor = $portalPasswordProcessor;
        $this->scheduleFieldsProcessor = $scheduleFieldsProcessor;
        parent::__construct($context);
    }

    /**
     * Save action
     *
     * @return ResultInterface
     */
    public function execute()
    {
        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();

        /** @var Request $request */
        $request = $this->getRequest();
        $post    = $request->getPostValue();
        $data    = is_array($post) && isset($post['data']) && is_array($post['data']) ? $post['data'] : $post;

        if ($data) {
            $id = $request->getParam('supplier_id');

            $model = $this->_objectManager->create(Supplier::class)->load($id);
            if (!$model->getId() && $id) {
                $this->messageManager->addErrorMessage(__('This Supplier no longer exists.'));
                return $resultRedirect->setPath('*/*/');
            }

            $ruleData = $this->extractRuleData($data);
            $formData = $data;
            $data = $this->applyPortalLogin($data, $model);
            try {
                $data = $this->applyCostCrawlSchedule($data, $model);
            } catch (InvalidArgumentException $e) {
                $this->messageManager->addErrorMessage($this->scheduleErrorMessage($e->getMessage()));
                $this->dataPersistor->set(
                    'falconmedia_supplierinventory_supplier',
                    $this->portalPasswordProcessor->stripPasswordFields($formData)
                );
                return $resultRedirect->setPath('*/*/edit', ['supplier_id' => $id]);
            }
            $model->setData($data);

            try {
                $model->save();
                $this->persistImportRule((int)$model->getId(), $ruleData);
                $this->messageManager->addSuccessMessage(__('You saved the Supplier.'));
                $this->dataPersistor->clear('falconmedia_supplierinventory_supplier');

                if ($request->getParam('back')) {
                    return $resultRedirect->setPath('*/*/edit', ['supplier_id' => $model->getId()]);
                }

                return $resultRedirect->setPath('*/*/');
            } catch (LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (Exception $e) {
                $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the Supplier.'));
            }

            $this->dataPersistor->set(
                'falconmedia_supplierinventory_supplier',
                $this->portalPasswordProcessor->stripPasswordFields($data)
            );

            return $resultRedirect->setPath(
                '*/*/edit',
                ['supplier_id' => $request->getParam('supplier_id')]
            );
        }

        return $resultRedirect->setPath('*/*/');
    }

    /**
     * Split rule fields from supplier fields to avoid accidental persistence on the supplier table.
     */
    private function extractRuleData(array &$data): array
    {
        $keys = [
            'conflict_supplier_policy',
            'local_stock_behavior',
            'unchanged_status_supplier_stock_policy',
            'supplier_available_backorders',
            'out_of_stock_backorders',
            'is_active',
        ];

        $ruleData = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                $ruleData[$key] = $data[$key];
                unset($data[$key]);
            }
        }

        // Checkbox/toggle fields may be omitted from the POST when unchecked.
        if (!array_key_exists('is_active', $ruleData)) {
            $ruleData['is_active'] = 0;
        }

        return $ruleData;
    }

    /**
     * Apply the portal login fields; without the ACL resource the stored login stays untouched.
     *
     * @param array $data
     * @param Supplier $model
     *
     * @return array
     */
    private function applyPortalLogin(array $data, Supplier $model): array
    {
        $existingPassword = $model->getData(SupplierInterface::SUPPLIER_PORTAL_PASSWORD);
        $existingPassword = $existingPassword === null ? null : (string)$existingPassword;

        if ($this->_authorization->isAllowed(PortalPasswordProcessor::ACL_RESOURCE)) {
            return $this->portalPasswordProcessor->process($data, $existingPassword);
        }

        $data = $this->portalPasswordProcessor->stripPasswordFields($data);
        $data[SupplierInterface::SUPPLIER_PORTAL_URL] = $model->getData(SupplierInterface::SUPPLIER_PORTAL_URL);
        $data[SupplierInterface::SUPPLIER_PORTAL_USERNAME] =
            $model->getData(SupplierInterface::SUPPLIER_PORTAL_USERNAME);
        if ($existingPassword !== null) {
            $data[SupplierInterface::SUPPLIER_PORTAL_PASSWORD] = $existingPassword;
        }

        return $data;
    }

    /**
     * Apply the cost crawl schedule; state columns are never taken from the form.
     *
     * @param array $data
     * @param Supplier $model
     *
     * @return array
     * @throws InvalidArgumentException
     */
    private function applyCostCrawlSchedule(array $data, Supplier $model): array
    {
        if ($this->_authorization->isAllowed(PortalPasswordProcessor::ACL_RESOURCE)) {
            return $this->scheduleFieldsProcessor->process($data);
        }

        $data = $this->scheduleFieldsProcessor->stripAll($data);
        $data[ScheduleFieldsProcessor::FIELD_ENABLED] = (int)$model->getData(ScheduleFieldsProcessor::FIELD_ENABLED);
        $data[ScheduleFieldsProcessor::FIELD_CRON_EXPR] = $model->getData(ScheduleFieldsProcessor::FIELD_CRON_EXPR);

        return $data;
    }

    /**
     * Translate a schedule validation key.
     *
     * @param string $key
     *
     * @return \Magento\Framework\Phrase
     */
    private function scheduleErrorMessage(string $key)
    {
        if ($key === 'cost-crawl.invalid-frequency') {
            return __('Choose a valid crawl frequency.');
        }

        return __('Enter the crawl time as HH:MM, for example 03:30.');
    }

    private function persistImportRule(int $supplierId, array $ruleData): void
    {
        if ($supplierId <= 0) {
            return;
        }

        $defaults = [
            'conflict_supplier_policy' => ConflictSupplierPolicy::REASSIGN_AND_REPORT,
            'local_stock_behavior' => LocalStockBehavior::UPDATE_SUPPLIER_STOCK_ONLY,
            'unchanged_status_supplier_stock_policy' => UnchangedStatusSupplierStockPolicy::STATUS_AND_SUPPLIER_STOCK,
            'supplier_available_backorders' => 0,
            'out_of_stock_backorders' => 0,
            'is_active' => 1,
        ];

        $ruleData = array_merge($defaults, array_filter($ruleData, static fn($v) => $v !== '' && $v !== null));

        try {
            $rule = $this->importRuleRepository->getBySupplierId($supplierId);
        } catch (NoSuchEntityException $e) {
            $rule = $this->importRuleFactory->create();
        }

        $rule->setSupplierId($supplierId);
        $rule->setConflictSupplierPolicy((string)$ruleData['conflict_supplier_policy']);
        $rule->setLocalStockBehavior((string)$ruleData['local_stock_behavior']);
        $rule->setUnchangedStatusSupplierStockPolicy((string)$ruleData['unchanged_status_supplier_stock_policy']);
        $rule->setSupplierAvailableBackorders((int)$ruleData['supplier_available_backorders']);
        $rule->setOutOfStockBackorders((int)$ruleData['out_of_stock_backorders']);
        $rule->setIsActive($this->normalizeBoolInt($ruleData['is_active'], 1));

        $this->importRuleRepository->save($rule);
    }

    private function normalizeBoolInt($value, int $default): int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if ($value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on' || $value === 'yes') {
            return 1;
        }

        if ($value === false || $value === 0 || $value === '0' || $value === 'false' || $value === 'off' || $value === 'no') {
            return 0;
        }

        return (int)$value;
    }
}
