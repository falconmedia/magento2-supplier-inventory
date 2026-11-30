<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\Config\Backend;

use FalconMedia\SupplierInventory\Model\Config\Backend\CronFrequency;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CronFrequencyTest extends TestCase
{
    private WriterInterface $configWriter;

    private function createModel(string $value): CronFrequency
    {
        $context = $this->createMock(Context::class);
        $context->method('getEventDispatcher')->willReturn($this->createMock(ManagerInterface::class));
        $this->configWriter = $this->createMock(WriterInterface::class);

        $model = new CronFrequency(
            $context,
            $this->createMock(Registry::class),
            $this->createMock(ScopeConfigInterface::class),
            $this->createMock(TypeListInterface::class),
            $this->configWriter
        );
        $model->setValue($value);

        return $model;
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function validValueProvider(): array
    {
        return [
            'lowest' => ['1', '*/1 * * * *'],
            'padded' => [' 05 ', '*/5 * * * *'],
            'highest' => ['59', '*/59 * * * *'],
        ];
    }

    #[DataProvider('validValueProvider')]
    public function testValidValueWritesCronExpression(string $input, string $expression): void
    {
        $model = $this->createModel($input);
        $model->beforeSave();

        $this->configWriter->expects($this->once())
            ->method('save')
            ->with(CronFrequency::CRON_EXPR_PATH, $expression, ScopeConfigInterface::SCOPE_TYPE_DEFAULT, 0);
        $model->afterSave();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidValueProvider(): array
    {
        return [
            'zero' => ['0'],
            'sixty' => ['60'],
            'negative' => ['-5'],
            'decimal' => ['1.5'],
            'empty' => [''],
        ];
    }

    #[DataProvider('invalidValueProvider')]
    public function testInvalidValueIsRejected(string $input): void
    {
        $this->expectException(LocalizedException::class);
        $this->createModel($input)->beforeSave();
    }
}
