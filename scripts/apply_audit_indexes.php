<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/audit.php';

$table = audit_activity_log_table($pdo);

$indexes = [
    'idx_activity_log_tenant_created_at' => "CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_created_at ON {$table} (tenant_id, created_at DESC)",
    'idx_activity_log_tenant_user_created_at' => "CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_user_created_at ON {$table} (tenant_id, user_id, created_at DESC)",
    'idx_activity_log_tenant_action_created_at' => "CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_action_created_at ON {$table} (tenant_id, action, created_at DESC)",
    'idx_activity_log_tenant_module_created_at' => "CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_module_created_at ON {$table} (tenant_id, module, created_at DESC)",
    'idx_activity_log_tenant_entity' => "CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_entity ON {$table} (tenant_id, entity_type, entity_id)",
    'idx_activity_log_request_id' => "CREATE INDEX IF NOT EXISTS idx_activity_log_request_id ON {$table} (request_id)",
];

foreach ($indexes as $sql) {
    $pdo->exec($sql);
}

echo "activity_log indexes ensured on {$table}\n";
