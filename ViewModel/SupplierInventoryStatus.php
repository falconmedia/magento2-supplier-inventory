<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\ViewModel;

use FalconMedia\SupplierInventory\Model\DeliveryTime\DeliveryTime;
use FalconMedia\SupplierInventory\Model\DeliveryTime\Resolver;
use Magento\Catalog\Model\Product;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class SupplierInventoryStatus implements ArgumentInterface
{
    /**
     * @var Resolver
     */
    private $resolver;

    /**
     * @param Resolver $resolver
     */
    public function __construct(Resolver $resolver)
    {
        $this->resolver = $resolver;
    }

    /**
     * Retrieve supplier inventory status based on product ID
     *
     * @param int|string $productId
     * @return array{success: bool, response: string, stock: bool|string}
     */
    public function getSupplierInventoryStatus($productId): array
    {
        $deliveryTime = $this->resolver->getForProductId((int) $productId);

        return $deliveryTime ? $this->toStatus($deliveryTime) : $this->emptyStatus();
    }

    /**
     * Delivery status of every child of a configurable product.
     *
     * @param Product $product
     * @return array
     */
    public function getChildrenWithStatus(Product $product): array
    {
        if ($product->getTypeId() !== Configurable::TYPE_CODE) {
            return [];
        }

        $children = $product->getTypeInstance()->getUsedProducts($product);
        $configAttributes = $product->getTypeInstance()->getConfigurableAttributes($product);

        $superAttributeLabel = null;
        $superAttributeCode = null;
        foreach ($configAttributes as $attribute) {
            $superAttribute = $attribute->getProductAttribute();
            $superAttributeCode = $superAttribute->getAttributeCode();
            $superAttributeLabel = $superAttribute->getStoreLabel();
            break;
        }

        $childIds = [];
        foreach ($children as $child) {
            $childIds[] = (int) $child->getId();
        }
        $deliveryTimes = $this->resolver->getForProductIds($childIds);

        $result = [];

        foreach ($children as $child) {
            $deliveryTime = $deliveryTimes[(int) $child->getId()] ?? null;
            $status = $deliveryTime ? $this->toStatus($deliveryTime) : $this->emptyStatus();

            $result[] = [
                'product_id'      => (int) $child->getId(),
                'sku'             => $child->getSku(),
                'size'            => $superAttributeCode ? $child->getAttributeText($superAttributeCode) : null,
                'response'        => strip_tags($status['response']),
                'stock'           => $status['stock'] ?: false,
                'status_class'    => 'bg-green-500',
                'attribute_label' => $superAttributeLabel . ':',
            ];
        }

        return $result;
    }

    /**
     * Status array for a resolved delivery time.
     *
     * @param DeliveryTime $deliveryTime
     * @return array
     */
    private function toStatus(DeliveryTime $deliveryTime): array
    {
        return [
            'success'  => true,
            'response' => $deliveryTime->getLabel(),
            'stock'    => $deliveryTime->isDirect(),
        ];
    }

    /**
     * Status array for a product without delivery time.
     *
     * @return array
     */
    private function emptyStatus(): array
    {
        return [
            'success'  => false,
            'response' => '',
            'stock'    => '',
        ];
    }
}
