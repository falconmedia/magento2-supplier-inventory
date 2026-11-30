<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Controller\Adminhtml\Supplier;

use FalconMedia\SupplierInventory\Controller\Adminhtml\Supplier\RunCostCrawl;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier as SupplierResource;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Backend\Model\View\Result\RedirectFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;

class RunCostCrawlTest extends TestCase
{
    /** @var array */
    private $paths = [];

    private function controller(SupplierResource $resource, ManagerInterface $messages): RunCostCrawl
    {
        $this->paths = [];
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnMap([['supplier_id', null, '42']]);
        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnCallback(function (string $path) use ($redirect) {
            $this->paths[] = $path;
            return $redirect;
        });
        $redirectFactory = $this->createMock(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);
        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($request);
        $context->method('getResultRedirectFactory')->willReturn($redirectFactory);
        $context->method('getMessageManager')->willReturn($messages);

        return new RunCostCrawl($context, $resource);
    }

    public function testUnknownSupplierShowsErrorAndQueuesNothing(): void
    {
        $resource = $this->createMock(SupplierResource::class);
        $resource->method('supplierExists')->willReturn(false);
        $resource->expects($this->never())->method('updateCostCrawlState');
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->once())->method('addErrorMessage');
        $messages->expects($this->never())->method('addSuccessMessage');

        $this->controller($resource, $messages)->execute();
        $this->assertSame(['*/*/'], $this->paths);
    }

    public function testExistingSupplierIsQueued(): void
    {
        $resource = $this->createMock(SupplierResource::class);
        $resource->method('supplierExists')->with(42)->willReturn(true);
        $resource->expects($this->once())->method('updateCostCrawlState')
            ->with(42, ['cost_crawl_run_requested' => 1]);
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->once())->method('addSuccessMessage');

        $this->controller($resource, $messages)->execute();
        $this->assertSame(['*/*/edit'], $this->paths);
    }
}
