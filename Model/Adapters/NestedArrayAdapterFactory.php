<?php
/**
 * Copyright © 2016 FireGento e.V. - All rights reserved.
 * See LICENSE.md bundled with this module for license details.
 */

namespace FalconMedia\SupplierInventory\Model\Adapters;

use Magento\Framework\ObjectManagerInterface;

class NestedArrayAdapterFactory implements ImportAdapterFactoryInterface
{
    protected $_objectManager = null;

    protected $_instanceName = null;

    public function __construct(
        ObjectManagerInterface $objectManager,
        $instanceName = 'FalconMedia\SupplierInventory\Model\Adapters\NestedArrayAdapter'
    ) {
        $this->_objectManager = $objectManager;
        $this->_instanceName = $instanceName;
    }

    /**
     * @param array $data
     * @return NestedArrayAdapter
     */
    public function create(array $data = [])
    {
        return $this->_objectManager->create($this->_instanceName, $data);
    }
}
