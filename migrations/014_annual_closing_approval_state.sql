-- =========================================================
-- Migration: 014_annual_closing_approval_state
-- Adds final approval state fields to annual_closing_batches
-- =========================================================

SET search_path TO public;

ALTER TABLE IF EXISTS annual_closing_batches
ADD COLUMN IF NOT EXISTS approved_by INTEGER;

ALTER TABLE IF EXISTS annual_closing_batches
ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP;

-- =========================================================
-- End of migration
-- =========================================================
