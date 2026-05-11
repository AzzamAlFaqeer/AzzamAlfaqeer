-- =========================================================
-- Migration: 012_create_accounting_periods_table
-- Create accounting_periods table for the periods management UI
-- =========================================================

SET search_path TO public;

CREATE TABLE IF NOT EXISTS accounting_periods (
    id SERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    fiscal_year INTEGER NOT NULL,
    period_name VARCHAR(50) NOT NULL,
    period_type VARCHAR(20) NOT NULL DEFAULT 'monthly', -- monthly, quarterly, yearly
    period_value INTEGER NOT NULL, -- 1-12 for monthly, 1-4 for quarterly
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'open', -- open, closed
    closed_at TIMESTAMP,
    closed_by INTEGER,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    -- Ensuring unique periods per tenant/year/type/value
    CONSTRAINT unique_tenant_period UNIQUE (tenant_id, fiscal_year, period_type, period_value)
);

-- Indexing for performance
CREATE INDEX IF NOT EXISTS idx_accounting_periods_tenant_year ON accounting_periods (tenant_id, fiscal_year);
CREATE INDEX IF NOT EXISTS idx_accounting_periods_dates ON accounting_periods (start_date, end_date);

-- =========================================================
-- End of migration
-- =========================================================
