-- =========================================================
-- Migration: 009_annual_closing_system
-- Annual Closing System tables
-- =========================================================

SET search_path TO public;

-- جدول دفعات الإقفال السنوي
CREATE TABLE IF NOT EXISTS annual_closing_batches (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    batch_uuid UUID NOT NULL DEFAULT gen_random_uuid(),
    fiscal_year INTEGER NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'draft',
    executed_by INTEGER,
    executed_at TIMESTAMP,
    dry_run_result JSONB,
    final_result JSONB,
    rollback_reason TEXT,
    rollback_requested_by INTEGER,
    rollback_approved_by INTEGER,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_annual_close_tenant_year ON annual_closing_batches (tenant_id, fiscal_year);

-- جدول خطوات الإقفال
CREATE TABLE IF NOT EXISTS annual_closing_steps (
    id BIGSERIAL PRIMARY KEY,
    batch_id INTEGER NOT NULL,
    step_name VARCHAR(100) NOT NULL,
    step_order INTEGER NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    error_message TEXT,
    execution_time_ms INTEGER,
    executed_at TIMESTAMP,
    details JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- جدول القفل المحاسبي للفترات
CREATE TABLE IF NOT EXISTS period_locks (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    period_type VARCHAR(20) NOT NULL DEFAULT 'monthly',
    period_value INTEGER NOT NULL,
    fiscal_year INTEGER NOT NULL,
    is_locked BOOLEAN NOT NULL DEFAULT false,
    locked_by INTEGER,
    locked_at TIMESTAMP,
    unlock_requested_by INTEGER,
    unlock_requested_at TIMESTAMP,
    unlock_approved_by INTEGER,
    unlock_approved_at TIMESTAMP,
    unlock_reason TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_period_lock_tenant_period ON period_locks (tenant_id, period_type, period_value, fiscal_year);

-- جدول قيود الإقفال التلقائية
CREATE TABLE IF NOT EXISTS annual_closing_entries (
    id BIGSERIAL PRIMARY KEY,
    batch_id INTEGER NOT NULL,
    journal_entry_id INTEGER,
    account_id INTEGER NOT NULL,
    account_code VARCHAR(20) NOT NULL,
    debit_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    credit_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    description TEXT,
    is_reversed BOOLEAN NOT NULL DEFAULT false,
    reversed_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- جدول طلبات فتح الفترة المقفلة
CREATE TABLE IF NOT EXISTS period_unlock_requests (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    period_lock_id INTEGER NOT NULL,
    requested_by INTEGER NOT NULL,
    reason TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    approved_by INTEGER,
    approved_at TIMESTAMP,
    approval_notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- =========================================================
-- End of migration
-- =========================================================