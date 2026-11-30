<?php declare(strict_types=1);
/**
 * @author    Henk Valk (henk@falconmedia.nl)
 * @package   Magento 2 SupplierInventory Package
 * @copyright Copyright (c) 2025 Falcon Media (https://www.falconmedia.nl)
 */

namespace FalconMedia\SupplierInventory\ViewModel;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product\Type as BaseType;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable as ConfigurableResource;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * ViewModel to safely get configurable attributes for simple/configurable products
 */
class SupplierStock implements ArgumentInterface
{
    public function __construct(
        private readonly Configurable $configurableType,
        private readonly ConfigurableResource $configurableResource
    ) {}

    /**
     * Check if product is configurable
     *
     * @param ProductInterface $product
     * @return bool
     */
    public function isConfigurable(ProductInterface $product): bool
    {
        return $product->getTypeId() === Configurable::TYPE_CODE;
    }

    /**
     * Check if product is simple
     *
     * @param ProductInterface $product
     * @return bool
     */
    public function isSimple(ProductInterface $product): bool
    {
        return $product->getTypeId() === BaseType::TYPE_SIMPLE;
    }

    /**
     * Return configurable attributes (either from product or its parent)
     *
     * @param ProductInterface $product
     * @return array
     */
    public function getConfigurableAttributesFor(ProductInterface $product): array
    {
        if ($this->isConfigurable($product)) {
            return $this->configurableType->getConfigurableAttributesAsArray($product);
        }

        if ($this->isSimple($product)) {
            $parent = $this->getParentConfigurable($product);
            if ($parent !== null) {
                return $this->configurableType->getConfigurableAttributesAsArray($parent);
            }
        }

        return [];
    }

    /**
     * Try to find the parent configurable product of a simple product
     *
     * @param ProductInterface $child
     * @return ProductInterface|null
     */
    public function getParentConfigurable(ProductInterface $child): ?ProductInterface
    {
        $parentIds = $this->configurableResource->getParentIdsByChild((int) $child->getId());

        if (!empty($parentIds)) {
            $parent = $child->getData('parent_product');
            if ($parent instanceof ProductInterface && (int)$parent->getId() === (int)$parentIds[0]) {
                return $parent;
            }
        }

        return null;
    }
}
