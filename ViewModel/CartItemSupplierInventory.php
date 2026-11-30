<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\ViewModel;

use FalconMedia\SupplierInventory\ViewModel\SupplierInventoryStatus;
use Magento\Quote\Model\Quote\Item as QuoteItem;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Catalog\Model\Product;

class CartItemSupplierInventory implements ArgumentInterface
{
    public function __construct(
        private SupplierInventoryStatus $supplierInventoryStatus
    ) {}

    /**
     * Get the simple product from the quote item, if available.
     */
    private function resolveProduct(QuoteItem $item): ?Product
    {
        $product = $item->getProduct();

        $simpleProductOption = $item->getOptionByCode('simple_product');
        if ($simpleProductOption && $simpleProductOption->getProduct()) {
            return $simpleProductOption->getProduct();
        }

        return $product;
    }

    /**
     * Returns supplier stock label (translated delivery time or stock message) for a cart item.
     */
    public function getStockLabel(QuoteItem $item): ?string
    {
        $product = $this->resolveProduct($item);

        if (!$product || !$product->getId()) {
            return null;
        }

        $status = $this->supplierInventoryStatus->getSupplierInventoryStatus((int)$product->getId());

        return isset($status['response']) ? (string) __($status['response']) : null;
    }

    /**
     * Returns true if the product is considered in stock from supplier.
     */
    public function hasSupplierStock(QuoteItem $item): bool
    {
        $product = $this->resolveProduct($item);

        if (!$product || !$product->getId()) {
            return false;
        }

        $status = $this->supplierInventoryStatus->getSupplierInventoryStatus((int)$product->getId());
        return (bool)($status['stock'] ?? false);
    }

    /**
     * Returns the raw status array if needed.
     */
    public function getSupplierStatus(QuoteItem $item): array
    {
        $product = $this->resolveProduct($item);

        if (!$product || !$product->getId()) {
            return ['success' => false];
        }

        return $this->supplierInventoryStatus->getSupplierInventoryStatus((int)$product->getId());
    }
}
