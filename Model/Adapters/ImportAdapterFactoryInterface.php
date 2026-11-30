<?php
/**
 * Copyright © 2016 FireGento e.V. - All rights reserved.
 * See LICENSE.md bundled with this module for license details.
 */

namespace FalconMedia\SupplierInventory\Model\Adapters;
use Magento\ImportExport\Model\Import\AbstractSource;

interface ImportAdapterFactoryInterface
{
    /**
     * @return AbstractSource
     */
    public function create(array $data = []);
}
