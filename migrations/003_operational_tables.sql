-- Operational tables and audit/auth support
-- Derived from the historical pre-merge schema update flow (now consolidated into config/database.sql)

SET search_path TO public;

CREATE TABLE IF NOT EXISTS activity_log (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    user_id INTEGER NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    request_id VARCHAR(64) DEFAULT NULL,
    module VARCHAR(120) DEFAULT NULL,
    entity_type VARCHAR(120) DEFAULT NULL,
    entity_id BIGINT DEFAULT NULL,
    reason TEXT DEFAULT NULL,
    before_data JSONB DEFAULT NULL,
    after_data JSONB DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS request_id VARCHAR(64);
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS module VARCHAR(120);
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS entity_type VARCHAR(120);
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS entity_id BIGINT;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS reason TEXT;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS before_data JSONB;
ALTER TABLE IF EXISTS activity_log ADD COLUMN IF NOT EXISTS after_data JSONB;

CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_created_at ON activity_log (tenant_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_user_created_at ON activity_log (tenant_id, user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_action_created_at ON activity_log (tenant_id, action, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_module_created_at ON activity_log (tenant_id, module, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_activity_log_tenant_entity ON activity_log (tenant_id, entity_type, entity_id);
CREATE INDEX IF NOT EXISTS idx_activity_log_request_id ON activity_log (request_id);

CREATE TABLE IF NOT EXISTS remember_me_tokens (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    user_id BIGINT NOT NULL,
    selector VARCHAR(32) NOT NULL UNIQUE,
    token_hash VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at TIMESTAMP NULL,
    user_agent TEXT NULL,
    ip_address VARCHAR(45) NULL
);

CREATE TABLE IF NOT EXISTS cash_network_transfers (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    transfer_number VARCHAR(30) NOT NULL,
    transfer_date DATE NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    received_by_name VARCHAR(120) NOT NULL,
    notes TEXT,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT,
    voided_at TIMESTAMP,
    voided_by INTEGER,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS transfer_number VARCHAR(30);
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS transfer_date DATE;
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS amount DECIMAL(12,2) NOT NULL DEFAULT 0.00;
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS received_by_name VARCHAR(120);
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS notes TEXT;
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS is_void SMALLINT NOT NULL DEFAULT 0;
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS void_reason TEXT;
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS voided_at TIMESTAMP;
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS voided_by INTEGER;
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS created_by INTEGER;
ALTER TABLE IF EXISTS cash_network_transfers ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS system_backups (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER DEFAULT NULL,
    backup_name VARCHAR(255) NOT NULL,
    backup_type VARCHAR(16) NOT NULL DEFAULT 'manual',
    file_path VARCHAR(255) NOT NULL,
    file_size BIGINT NOT NULL DEFAULT 0,
    checksum_sha1 CHAR(40),
    includes_uploads SMALLINT NOT NULL DEFAULT 1,
    status VARCHAR(30) NOT NULL DEFAULT 'ready',
    notes VARCHAR(255),
    created_by INTEGER,
    restored_by INTEGER,
    restored_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS tenant_id INTEGER DEFAULT NULL;
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS backup_name VARCHAR(255);
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS backup_type VARCHAR(16) NOT NULL DEFAULT 'manual';
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS file_path VARCHAR(255);
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS file_size BIGINT NOT NULL DEFAULT 0;
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS checksum_sha1 CHAR(40);
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS includes_uploads SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS status VARCHAR(30) NOT NULL DEFAULT 'ready';
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS notes VARCHAR(255);
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS created_by INTEGER;
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS restored_by INTEGER;
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS restored_at TIMESTAMP;
ALTER TABLE IF EXISTS system_backups ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
