<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Block\Adminhtml\Supplier\Edit;

use FalconMedia\SupplierInventory\Controller\Adminhtml\Supplier\RunCostCrawl;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class RunCostCrawlButton extends GenericButton implements ButtonProviderInterface
{
    /**
     * @inheritdoc
     */
    public function getButtonData()
    {
        if (!$this->getModelId() || !$this->context->getAuthorization()->isAllowed(RunCostCrawl::ADMIN_RESOURCE)) {
            return [];
        }

        $url = $this->getUrl('*/*/runCostCrawl', ['supplier_id' => $this->getModelId()]);
        $message = (string)__('Queue a cost price crawl for this supplier now?');
        $flags = JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;

        return [
            'label' => __('Run Cost Price Crawl Now'),
            'on_click' => sprintf(
                'deleteConfirm(%s, %s, {data: {}})',
                json_encode($message, $flags),
                json_encode($url, $flags)
            ),
            'sort_order' => 30,
        ];
    }
}
