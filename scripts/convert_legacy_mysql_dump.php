<?php

declare(strict_types=1);

$inputPath = $argv[1] ?? __DIR__ . '/../storage/backups/legacy_mysql/pre_live_multitenant_20260407_024249.sql';
$outputPath = $argv[2] ?? preg_replace('/\.sql$/i', '.postgres.sql', $inputPath);

if (!is_file($inputPath)) {
    fwrite(STDERR, "Input file not found: {$inputPath}\n");
    exit(1);
}

$sql = file_get_contents($inputPath);
if ($sql === false) {
    fwrite(STDERR, "Unable to read input file.\n");
    exit(1);
}

$sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
$sql = str_replace(["\r\n", "\r"], "\n", $sql);

function convert_legacy_mysql_column_type(string $line): string
{
    $line = str_replace('`', '', $line);
    $line = preg_replace('/\s+/', ' ', trim($line)) ?? trim($line);
    $line = preg_replace('/\s+,/', ',', $line) ?? $line;

    if (stripos($line, 'AUTO_INCREMENT') !== false) {
        $line = preg_replace('/\b(?:bigint|int)\(\d+\)\s+unsigned\s+NOT NULL\s+AUTO_INCREMENT\b/i', 'BIGSERIAL NOT NULL', $line) ?? $line;
        $line = preg_replace('/\b(?:bigint|int)\(\d+\)\s+NOT NULL\s+AUTO_INCREMENT\b/i', 'BIGSERIAL NOT NULL', $line) ?? $line;
    }

    $line = preg_replace('/current_timestamp\(\)\s+ON UPDATE\s+current_timestamp\(\)/i', 'CURRENT_TIMESTAMP', $line) ?? $line;
    $line = preg_replace('/current_timestamp\(\)/i', 'CURRENT_TIMESTAMP', $line) ?? $line;
    $line = preg_replace('/\bdatetime\b/i', 'TIMESTAMP', $line) ?? $line;
    $line = preg_replace('/tinyint\(1\)/i', 'SMALLINT', $line) ?? $line;
    $line = preg_replace('/tinyint\(3\)/i', 'SMALLINT', $line) ?? $line;
    $line = preg_replace('/bigint\(\d+\)\s+unsigned/i', 'BIGINT', $line) ?? $line;
    $line = preg_replace('/int\(\d+\)\s+unsigned/i', 'BIGINT', $line) ?? $line;
    $line = preg_replace('/bigint\(\d+\)/i', 'BIGINT', $line) ?? $line;
    $line = preg_replace('/int\(\d+\)/i', 'BIGINT', $line) ?? $line;
    $line = preg_replace('/enum\(([^)]+)\)/i', 'VARCHAR(50)', $line) ?? $line;
    $line = preg_replace('/\bauto_increment\b/i', '', $line) ?? $line;
    $line = preg_replace('/\bunsigned\b/i', '', $line) ?? $line;
    $line = preg_replace('/\s+DEFAULT\s+current_timestamp\(\)/i', ' DEFAULT CURRENT_TIMESTAMP', $line) ?? $line;
    $line = preg_replace('/\s+DEFAULT\s+CURRENT_TIMESTAMP/i', ' DEFAULT CURRENT_TIMESTAMP', $line) ?? $line;
    $line = preg_replace('/\s+ON UPDATE\s+CURRENT_TIMESTAMP/i', '', $line) ?? $line;
    $line = preg_replace('/\s+NULL\b/i', ' NULL', $line) ?? $line;
    $line = preg_replace('/\s+NOT NULL\b/i', ' NOT NULL', $line) ?? $line;
    $line = preg_replace('/\s+DEFAULT\s+NULL\b/i', ' DEFAULT NULL', $line) ?? $line;
    $line = preg_replace('/\s+,/', ',', $line) ?? $line;
    $line = preg_replace('/\s+/',' ', trim($line)) ?? trim($line);

    return $line;
}

function finalize_create_table_block(array &$block): array
{
    for ($i = count($block) - 1; $i >= 0; $i--) {
        if (trim($block[$i]) === '') {
            continue;
        }

        $block[$i] = preg_replace('/,\s*$/', '', $block[$i]) ?? $block[$i];
        break;
    }

    return $block;
}

$lines = explode("\n", $sql);
$createBlocks = [];
$insertBlocks = [];
$preamble = [];
$epilogue = [];
$createBlock = [];
$currentTable = null;
$currentInsertTable = null;
$insertBlock = [];
$inCreateTable = false;

$skipPrefixes = [
    '--',
    '/*!40101 SET @OLD_CHARACTER_SET_CLIENT',
    '/*!40101 SET @OLD_CHARACTER_SET_RESULTS',
    '/*!40101 SET NAMES utf8mb4',
    '/*!40103 SET @OLD_TIME_ZONE',
    '/*!40103 SET TIME_ZONE',
    '/*!40014 SET @OLD_UNIQUE_CHECKS',
    '/*!40014 SET @OLD_FOREIGN_KEY_CHECKS',
    '/*!40101 SET @OLD_SQL_MODE',
    '/*!40111 SET @OLD_SQL_NOTES',
    '/*!40101 SET character_set_client',
    '/*!40000 ALTER TABLE',
    'LOCK TABLES',
    'UNLOCK TABLES',
];

foreach ($lines as $line) {
    $trimmed = trim($line);

    if ($trimmed === '') {
        if ($inCreateTable) {
            $createBlock[] = '';
        } elseif (!empty($output) && end($output) !== '') {
            $output[] = '';
        }
        continue;
    }

    $skip = false;
    foreach ($skipPrefixes as $prefix) {
        if (str_starts_with($trimmed, $prefix)) {
            $skip = true;
            break;
        }
    }
    if ($skip || str_starts_with($trimmed, '/*!')) {
        continue;
    }

    if (preg_match('/^DROP TABLE IF EXISTS `([^`]+)`;$/', $trimmed, $m)) {
        $preamble[] = 'DROP TABLE IF EXISTS ' . $m[1] . ';';
        continue;
    }

    if (preg_match('/^CREATE TABLE `([^`]+)` \($/', $trimmed, $m)) {
        $currentTable = $m[1];
        $createBlock = ['CREATE TABLE ' . $m[1] . ' ('];
        $inCreateTable = true;
        continue;
    }

    if ($inCreateTable) {
        if (preg_match('/^\) ENGINE=InnoDB.*;$/', $trimmed)) {
            $createBlock = finalize_create_table_block($createBlock);
            $createBlock[] = ');';
            $createBlocks[$currentTable] = $createBlock;
            $inCreateTable = false;
            $currentTable = null;
            $createBlock = [];
            continue;
        }

        $lineOut = convert_legacy_mysql_column_type($trimmed);
        if ($lineOut === '') {
            continue;
        }

        if (preg_match('/^KEY\s+/i', $lineOut)) {
            continue;
        }

        if (preg_match('/^UNIQUE KEY\s+([^(]+)\s+\((.+)\)$/i', rtrim($lineOut, ','), $m)) {
            $lineOut = 'CONSTRAINT ' . trim($m[1]) . ' UNIQUE (' . $m[2] . '),';
        } elseif (preg_match('/^PRIMARY KEY\s+\((.+)\)$/i', rtrim($lineOut, ','), $m)) {
            $lineOut = 'PRIMARY KEY (' . $m[1] . '),';
        } elseif (preg_match('/^CONSTRAINT\s+/i', $lineOut) && !str_ends_with($lineOut, ',')) {
            $lineOut .= ',';
        } elseif (!str_ends_with($lineOut, ',') && !str_ends_with($lineOut, '(')) {
            $lineOut .= ',';
        }

        $createBlock[] = $lineOut;
        continue;
    }

    if (preg_match('/^INSERT INTO `([^`]+)` VALUES (.+);$/', $trimmed, $m)) {
        $currentInsertTable = $m[1];
        $insertBlocks[$currentInsertTable][] = 'INSERT INTO ' . $currentInsertTable . ' VALUES ' . $m[2] . ';';
        continue;
    }

    if (str_starts_with($trimmed, 'INSERT INTO ')) {
        $epilogue[] = str_replace('`', '', $trimmed);
        continue;
    }

    $epilogue[] = str_replace('`', '', $trimmed);
}

if ($inCreateTable && !empty($createBlock)) {
    $createBlock = finalize_create_table_block($createBlock);
    $createBlock[] = ');';
    if ($currentTable !== null) {
        $createBlocks[$currentTable] = $createBlock;
    }
}

$orderedTables = ['tenants', 'customers', 'employee_salary_advance_settlements', 'employee_salary_penalty_settlements', 'institution_settings', 'system_backups', 'users'];
$output = [];

$converted = [];
$converted[] = '-- PostgreSQL conversion of pre_live_multitenant_20260407_024249.sql';
$converted[] = '-- Source: MariaDB dump converted for PostgreSQL compatibility';
$converted[] = "SET client_encoding = 'UTF8';";
$converted[] = "SET TIME ZONE 'UTC';";
$converted[] = '';

foreach ($preamble as $line) {
    $converted[] = $line;
}

if (!empty($preamble)) {
    $converted[] = '';
}

foreach ($orderedTables as $tableName) {
    if (!isset($createBlocks[$tableName])) {
        continue;
    }

    foreach ($createBlocks[$tableName] as $line) {
        $converted[] = $line;
    }
    $converted[] = '';
}

foreach ($orderedTables as $tableName) {
    if (!isset($insertBlocks[$tableName])) {
        continue;
    }

    foreach ($insertBlocks[$tableName] as $line) {
        $converted[] = $line;
    }
    $converted[] = '';
}

foreach ($createBlocks as $tableName => $block) {
    if (in_array($tableName, $orderedTables, true)) {
        continue;
    }
    foreach ($block as $line) {
        $converted[] = $line;
    }
    $converted[] = '';
}

foreach ($insertBlocks as $tableName => $block) {
    if (in_array($tableName, $orderedTables, true)) {
        continue;
    }
    foreach ($block as $line) {
        $converted[] = $line;
    }
    $converted[] = '';
}

foreach ($epilogue as $line) {
    $converted[] = $line;
}

$final = implode("\n", $converted) . "\n";
if (file_put_contents($outputPath, $final) === false) {
    fwrite(STDERR, "Unable to write output file.\n");
    exit(1);
}

echo "Converted to: {$outputPath}\n";
