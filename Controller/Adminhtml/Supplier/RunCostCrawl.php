<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Controller\Adminhtml\Supplier;

use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier as SupplierResource;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Queues an immediate cost price crawl; the cron job picks it up on its next minute.
 */
class RunCostCrawl extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'FalconMedia_SupplierInventory::Supplier_cost_crawl';

    /** @var SupplierResource */
    private $supplierResource;

    /**
     * @param Context $context
     * @param SupplierResource $supplierResource
     */
    public function __construct(Context $context, SupplierResource $supplierResource)
    {
        parent::__construct($context);
        $this->supplierResource = $supplierResource;
    }

    /**
     * @inheritdoc
     */
    public function execute(): ResultInterface
    {
        $supplierId = (int)$this->getRequest()->getParam('supplier_id');
        $resultRedirect = $this->resultRedirectFactory->create();
        if (!$this->supplierResource->supplierExists($supplierId)) {
            $this->messageManager->addErrorMessage(__('We can\'t find a Supplier to crawl.'));
            return $resultRedirect->setPath('*/*/');
        }

        $this->supplierResource->updateCostCrawlState($supplierId, ['cost_crawl_run_requested' => 1]);
        $this->messageManager->addSuccessMessage(
            __('The cost price crawl is queued and starts within a minute when cron is running.')
        );

        return $resultRedirect->setPath('*/*/edit', ['supplier_id' => $supplierId]);
    }
}
