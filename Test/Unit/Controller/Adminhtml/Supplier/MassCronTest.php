<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Controller\Adminhtml\Supplier;

use FalconMedia\SupplierInventory\Controller\Adminhtml\Supplier\MassDisableCron;
use FalconMedia\SupplierInventory\Controller\Adminhtml\Supplier\MassEnableCron;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier as SupplierResource;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\Collection;
use FalconMedia\SupplierInventory\Model\ResourceModel\Supplier\CollectionFactory;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Backend\Model\View\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Ui\Component\MassAction\Filter;
use PHPUnit\Framework\TestCase;

class MassCronTest extends TestCase
{
    /**
     * @return array{0: Context, 1: Filter, 2: CollectionFactory}
     */
    private function dependencies(array $ids, ManagerInterface $messages): array
    {
        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->with('*/*/index')->willReturnSelf();
        $redirectFactory = $this->createMock(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);
        $context = $this->createMock(Context::class);
        $context->method('getResultRedirectFactory')->willReturn($redirectFactory);
        $context->method('getMessageManager')->willReturn($messages);

        $collection = $this->createMock(Collection::class);
        $collection->method('getAllIds')->willReturn($ids);
        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);
        $filter = $this->createMock(Filter::class);
        $filter->method('getCollection')->willReturn($collection);

        return [$context, $filter, $collectionFactory];
    }

    public function testEnableWritesFlagForSelectedSuppliers(): void
    {
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->once())->method('addSuccessMessage');
        $resource = $this->createMock(SupplierResource::class);
        $resource->expects($this->once())->method('updateIncludeInCron')->with([2, 5], true)->willReturn(2);

        [$context, $filter, $factory] = $this->dependencies(['2', '5'], $messages);
        (new MassEnableCron($context, $filter, $factory, $resource))->execute();
    }

    public function testDisableWritesFlagForSelectedSuppliers(): void
    {
        $messages = $this->createMock(ManagerInterface::class);
        $resource = $this->createMock(SupplierResource::class);
        $resource->expects($this->once())->method('updateIncludeInCron')->with([7], false)->willReturn(1);

        [$context, $filter, $factory] = $this->dependencies(['7'], $messages);
        (new MassDisableCron($context, $filter, $factory, $resource))->execute();
    }

    public function testFailureIsReportedWithoutSuccessMessage(): void
    {
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->once())->method('addErrorMessage');
        $messages->expects($this->never())->method('addSuccessMessage');
        $resource = $this->createMock(SupplierResource::class);
        $resource->method('updateIncludeInCron')->willThrowException(new \RuntimeException('db down'));

        [$context, $filter, $factory] = $this->dependencies(['7'], $messages);
        (new MassEnableCron($context, $filter, $factory, $resource))->execute();
    }
}
