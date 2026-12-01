<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../../api/master_data.php';

final class MasterDataTest extends TestCase
{
    public function testEntitiesCoverTheClientPages(): void
    {
        $entities = master_data_entities();
        foreach (['products', 'services', 'suppliers', 'employees'] as $name) {
            $this->assertArrayHasKey($name, $entities);
            $this->assertArrayHasKey('name', $entities[$name]['fields']);
        }
    }

    public function testClientFieldsMapToRealColumns(): void
    {
        $pdo = getTestDbConnection();
        foreach (master_data_entities() as $entity => $cfg) {
            $stmt = $pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ?");
            $stmt->execute([$cfg['table']]);
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($cfg['fields'] as $clientField => [$column]) {
                $this->assertContains($column, $columns, "{$entity}.{$clientField} maps to missing column {$column}");
            }
        }
    }

    public function testValueCasting(): void
    {
        $this->assertSame(0, master_data_value('n', ''));
        $this->assertSame(12.5, master_data_value('n', '12.5'));
        $this->assertNull(master_data_value('i', ''));
        $this->assertSame(7, master_data_value('i', '7'));
        $this->assertSame('abc', master_data_value('s', '  abc '));
    }

    public function testQuoteEscapesIdentifiers(): void
    {
        $this->assertSame('"position"', master_data_quote('position'));
        $this->assertSame('"a""b"', master_data_quote('a"b'));
    }
}
