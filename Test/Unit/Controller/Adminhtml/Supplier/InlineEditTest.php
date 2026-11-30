<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Controller\Adminhtml\Supplier;

use FalconMedia\SupplierInventory\Controller\Adminhtml\Supplier\InlineEdit;
use FalconMedia\SupplierInventory\Model\CostCrawl\ScheduleFieldsProcessor;
use FalconMedia\SupplierInventory\Model\Supplier;
use FalconMedia\SupplierInventory\Model\SupplierFactory;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use PHPUnit\Framework\TestCase;

class InlineEditTest extends TestCase
{
    /** @var array */
    private $response = [];

    /**
     * @param array $items Posted grid rows keyed by supplier id
     * @param Supplier[] $models Models handed out by the factory, in order
     *
     * @return InlineEdit
     */
    private function controller(array $items, array $models): InlineEdit
    {
        $this->response = [];
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnMap([
            ['isAjax', null, 'true'],
            ['items', [], $items],
        ]);
        $json = $this->createMock(Json::class);
        $json->method('setData')->willReturnCallback(function (array $data) use ($json) {
            $this->response = $data;
            return $json;
        });
        $jsonFactory = $this->createMock(JsonFactory::class);
        $jsonFactory->method('create')->willReturn($json);
        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($request);
        $factory = $this->createMock(SupplierFactory::class);
        $factory->method('create')->willReturnOnConsecutiveCalls(...$models);
        $processor = $this->createMock(ScheduleFieldsProcessor::class);
        $processor->method('stripAll')->willReturnArgument(0);

        return new InlineEdit($context, $jsonFactory, $processor, $factory);
    }

    /**
     * @param int|null $loadedId Id the model reports after load, null when the row does not exist
     *
     * @return Supplier
     */
    private function model(?int $loadedId): Supplier
    {
        $model = $this->createMock(Supplier::class);
        $model->method('load')->willReturnSelf();
        $model->method('getId')->willReturn($loadedId);
        $model->method('getData')->willReturn($loadedId ? ['supplier_id' => $loadedId] : []);
        $model->method('setData')->willReturnSelf();
        $model->method('setId')->willReturnSelf();

        return $model;
    }

    public function testUnknownSupplierIsReportedAndNeverSaved(): void
    {
        $missing = $this->model(null);
        $missing->expects($this->never())->method('save');

        $this->controller(['99' => ['supplier_name' => 'Ghost']], [$missing])->execute();

        $this->assertTrue($this->response['error']);
        $this->assertCount(1, $this->response['messages']);
        $this->assertStringContainsString('99', (string)$this->response['messages'][0]);
    }

    public function testExistingSupplierIsSavedWhileUnknownOneIsSkipped(): void
    {
        $existing = $this->model(3);
        $existing->expects($this->once())->method('setId')->with(3)->willReturnSelf();
        $existing->expects($this->once())->method('save');
        $missing = $this->model(null);
        $missing->expects($this->never())->method('save');

        $this->controller(
            ['3' => ['supplier_name' => 'Supplier B'], '99' => ['supplier_name' => 'Ghost']],
            [$existing, $missing]
        )->execute();

        $this->assertTrue($this->response['error']);
        $this->assertCount(1, $this->response['messages']);
    }

    public function testExistingSupplierSavesWithoutError(): void
    {
        $existing = $this->model(3);
        $existing->expects($this->once())->method('save');

        $this->controller(['3' => ['supplier_name' => 'Supplier B']], [$existing])->execute();

        $this->assertFalse($this->response['error']);
        $this->assertSame([], $this->response['messages']);
    }
}
