-- =========================================================
-- PostgreSQL upgrade helper for existing installations
-- =========================================================
--
-- This script upgrades older databases toward the current
-- multitenant schema used by the application.
--
-- Safe to run multiple times.
-- For a fresh install, use `config/database.sql`.
-- =========================================================

SET search_path TO public;

-- =========================================================
-- 1. Core multitenant columns
-- =========================================================
ALTER TABLE IF EXISTS tenants ADD COLUMN IF NOT EXISTS status VARCHAR(50) NOT NULL DEFAULT 'active';
ALTER TABLE IF EXISTS tenants ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE IF EXISTS tenants ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE IF EXISTS users ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS users ADD COLUMN IF NOT EXISTS email VARCHAR(100);
ALTER TABLE IF EXISTS users ADD COLUMN IF NOT EXISTS employee_id INTEGER;
ALTER TABLE IF EXISTS users ADD COLUMN IF NOT EXISTS role VARCHAR(50) NOT NULL DEFAULT 'employee';
ALTER TABLE IF EXISTS users ADD COLUMN IF NOT EXISTS is_active SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS users ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE IF EXISTS users ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS shop_name_ar VARCHAR(150) NOT NULL DEFAULT '';
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS shop_name_en VARCHAR(150) NOT NULL DEFAULT '';
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS address_ar TEXT;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS address_en TEXT;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS logo_path VARCHAR(255);
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS phone VARCHAR(30);
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS email VARCHAR(150);
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS commercial_register VARCHAR(80);
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS tax_number VARCHAR(80);
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS backup_schedule_enabled SMALLINT NOT NULL DEFAULT 0;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS backup_frequency VARCHAR(16) NOT NULL DEFAULT 'daily';
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS backup_time CHAR(5) NOT NULL DEFAULT '02:00';
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS backup_day_of_week SMALLINT NOT NULL DEFAULT 6;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS backup_day_of_month SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS backup_include_uploads SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS backup_retention_count INTEGER NOT NULL DEFAULT 10;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS backup_alert_enabled SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS backup_alert_hours INTEGER NOT NULL DEFAULT 30;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS last_backup_at TIMESTAMP;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS last_backup_status VARCHAR(30);
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS last_backup_message VARCHAR(255);
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS updated_by INTEGER;

ALTER TABLE IF EXISTS customers ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS customers ADD COLUMN IF NOT EXISTS alt_phone VARCHAR(20);
ALTER TABLE IF EXISTS customers ADD COLUMN IF NOT EXISTS customer_type VARCHAR(50) NOT NULL DEFAULT 'regular';
ALTER TABLE IF EXISTS customers ADD COLUMN IF NOT EXISTS address TEXT;
ALTER TABLE IF EXISTS customers ADD COLUMN IF NOT EXISTS notes TEXT;
ALTER TABLE IF EXISTS customers ADD COLUMN IF NOT EXISTS total_credit DECIMAL(12,2) NOT NULL DEFAULT 0.00;
ALTER TABLE IF EXISTS customers ADD COLUMN IF NOT EXISTS is_active SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS customers ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE IF EXISTS customers ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE IF EXISTS customer_cars ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS customer_cars ADD COLUMN IF NOT EXISTS car_name VARCHAR(80);
ALTER TABLE IF EXISTS customer_cars ADD COLUMN IF NOT EXISTS car_model VARCHAR(80);
ALTER TABLE IF EXISTS customer_cars ADD COLUMN IF NOT EXISTS car_color VARCHAR(30);
ALTER TABLE IF EXISTS customer_cars ADD COLUMN IF NOT EXISTS year VARCHAR(10);
ALTER TABLE IF EXISTS customer_cars ADD COLUMN IF NOT EXISTS vin VARCHAR(50);
ALTER TABLE IF EXISTS customer_cars ADD COLUMN IF NOT EXISTS notes TEXT;
ALTER TABLE IF EXISTS customer_cars ADD COLUMN IF NOT EXISTS is_active SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS customer_cars ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE IF EXISTS customer_cars ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS national_id VARCHAR(30);
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS email VARCHAR(100);
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS salary_type VARCHAR(50) NOT NULL DEFAULT 'fixed';
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS base_salary DECIMAL(12,2) NOT NULL DEFAULT 0.00;
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS commission_percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00;
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS hire_date DATE;
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS notes TEXT;
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS is_active SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE IF EXISTS suppliers ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS suppliers ADD COLUMN IF NOT EXISTS contact_person VARCHAR(120);
ALTER TABLE IF EXISTS suppliers ADD COLUMN IF NOT EXISTS email VARCHAR(100);
ALTER TABLE IF EXISTS suppliers ADD COLUMN IF NOT EXISTS address TEXT;
ALTER TABLE IF EXISTS suppliers ADD COLUMN IF NOT EXISTS notes TEXT;
ALTER TABLE IF EXISTS suppliers ADD COLUMN IF NOT EXISTS is_active SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS suppliers ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE IF EXISTS suppliers ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE IF EXISTS departments ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS departments ADD COLUMN IF NOT EXISTS name_en VARCHAR(120);
ALTER TABLE IF EXISTS departments ADD COLUMN IF NOT EXISTS description TEXT;
ALTER TABLE IF EXISTS departments ADD COLUMN IF NOT EXISTS is_active SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS departments ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE IF EXISTS departments ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS department_id INTEGER;
ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS name_en VARCHAR(120);
ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS description TEXT;
ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS price DECIMAL(12,2) NOT NULL DEFAULT 0.00;
ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS is_fixed_price SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS duration_minutes INT NOT NULL DEFAULT 60;
ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS commission_percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00;
ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS is_active SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE IF EXISTS services ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS name_en VARCHAR(120);
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS description TEXT;
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS unit VARCHAR(20) NOT NULL DEFAULT 'piece';
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS current_stock DECIMAL(12,3) NOT NULL DEFAULT 0.000;
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS consumption_stock DECIMAL(12,3) NOT NULL DEFAULT 0.000;
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS min_stock DECIMAL(12,3) NOT NULL DEFAULT 0.000;
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS avg_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00;
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS selling_price DECIMAL(12,2) NOT NULL DEFAULT 0.00;
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS supplier_id INTEGER;
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS is_active SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE IF EXISTS products ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- =========================================================
-- 2. Missing operational tables
-- =========================================================
CREATE TABLE IF NOT EXISTS user_permissions (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    user_id INTEGER NOT NULL,
    module_key VARCHAR(50) NOT NULL,
    is_allowed SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS user_permission_audit (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    target_user_id INTEGER NOT NULL,
    changed_by_user_id INTEGER NOT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    allowed_modules_json TEXT,
    notes TEXT
);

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

-- =========================================================
-- 3. Report views
-- =========================================================
CREATE OR REPLACE VIEW customer_reports AS
SELECT
    c.tenant_id,
    c.id AS customer_id,
    c.name AS customer_name,
    c.phone AS customer_phone,
    c.customer_type,
    cc.id AS car_id,
    cc.plate_number,
    cc.car_name,
    cc.car_type,
    cc.car_model,
    COALESCE(SUM(i.total_amount), 0) AS total_spent,
    COALESCE(SUM(i.remaining_credit), 0) AS total_credit,
    COUNT(DISTINCT i.id) AS total_invoices,
    MAX(i.invoice_date) AS last_visit
FROM customers c
LEFT JOIN customer_cars cc ON cc.customer_id = c.id AND cc.tenant_id = c.tenant_id AND cc.is_active = 1
LEFT JOIN invoices i ON i.customer_id = c.id AND i.tenant_id = c.tenant_id
WHERE c.is_active = 1
GROUP BY c.tenant_id, c.id, c.name, c.phone, c.customer_type, cc.id, cc.plate_number, cc.car_name, cc.car_type, cc.car_model;

CREATE OR REPLACE VIEW customer_payment_tracking AS
SELECT
    c.tenant_id,
    c.id AS customer_id,
    c.name AS customer_name,
    c.phone,
    cc.plate_number,
    cc.car_name,
    cc.car_type,
    i.id AS invoice_id,
    i.invoice_number,
    i.invoice_date,
    i.total_amount,
    i.cash_paid,
    i.network_paid,
    i.credit_amount,
    i.remaining_credit,
    i.status,
    COALESCE(SUM(cp.amount), 0) AS total_payments,
    (i.total_amount - COALESCE(SUM(cp.amount), 0)) AS actual_remaining
FROM customers c
LEFT JOIN customer_cars cc ON cc.customer_id = c.id AND cc.tenant_id = c.tenant_id AND cc.is_active = 1
LEFT JOIN invoices i ON i.customer_id = c.id AND i.tenant_id = c.tenant_id
LEFT JOIN customer_payments cp ON cp.invoice_id = i.id AND cp.tenant_id = c.tenant_id
WHERE c.is_active = 1 AND i.id IS NOT NULL
GROUP BY c.tenant_id, c.id, c.name, c.phone, cc.plate_number, cc.car_name, cc.car_type, i.id, i.invoice_number, i.invoice_date, i.total_amount, i.cash_paid, i.network_paid, i.credit_amount, i.remaining_credit, i.status;

-- =========================================================
-- 4. Seed defaults
-- =========================================================
INSERT INTO tenants (id, name, slug, status)
SELECT 1, 'Default Institution', 'default', 'active'
WHERE NOT EXISTS (SELECT 1 FROM tenants WHERE id = 1);

INSERT INTO users (tenant_id, username, password, full_name, email, role)
SELECT 1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Default Institution Admin', 'admin@cardetailing.com', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin' AND tenant_id = 1);

INSERT INTO expense_categories (tenant_id, name, name_en, description)
SELECT 1, 'Rent', 'Rent', 'Monthly rent'
WHERE NOT EXISTS (SELECT 1 FROM expense_categories WHERE tenant_id = 1 AND name = 'Rent');

INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
SELECT 1, '1000', 'Cash', 'asset', 1
WHERE NOT EXISTS (SELECT 1 FROM accounts WHERE tenant_id = 1 AND account_code = '1000');

INSERT INTO services (tenant_id, name, name_en, description, price, is_fixed_price, duration_minutes, commission_percentage)
SELECT 1, 'Exterior Wash', 'Exterior Wash', 'Basic exterior wash', 50.00, 1, 30, 5.00
WHERE NOT EXISTS (SELECT 1 FROM services WHERE tenant_id = 1 AND name = 'Exterior Wash');

INSERT INTO suppliers (tenant_id, name, contact_person, phone, email, address, notes)
SELECT 1, 'ChemCo', 'Sales Team', '0512345678', 'info@chemco.com', 'Riyadh', 'Cleaning chemicals supplier'
WHERE NOT EXISTS (SELECT 1 FROM suppliers WHERE tenant_id = 1 AND name = 'ChemCo');

INSERT INTO products (tenant_id, name, name_en, description, unit, current_stock, min_stock, avg_cost, selling_price, supplier_id)
SELECT 1, 'Car Wax', 'Car Wax', 'Car wax product', 'piece', 50.000, 10.000, 45.00, 75.00, 1
WHERE NOT EXISTS (SELECT 1 FROM products WHERE tenant_id = 1 AND name = 'Car Wax');

INSERT INTO employees (tenant_id, name, national_id, phone, email, salary_type, base_salary, commission_percentage, hire_date, notes)
SELECT 1, 'Mohamed Ali', '1000000001', '0541234567', 'mohamed@email.com', 'mixed', 3000.00, 5.00, '2024-01-01', 'Default employee'
WHERE NOT EXISTS (SELECT 1 FROM employees WHERE tenant_id = 1 AND national_id = '1000000001');

INSERT INTO institution_settings (id, tenant_id, shop_name_ar, shop_name_en, address_ar, address_en, phone, email, commercial_register, tax_number, backup_schedule_enabled, backup_frequency, backup_time, backup_day_of_week, backup_day_of_month, backup_include_uploads, backup_retention_count, backup_alert_enabled, backup_alert_hours)
SELECT 1, 1, '', 'Car Detailing Shop', '', 'Car Detailing Shop', '', '', '', '', 0, 'daily', '02:00', 6, 1, 1, 10, 1, 30
WHERE NOT EXISTS (SELECT 1 FROM institution_settings WHERE tenant_id = 1);

-- =========================================================
-- 20. Accounting Periods (ط§ظ„ظ…ط­ط³ظ†ط©)
-- =========================================================
CREATE TABLE IF NOT EXISTS accounting_periods (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    fiscal_year INTEGER NOT NULL,
    period_type VARCHAR(20) NOT NULL DEFAULT 'monthly',
    period_value INTEGER NOT NULL DEFAULT 1,
    period_name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'open',
    closed_at TIMESTAMP,
    closed_by INTEGER,
    lock_reason TEXT,
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_tenant_period UNIQUE (tenant_id, fiscal_year, period_type, period_value)
);

ALTER TABLE IF EXISTS accounting_periods OWNER TO postgres;

CREATE INDEX IF NOT EXISTS idx_accounting_periods_tenant ON accounting_periods (tenant_id, fiscal_year);
CREATE INDEX IF NOT EXISTS idx_accounting_periods_status ON accounting_periods (tenant_id, status);

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name = 'journal_entries' AND column_name = 'period_id') THEN
        ALTER TABLE journal_entries ADD COLUMN period_id INTEGER;
    END IF;
END $$;

ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS fiscal_year_start_month INTEGER NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS period_type VARCHAR(20) NOT NULL DEFAULT 'monthly';
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS accounting_period_type VARCHAR(20) NOT NULL DEFAULT 'monthly';
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS allow_open_periods SMALLINT NOT NULL DEFAULT 0;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS require_period_closure SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE IF EXISTS institution_settings ADD COLUMN IF NOT EXISTS require_employee_for_invoice SMALLINT NOT NULL DEFAULT 0;

UPDATE institution_settings
SET accounting_period_type = COALESCE(NULLIF(TRIM(accounting_period_type), ''), 'monthly'),
    period_type = COALESCE(NULLIF(TRIM(period_type), ''), COALESCE(NULLIF(TRIM(accounting_period_type), ''), 'monthly')),
    fiscal_year_start_month = CASE
        WHEN fiscal_year_start_month BETWEEN 1 AND 12 THEN fiscal_year_start_month
        ELSE 1
    END,
    allow_open_periods = COALESCE(allow_open_periods, 0),
    require_period_closure = COALESCE(require_period_closure, 1);

ALTER TABLE IF EXISTS institution_settings DROP CONSTRAINT IF EXISTS chk_accounting_period_type;
ALTER TABLE IF EXISTS institution_settings ADD CONSTRAINT chk_accounting_period_type
CHECK (accounting_period_type IN ('monthly', 'quarterly', 'semi_annually', 'annually'));

ALTER TABLE IF EXISTS institution_settings DROP CONSTRAINT IF EXISTS chk_fiscal_year_start_month;
ALTER TABLE IF EXISTS institution_settings ADD CONSTRAINT chk_fiscal_year_start_month
CHECK (fiscal_year_start_month BETWEEN 1 AND 12);

-- =========================================================
-- 9. Annual Closing System (Super Admin)
-- =========================================================
-- ط¬ط¯ظˆظ„ ط¯ظپط¹ط§طھ ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ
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
    approved_by INTEGER,
    approved_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_annual_close_tenant_year ON annual_closing_batches (tenant_id, fiscal_year);

ALTER TABLE IF EXISTS annual_closing_batches ADD COLUMN IF NOT EXISTS approved_by INTEGER;
ALTER TABLE IF EXISTS annual_closing_batches ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP;

ALTER TABLE IF EXISTS annual_closing_batches OWNER TO postgres;

-- ط¬ط¯ظˆظ„ ط®ط·ظˆط§طھ ط§ظ„ط¥ظ‚ظپط§ظ„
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

ALTER TABLE IF EXISTS annual_closing_steps OWNER TO postgres;

-- ط¬ط¯ظˆظ„ ط§ظ„ظ‚ظپظ„ ط§ظ„ظ…ط­ط§ط³ط¨ظٹ ظ„ظ„ظپطھط±ط§طھ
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

ALTER TABLE IF EXISTS period_locks OWNER TO postgres;

-- ط¬ط¯ظˆظ„ ظ‚ظٹظˆط¯ ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„طھظ„ظ‚ط§ط¦ظٹط©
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

ALTER TABLE IF EXISTS annual_closing_entries OWNER TO postgres;

-- ط¬ط¯ظˆظ„ ط·ظ„ط¨ط§طھ ظپطھط­ ط§ظ„ظپطھط±ط© ط§ظ„ظ…ظ‚ظپظ„ط©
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

ALTER TABLE IF EXISTS period_unlock_requests OWNER TO postgres;

-- ط¥ط¶ط§ظپط© ط§ï؟½ï؟½طµظ„ط§ط­ظٹط§طھ ط§ظ„ط¬ط¯ظٹط¯ط©
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name = 'users' AND column_name = 'permissions') THEN
        ALTER TABLE users ADD COLUMN permissions JSONB;
    END IF;
END $$;

-- =========================================================
-- 10. Retained Earnings Account
-- =========================================================
INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
SELECT 1, '3000', 'حقوق الملكية', 'equity', 1
WHERE NOT EXISTS (SELECT 1 FROM accounts WHERE account_code = '3000' AND tenant_id = 1);

-- =========================================================
-- 11. Virtual/default tenant privilege sanitization
-- =========================================================
DO $$
DECLARE
    v_virtual_tenant_id INTEGER;
BEGIN
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'tenants') THEN
        SELECT id
        INTO v_virtual_tenant_id
        FROM tenants
        WHERE slug = 'default'
        ORDER BY id
        LIMIT 1;

        IF v_virtual_tenant_id IS NULL THEN
            SELECT id
            INTO v_virtual_tenant_id
            FROM tenants
            WHERE LOWER(name) IN (LOWER('Virtual Company'), LOWER('Default Institution'))
               OR id = 1
            ORDER BY CASE WHEN id = 1 THEN 0 ELSE 1 END, id
            LIMIT 1;
        END IF;
    END IF;

    IF v_virtual_tenant_id IS NULL THEN
        RAISE NOTICE 'Virtual tenant not found. Skipping privilege sanitization.';
        RETURN;
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'users') THEN
        UPDATE users
        SET role = 'admin'
        WHERE tenant_id = v_virtual_tenant_id
          AND role = 'super_admin';
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'user_permissions') THEN
        DELETE FROM user_permissions up
        USING users u
        WHERE up.user_id = u.id
          AND u.tenant_id = v_virtual_tenant_id
          AND (
              up.module_key ILIKE 'platform%'
              OR up.module_key ILIKE '%tenant%'
              OR up.module_key ILIKE '%annual%'
              OR up.module_key ILIKE '%closing%'
              OR up.module_key ILIKE '%period_lock%'
              OR up.module_key ILIKE '%unlock%'
              OR up.module_key IN (
                  'platform',
                  'platform_tenants',
                  'tenants',
                  'annual_closing',
                  'period_locks',
                  'period_unlock_requests'
              )
          );
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'remember_me_tokens') THEN
        DELETE FROM remember_me_tokens
        WHERE tenant_id = v_virtual_tenant_id
           OR user_id IN (SELECT id FROM users WHERE tenant_id = v_virtual_tenant_id);
    END IF;
END $$;

-- =========================================================
-- 12. Remove legacy superadmin user from default tenant
-- =========================================================
DO $$
DECLARE
    v_default_tenant_id INTEGER;
    v_user_ids INTEGER[];
BEGIN
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'tenants')
       AND EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'users') THEN
        SELECT id
        INTO v_default_tenant_id
        FROM tenants
        WHERE slug = 'default'
        ORDER BY id
        LIMIT 1;

        IF v_default_tenant_id IS NULL THEN
            SELECT id
            INTO v_default_tenant_id
            FROM tenants
            WHERE LOWER(name) IN (
                LOWER('Default Institution'),
                LOWER('Virtual Company'),
                LOWER('ط§ظ„ظ…ط¤ط³ط³ط© ط§ظ„ط§ظپطھط±ط§ط¶ظٹط©')
            )
               OR id = 1
            ORDER BY CASE WHEN id = 1 THEN 0 ELSE 1 END, id
            LIMIT 1;
        END IF;
    END IF;

    IF v_default_tenant_id IS NULL THEN
        RAISE NOTICE 'Default tenant not found. Skipping superadmin user removal.';
        RETURN;
    END IF;

    SELECT ARRAY(
        SELECT id
        FROM users
        WHERE tenant_id = v_default_tenant_id
          AND (username = 'superadmin' OR role = 'super_admin')
    )
    INTO v_user_ids;

    IF array_length(v_user_ids, 1) IS NULL THEN
        RETURN;
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'remember_me_tokens') THEN
        DELETE FROM remember_me_tokens WHERE user_id = ANY(v_user_ids);
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'user_permissions') THEN
        DELETE FROM user_permissions WHERE user_id = ANY(v_user_ids);
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'user_permission_audit') THEN
        DELETE FROM user_permission_audit
        WHERE target_user_id = ANY(v_user_ids)
           OR changed_by_user_id = ANY(v_user_ids);
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'activity_log') THEN
        DELETE FROM activity_log WHERE user_id = ANY(v_user_ids);
    END IF;

    DELETE FROM users WHERE id = ANY(v_user_ids);
END $$;

-- =========================================================
-- End of upgrade helper
-- =========================================================

-- =========================================================
-- 13. Post-Closing Tasks Tracking
-- =========================================================
CREATE TABLE IF NOT EXISTS post_closing_tasks (
    id BIGSERIAL PRIMARY KEY,
    batch_id INTEGER NOT NULL REFERENCES annual_closing_batches(id) ON DELETE CASCADE,
    task_key VARCHAR(50) NOT NULL,
    task_label VARCHAR(200) NOT NULL,
    is_required BOOLEAN DEFAULT true,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    completed_by INTEGER,
    completed_at TIMESTAMP,
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_batch_task UNIQUE (batch_id, task_key)
);

ALTER TABLE IF EXISTS post_closing_tasks OWNER TO postgres;

CREATE TABLE IF NOT EXISTS annual_closing_sample_reviews (
    id BIGSERIAL PRIMARY KEY,
    batch_id INTEGER NOT NULL REFERENCES annual_closing_batches(id) ON DELETE CASCADE,
    entry_line_id INTEGER NOT NULL,
    account_code VARCHAR(20),
    account_name VARCHAR(200),
    debit DECIMAL(15,2),
    credit DECIMAL(15,2),
    entry_date DATE,
    review_status VARCHAR(20) DEFAULT 'pending',
    reviewed_by INTEGER,
    reviewed_at TIMESTAMP,
    is_passed BOOLEAN,
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_batch_line_review UNIQUE (batch_id, entry_line_id)
);

ALTER TABLE IF EXISTS annual_closing_sample_reviews OWNER TO postgres;

-- =========================================================
-- 14. Annual Closing Final Approval
-- =========================================================
CREATE TABLE IF NOT EXISTS annual_closing_approvals (
    id BIGSERIAL PRIMARY KEY,
    batch_id INTEGER NOT NULL REFERENCES annual_closing_batches(id) ON DELETE CASCADE,
    approver_type VARCHAR(20) NOT NULL DEFAULT 'super_admin',
    approved_by INTEGER,
    super_admin_id INTEGER,
    approved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approval_notes TEXT,
    signature_hash VARCHAR(64),
    ip_address VARCHAR(45),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_batch_approval UNIQUE (batch_id, approver_type)
);

ALTER TABLE IF EXISTS annual_closing_approvals OWNER TO postgres;

CREATE INDEX IF NOT EXISTS idx_annual_closing_approvals_batch ON annual_closing_approvals (batch_id);
CREATE INDEX IF NOT EXISTS idx_annual_closing_approvals_super_admin ON annual_closing_approvals (super_admin_id);

-- =========================================================
-- 15. Add branch_id and cost_center_id columns to journal_entry_lines
-- =========================================================
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name = 'journal_entry_lines' AND column_name = 'cost_center_id') THEN
        ALTER TABLE journal_entry_lines ADD COLUMN cost_center_id INTEGER;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name = 'journal_entry_lines' AND column_name = 'branch_id') THEN
        ALTER TABLE journal_entry_lines ADD COLUMN branch_id INTEGER;
    END IF;
END $$;

-- Create indexes for the new columns
CREATE INDEX IF NOT EXISTS idx_journal_entry_lines_cost_center ON journal_entry_lines (cost_center_id);
CREATE INDEX IF NOT EXISTS idx_journal_entry_lines_branch ON journal_entry_lines (branch_id);

