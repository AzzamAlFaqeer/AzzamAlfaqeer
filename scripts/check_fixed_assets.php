<?php
require_once __DIR__ . '/../config/database.php';

$tables = ['fixed_assets', 'fixed_asset_categories', 'depreciation_entries'];

echo "Fixed Assets Tables:\n";
foreach ($tables as $table) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = '$table'");
    $exists = $stmt->fetchColumn();
    echo "  $table: " . ($exists ? "EXISTS" : "MISSING") . "\n";
}

echo "\nFixed Assets in DB:\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM fixed_assets WHERE is_active = 1");
echo "  Active assets: " . $stmt->fetchColumn() . "\n";

echo "\nDepreciation Entries:\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM depreciation_entries WHERE is_posted = 1");
echo "  Posted entries: " . $stmt->fetchColumn() . "\n";