<?php

declare(strict_types=1);

$inputPath = $argv[1] ?? __DIR__ . '/../storage/backups/legacy_mysql/pre_live_multitenant_20260407_024249.postgres.sql';

if (!is_file($inputPath)) {
    fwrite(STDERR, "Input file not found: {$inputPath}\n");
    exit(1);
}

$sql = file_get_contents($inputPath);
if ($sql === false) {
    fwrite(STDERR, "Unable to read input file.\n");
    exit(1);
}

$sql = str_replace(["\r\n", "\r"], "\n", $sql);

$issues = [];

$mysqlPatterns = [
    'AUTO_INCREMENT',
    'ENGINE=InnoDB',
    'LOCK TABLES',
    'UNLOCK TABLES',
    'UNSIGNED',
    'tinyint(',
    'enum(',
    '`',
];

foreach ($mysqlPatterns as $pattern) {
    if (stripos($sql, $pattern) !== false) {
        $issues[] = "Found MySQL leftover: {$pattern}";
    }
}

$lines = explode("\n", $sql);
$tableOrder = [];
$insertOrder = [];

foreach ($lines as $line) {
    $trimmed = trim($line);

    if (preg_match('/^CREATE TABLE ([a-zA-Z0-9_]+) \($/', $trimmed, $m)) {
        $tableOrder[] = $m[1];
        continue;
    }

    if (preg_match('/^INSERT INTO ([a-zA-Z0-9_]+) VALUES /', $trimmed, $m)) {
        $insertOrder[] = $m[1];
        continue;
    }
}

$requiredTableOrder = ['tenants'];
$tenantIndex = array_search('tenants', $tableOrder, true);
if ($tenantIndex === false) {
    $issues[] = 'Missing tenants table in CREATE TABLE order.';
} elseif ($tenantIndex !== 0) {
    $issues[] = 'tenants table is not first in CREATE TABLE order.';
}

$requiredInsertOrder = ['tenants'];
$tenantInsertIndex = array_search('tenants', $insertOrder, true);
if ($tenantInsertIndex === false) {
    $issues[] = 'Missing tenants insert in INSERT order.';
}

if (preg_match('/CREATE TABLE ([a-zA-Z0-9_]+) \((.*?)\n\);/s', $sql, $matches)) {
    // no-op: kept as a placeholder for future deeper parsing.
}

$report = [
    'file' => $inputPath,
    'table_order' => $tableOrder,
    'insert_order' => $insertOrder,
    'issues' => $issues,
    'ok' => empty($issues),
];

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;

exit(empty($issues) ? 0 : 2);
