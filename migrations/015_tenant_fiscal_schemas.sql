-- =========================================================
-- Migration: 015_tenant_fiscal_schemas
-- Registry for fiscal-year schema partitioning per tenant
-- =========================================================

SET search_path TO public;

CREATE TABLE IF NOT EXISTS tenant_fiscal_schemas (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL,
    fiscal_year INTEGER NOT NULL,
    schema_name VARCHAR(80) NOT NULL,
    source_schema VARCHAR(80) NOT NULL DEFAULT 'public',
    status VARCHAR(20) NOT NULL DEFAULT 'ready',
    is_active BOOLEAN NOT NULL DEFAULT false,
    closing_batch_id BIGINT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    activated_at TIMESTAMP NULL,
    CONSTRAINT uq_tenant_fiscal_schemas_tenant_year UNIQUE (tenant_id, fiscal_year),
    CONSTRAINT uq_tenant_fiscal_schemas_name UNIQUE (schema_name),
    CONSTRAINT chk_tenant_fiscal_schemas_status CHECK (status IN ('ready', 'archived', 'failed'))
);

CREATE INDEX IF NOT EXISTS idx_tenant_fiscal_schemas_active
    ON tenant_fiscal_schemas (tenant_id, fiscal_year, is_active, status);

-- =========================================================
-- End of migration
-- =========================================================
