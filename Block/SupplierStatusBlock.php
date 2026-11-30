<?php

namespace FalconMedia\SupplierInventory\Block;

use Magento\Catalog\Model\Product;
use Magento\Framework\View\Element\Template;

class SupplierStatusBlock extends Template
{
    /** @var Product */
    protected $productModel;

    /**
     * Constructor
     *
     * @param Template\Context $context
     * @param Product $productModel
     * @param array $data
     */
    public function __construct(
        Template\Context $context,
        Product $productModel,
        array $data = []
    ) {
        $this->productModel = $productModel;
        parent::__construct($context, $data);
    }

    /**
     * Retrieve product ID from registry or a parameter
     *
     * @return int|null
     */
    public function getProductId()
    {
        if ($this->hasData('product_id')) {
            return $this->getData('product_id');
        }
        // You can also use the registry to get the current product, typically used in product view pages
        $product = $this->getProduct();
        return $product ? $product->getId() : null;
    }

    /**
     * Get current product
     *
     * @return Product|null
     */
    public function getProduct()
    {
        return $this->productModel;
    }
}
