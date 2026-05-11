<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pdo->exec(<<<'SQL'
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS user_id INTEGER;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS action VARCHAR(100);
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS description TEXT;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45);
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS user_agent TEXT;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS request_id VARCHAR(64);
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS module VARCHAR(120);
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS entity_type VARCHAR(120);
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS entity_id BIGINT;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS reason TEXT;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS before_data JSONB;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS after_data JSONB;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_created_at ON activity_log (tenant_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_user_created_at ON activity_log (tenant_id, user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_action_created_at ON activity_log (tenant_id, action, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_module_created_at ON activity_log (tenant_id, module, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_entity ON activity_log (tenant_id, entity_type, entity_id);
CREATE INDEX IF NOT EXISTS idx_activity_log_request_id ON activity_log (request_id);
SQL);

echo "activity_log accounting columns ensured\n";
