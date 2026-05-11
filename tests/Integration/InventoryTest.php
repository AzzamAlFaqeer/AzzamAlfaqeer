<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';

final class InventoryTest extends TestCase
{
    public function testInventoryDataAndHelpersAreAvailable(): void
    {
        $pdo = getTestDbConnection();
        activateTestSession($pdo);

        $product = $pdo->query('SELECT id, name, current_stock, avg_cost FROM products WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($product, 'Expected at least one active product.');
        $this->assertTrue(function_exists('record_inventory_issue'));
        $this->assertTrue(function_exists('generate_inventory_issue_number'));
        $this->assertTrue(column_exists($pdo, 'products', 'id'));
        $this->assertIsBool(table_has_tenant($pdo, 'products'));
    }
}
