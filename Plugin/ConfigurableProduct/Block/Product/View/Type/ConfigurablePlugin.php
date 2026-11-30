<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Plugin\ConfigurableProduct\Block\Product\View\Type;

use FalconMedia\SupplierInventory\ViewModel\SupplierInventoryStatus;
use Magento\ConfigurableProduct\Block\Product\View\Type\Configurable;
use Magento\Framework\Serialize\Serializer\Json;

class ConfigurablePlugin
{
    public function __construct(
        private readonly SupplierInventoryStatus $supplierInventoryStatus,
        private readonly Json $json
    ) {
    }

    /**
     * Add delivery status per child product to JSON config so dropdown options can show e.g. "10oz (2-3 business days delivery time)".
     */
    public function afterGetJsonConfig(Configurable $subject, string $result): string
    {
        $product = $subject->getProduct();
        if ($product->getTypeId() !== 'configurable') {
            return $result;
        }

        $config = $this->json->unserialize($result);
        if (!is_array($config)) {
            return $result;
        }

        $childrenWithStatus = $this->supplierInventoryStatus->getChildrenWithStatus($product);
        $deliveryStatus = [];
        foreach ($childrenWithStatus as $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            $response = (string) ($row['response'] ?? '');
            if ($productId && $response !== '') {
                $deliveryStatus[(string) $productId] = $response;
            }
        }
        $config['deliveryStatus'] = $deliveryStatus;

        return $this->json->serialize($config);
    }
}
