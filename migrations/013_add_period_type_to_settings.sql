-- =========================================================
-- Migration: 013_add_period_type_to_settings
-- Add accounting_period_type to institution_settings
-- =========================================================

SET search_path TO public;

ALTER TABLE institution_settings 
ADD COLUMN IF NOT EXISTS accounting_period_type VARCHAR(20) NOT NULL DEFAULT 'monthly';

-- Ensure it only accepts specific values
-- Note: PostgreSQL check constraints on existing columns need caution, but for a new column with default it's fine.
ALTER TABLE institution_settings 
DROP CONSTRAINT IF EXISTS chk_accounting_period_type;

ALTER TABLE institution_settings 
ADD CONSTRAINT chk_accounting_period_type 
CHECK (accounting_period_type IN ('monthly', 'quarterly', 'semi_annually', 'annually'));

-- =========================================================
-- End of migration
-- =========================================================
