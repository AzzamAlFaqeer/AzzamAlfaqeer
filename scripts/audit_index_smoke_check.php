<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/audit.php';

$table = audit_activity_log_table($pdo);
$expected = [
    'idx_activity_log_tenant_created_at',
    'idx_activity_log_tenant_user_created_at',
    'idx_activity_log_tenant_action_created_at',
    'idx_activity_log_tenant_module_created_at',
    'idx_activity_log_tenant_entity',
    'idx_activity_log_request_id',
];

$stmt = $pdo->prepare('SELECT indexname FROM pg_indexes WHERE schemaname = current_schema() AND tablename = ?');
$stmt->execute([$table]);
$found = array_fill_keys($stmt->fetchAll(PDO::FETCH_COLUMN), true);

$missing = [];
foreach ($expected as $indexName) {
    if (!isset($found[$indexName])) {
        $missing[] = $indexName;
    }
}

echo "Audit Index Smoke Check\n";
echo str_repeat('=', 40) . "\n";

if ($missing === []) {
    echo "[OK] audit indexes present on {$table}\n";
    exit(0);
}

echo "[FAIL] missing indexes on {$table}\n";
foreach ($missing as $indexName) {
    echo "- {$indexName}\n";
}

exit(1);
