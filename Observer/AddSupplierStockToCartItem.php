<?php

namespace FalconMedia\SupplierInventory\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer;
use FalconMedia\SupplierInventory\ViewModel\SupplierInventoryStatus;
use Magento\Catalog\Model\Product;
use Magento\Quote\Model\Quote\Item as QuoteItem;

class AddSupplierStockToCartItem implements ObserverInterface
{
    public function __construct(
        protected SupplierInventoryStatus $supplierInventoryStatus
    ) {}

    public function execute(Observer $observer): void
    {
        /** @var QuoteItem $quoteItem */
        $quoteItem = $observer->getEvent()->getData('quote_item');

        /** @var Product $product */
        $product = $observer->getEvent()->getData('product');

        if (!$product || !$product->getId()) {
            return;
        }

        $status = $this->supplierInventoryStatus->getSupplierInventoryStatus((int) $product->getId());

        $quoteItem->setData('supplier_stock_label', $status['response']);
        $quoteItem->setData('supplier_stock_raw', (int) $status['stock']);
    }
}
