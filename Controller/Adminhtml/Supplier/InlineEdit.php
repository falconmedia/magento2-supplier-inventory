<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Controller\Adminhtml\Supplier;

use Exception;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Model\CostCrawl\ScheduleFieldsProcessor;
use FalconMedia\SupplierInventory\Model\SupplierFactory;
use FalconMedia\SupplierInventory\Model\Supplier\PortalPasswordProcessor;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;

class InlineEdit extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'FalconMedia_SupplierInventory::Supplier_update';

    /** @var JsonFactory */
    protected $jsonFactory;

    /** @var ScheduleFieldsProcessor */
    private $scheduleFieldsProcessor;

    /** @var SupplierFactory */
    private $supplierFactory;

    /**
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param ScheduleFieldsProcessor $scheduleFieldsProcessor
     * @param SupplierFactory $supplierFactory
     */
    public function __construct(
        Context     $context,
        JsonFactory $jsonFactory,
        ScheduleFieldsProcessor $scheduleFieldsProcessor,
        SupplierFactory $supplierFactory
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->scheduleFieldsProcessor = $scheduleFieldsProcessor;
        $this->supplierFactory = $supplierFactory;
    }

    /**
     * Inline edit action
     *
     * @return ResultInterface
     */
    public function execute()
    {
        $resultJson = $this->jsonFactory->create();
        $error = false;
        $messages = [];

        if ($this->getRequest()->getParam('isAjax')) {
            $postItems = $this->getRequest()->getParam('items', []);
            if (!count($postItems)) {
                $messages[] = __('Please correct the data sent.');
                $error = true;
            } else {
                foreach (array_keys($postItems) as $modelid) {
                    $supplierId = (int)$modelid;
                    $model = $this->supplierFactory->create();
                    if ($supplierId > 0) {
                        $model->load($supplierId);
                    }
                    // Saving an unloaded model would insert a new supplier instead of updating one.
                    if ($supplierId <= 0 || (int)$model->getId() !== $supplierId) {
                        $messages[] = (string)__('Supplier with ID "%1" does not exist.', $modelid);
                        $error = true;
                        continue;
                    }
                    try {
                        $item = $this->stripPortalLogin((array)$postItems[$modelid]);
                        // Crawl state columns are left out so a save never overwrites what the cron wrote meanwhile.
                        $model->setData(array_diff_key(
                            $item + $model->getData(),
                            array_flip(ScheduleFieldsProcessor::STATE_FIELDS)
                        ));
                        $model->setId($supplierId);
                        $model->save();
                    } catch (Exception $e) {
                        $messages[] = "[Supplier ID: {$modelid}]  {$e->getMessage()}";
                        $error = true;
                    }
                }
            }
        }

        return $resultJson->setData(
            [
                'messages' => $messages,
                'error' => $error,
            ]
        );
    }

    /**
     * The portal login and crawl schedule are only editable in the supplier form, never through the grid.
     *
     * @param array $item
     *
     * @return array
     */
    private function stripPortalLogin(array $item): array
    {
        unset(
            $item[SupplierInterface::SUPPLIER_PORTAL_URL],
            $item[SupplierInterface::SUPPLIER_PORTAL_USERNAME],
            $item[SupplierInterface::SUPPLIER_PORTAL_PASSWORD],
            $item[PortalPasswordProcessor::FIELD_NEW_PASSWORD],
            $item[PortalPasswordProcessor::FIELD_CLEAR_PASSWORD]
        );

        return $this->scheduleFieldsProcessor->stripAll($item);
    }
}
