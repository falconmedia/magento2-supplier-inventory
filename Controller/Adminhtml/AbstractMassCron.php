<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Controller\Adminhtml;

use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier as SupplierResource;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\CollectionFactory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Ui\Component\MassAction\Filter;

/**
 * Grid mass action that includes or excludes the selected suppliers from the scheduled stock import.
 */
abstract class AbstractMassCron extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'FalconMedia_SupplierInventory::Supplier_update';

    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly SupplierResource $supplierResource
    ) {
        parent::__construct($context);
    }

    /**
     * Value written to include_in_cron.
     */
    abstract protected function isEnabling(): bool;

    public function execute(): Redirect
    {
        $resultRedirect = $this->resultRedirectFactory->create()->setPath('*/*/index');

        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $supplierIds = array_map('intval', $collection->getAllIds());
            $this->supplierResource->updateIncludeInCron($supplierIds, $this->isEnabling());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $resultRedirect;
        }

        if ($supplierIds !== []) {
            $this->messageManager->addSuccessMessage(
                $this->isEnabling()
                    ? __('Cron enabled for %1 supplier(s).', count($supplierIds))
                    : __('Cron disabled for %1 supplier(s).', count($supplierIds))
            );
        }

        return $resultRedirect;
    }
}
