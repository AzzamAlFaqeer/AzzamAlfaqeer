-- Migration: 016_add_require_employee_for_invoice_setting
-- Adds institution-level toggle for requiring employee selection on invoice save.

ALTER TABLE IF EXISTS institution_settings
    ADD COLUMN IF NOT EXISTS require_employee_for_invoice SMALLINT NOT NULL DEFAULT 0;

