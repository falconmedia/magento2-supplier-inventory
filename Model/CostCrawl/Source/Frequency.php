<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl\Source;

use FalconMedia\SupplierInventory\Model\CostCrawl\ScheduleExpression;
use Magento\Framework\Data\OptionSourceInterface;

class Frequency implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        return [
            ['value' => ScheduleExpression::FREQUENCY_DAILY, 'label' => __('Daily')],
            ['value' => ScheduleExpression::FREQUENCY_WEEKLY, 'label' => __('Weekly (Monday)')],
            ['value' => ScheduleExpression::FREQUENCY_MONTHLY, 'label' => __('Monthly (1st day)')],
        ];
    }
}
