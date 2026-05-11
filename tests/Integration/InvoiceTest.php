<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';

final class InvoiceTest extends TestCase
{
    public function testInvoiceDataAndHelpersAreAvailable(): void
    {
        $pdo = getTestDbConnection();
        activateTestSession($pdo);

        $customer = $pdo->query('SELECT id FROM customers WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $service = $pdo->query('SELECT id, name, price FROM services WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $employee = $pdo->query('SELECT id FROM employees WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($customer, 'Expected at least one active customer.');
        $this->assertNotFalse($service, 'Expected at least one active service.');
        $this->assertIsString(generate_invoice_number($pdo));
        $this->assertNotSame('', trim(generate_invoice_number($pdo)));
        $this->assertTrue(function_exists('create_invoice_transaction'));
        $this->assertTrue(function_exists('record_customer_payment'));
        $this->assertTrue($employee === false || isset($employee['id']));
    }
}
