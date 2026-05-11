<?php
require_once dirname(__DIR__) . '/config/database.php';

echo "Checking users table structure:\n";
$cols = $pdo->query("SELECT column_name, data_type FROM information_schema.columns WHERE table_name = 'users' ORDER BY ordinal_position");
while ($row = $cols->fetch(PDO::FETCH_ASSOC)) {
    echo "  {$row['column_name']}: {$row['data_type']}\n";
}

echo "\nChecking period_locks table structure:\n";
$cols = $pdo->query("SELECT column_name, data_type FROM information_schema.columns WHERE table_name = 'period_locks' ORDER BY ordinal_position");
while ($row = $cols->fetch(PDO::FETCH_ASSOC)) {
    echo "  {$row['column_name']}: {$row['data_type']}\n";
}

echo "\nChecking annual_closing_batches table structure:\n";
$cols = $pdo->query("SELECT column_name, data_type FROM information_schema.columns WHERE table_name = 'annual_closing_batches' ORDER BY ordinal_position");
while ($row = $cols->fetch(PDO::FETCH_ASSOC)) {
    echo "  {$row['column_name']}: {$row['data_type']}\n";
}