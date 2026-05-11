<?php
require_once __DIR__ . '/../config/database.php';

echo "=== حالة المؤسسات ===\n";
$stmt = $pdo->query("SELECT id, name, slug, status FROM tenants ORDER BY id");
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "{$r['id']}. {$r['name']} ({$r['slug']}) - {$r['status']}\n";
}

echo "\n=== الحسابات المحاسبية ===\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM accounts WHERE tenant_id = 1");
echo "عدد الحسابات للمؤسسة 1: " . $stmt->fetchColumn() . "\n";

echo "\n=== القيود المحاسبية ===\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM journal_entries WHERE tenant_id = 1");
echo "عدد القيود للمؤسسة 1: " . $stmt->fetchColumn() . "\n";

echo "\n=== الفواتير ===\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM invoices WHERE tenant_id = 1");
echo "عدد الفواتير للمؤسسة 1: " . $stmt->fetchColumn() . "\n";

echo "\n=== الأصول الثابتة ===\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM fixed_assets WHERE tenant_id = 1");
echo "عدد الأصول للمؤسسة 1: " . $stmt->fetchColumn() . "\n";