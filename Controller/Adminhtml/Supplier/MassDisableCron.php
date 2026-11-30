<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Controller\Adminhtml\Supplier;

use FalconMedia\SupplierInventory\Controller\Adminhtml\AbstractMassCron;

class MassDisableCron extends AbstractMassCron
{
    protected function isEnabling(): bool
    {
        return false;
    }
}
