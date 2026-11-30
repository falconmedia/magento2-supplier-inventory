<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Test\Unit\Model\Supplier;

use FalconMedia\SupplierInventory\Model\Supplier\PortalPasswordProcessor;
use Magento\Framework\Encryption\EncryptorInterface;
use PHPUnit\Framework\TestCase;

class PortalPasswordProcessorTest extends TestCase
{
    /** @var PortalPasswordProcessor */
    private $processor;

    protected function setUp(): void
    {
        $encryptor = $this->createMock(EncryptorInterface::class);
        $encryptor->method('encrypt')->willReturnCallback(
            static function ($value) {
                return 'enc:' . $value;
            }
        );
        $this->processor = new PortalPasswordProcessor($encryptor);
    }

    public function testEmptySubmitKeepsExistingEncryptedValue(): void
    {
        $result = $this->processor->process(
            ['supplier_name' => 'A', 'supplier_portal_password_new' => '', 'supplier_portal_password_clear' => '0'],
            'enc:old'
        );

        $this->assertSame('enc:old', $result['supplier_portal_password']);
        $this->assertSame('A', $result['supplier_name']);
        $this->assertArrayNotHasKey('supplier_portal_password_new', $result);
        $this->assertArrayNotHasKey('supplier_portal_password_clear', $result);
    }

    public function testMissingFieldsKeepExistingEncryptedValue(): void
    {
        $result = $this->processor->process([], 'enc:old');

        $this->assertSame('enc:old', $result['supplier_portal_password']);
    }

    public function testEmptySubmitWithoutExistingValueLeavesColumnUntouched(): void
    {
        $result = $this->processor->process(['supplier_portal_password_new' => ''], null);

        $this->assertArrayNotHasKey('supplier_portal_password', $result);
    }

    public function testNewValueIsEncrypted(): void
    {
        $result = $this->processor->process(['supplier_portal_password_new' => 'secret'], 'enc:old');

        $this->assertSame('enc:secret', $result['supplier_portal_password']);
    }

    public function testClearRemovesPasswordAndWinsOverNewValue(): void
    {
        $result = $this->processor->process(
            ['supplier_portal_password_new' => 'secret', 'supplier_portal_password_clear' => '1'],
            'enc:old'
        );

        $this->assertArrayHasKey('supplier_portal_password', $result);
        $this->assertNull($result['supplier_portal_password']);
    }

    public function testRawSubmittedColumnValueIsDiscarded(): void
    {
        $result = $this->processor->process(['supplier_portal_password' => 'plain-injected'], 'enc:old');

        $this->assertSame('enc:old', $result['supplier_portal_password']);

        $result = $this->processor->process(['supplier_portal_password' => 'plain-injected'], null);

        $this->assertArrayNotHasKey('supplier_portal_password', $result);
    }
}
