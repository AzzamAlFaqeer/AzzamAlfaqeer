-- Migration: 018_add_currency_settings
-- Adds currency code and symbol columns to institution_settings
-- to support configurable currency display across the system.

DO $$
DECLARE
    rec RECORD;
BEGIN
    FOR rec IN
        SELECT schema_name
        FROM (
            SELECT 'public' AS schema_name
            UNION
            SELECT table_schema
            FROM information_schema.tables
            WHERE table_name = 'institution_settings'
              AND table_schema LIKE 'fy\_%' ESCAPE '\'
        ) s
    LOOP
        EXECUTE format(
            'ALTER TABLE IF EXISTS %I.institution_settings
                ADD COLUMN IF NOT EXISTS currency_code VARCHAR(3) NOT NULL DEFAULT ''SAR'',
                ADD COLUMN IF NOT EXISTS currency_symbol VARCHAR(10) NOT NULL DEFAULT ''ر.س''',
            rec.schema_name
        );
    END LOOP;
END $$;
