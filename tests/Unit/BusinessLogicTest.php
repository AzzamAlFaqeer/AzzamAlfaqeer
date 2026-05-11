<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';

final class BusinessLogicTest extends TestCase
{
    public function testInvoiceNumberGenerationProducesValue(): void
    {
        $pdo = getTestDbConnection();
        $number = generate_invoice_number($pdo);

        $this->assertIsString($number);
        $this->assertNotSame('', trim($number));
    }

    public function testCoreBusinessHelpersAreAvailable(): void
    {
        $this->assertTrue(function_exists('create_invoice_transaction'));
        $this->assertTrue(function_exists('reverse_customer_payment_transaction'));
    }
}
