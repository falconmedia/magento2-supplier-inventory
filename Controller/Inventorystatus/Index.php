<?php

namespace FalconMedia\SupplierInventory\Controller\Inventorystatus;

use FalconMedia\SupplierInventory\ViewModel\SupplierInventoryStatus;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

class Index extends Action
{
    /**
     * Index constructor.
     *
     * @param Context $context
     * @param SupplierInventoryStatus $supplierInventoryStatus
     */
    public function __construct(
        Context $context,
        protected SupplierInventoryStatus $supplierInventoryStatus
    ) { parent::__construct($context); }

    /**
     * @return ResultInterface
     */
    public function execute()
    {
        $productId = $this->getRequest()->getParam('product_id');
        $response = $this->supplierInventoryStatus->getSupplierInventoryStatus($productId);

        /** @var Json $resultJson */
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);
        $resultJson->setData($response);

        return $resultJson;
    }
}
