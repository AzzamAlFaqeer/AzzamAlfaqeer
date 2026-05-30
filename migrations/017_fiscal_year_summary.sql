-- Migration: Fiscal Year Summary table
-- Stores closed fiscal year data for browsing past years

CREATE TABLE IF NOT EXISTS fiscal_year_summary (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    fiscal_year INTEGER NOT NULL,
    batch_id BIGINT,
    status VARCHAR(20) NOT NULL DEFAULT 'completed',
    total_revenue DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_expenses DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    net_profit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_assets DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_liabilities DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_equity DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    opening_total_debit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    opening_total_credit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    journal_total_debit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    journal_total_credit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    revenue_accounts_count INTEGER NOT NULL DEFAULT 0,
    expense_accounts_count INTEGER NOT NULL DEFAULT 0,
    balance_sheet_accounts_count INTEGER NOT NULL DEFAULT 0,
    journal_entries_count INTEGER NOT NULL DEFAULT 0,
    cash_balance DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    customers_receivable DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    suppliers_payable DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    schema_name VARCHAR(80),
    pdf_report_path VARCHAR(500),
    closed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    closed_by INTEGER,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_tenant_fiscal_year UNIQUE (tenant_id, fiscal_year)
);

CREATE INDEX IF NOT EXISTS idx_fiscal_year_summary_tenant ON fiscal_year_summary (tenant_id, fiscal_year);
