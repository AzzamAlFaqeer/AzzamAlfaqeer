-- =========================================================
-- PostgreSQL encoding cleanup placeholder
-- =========================================================
-- PostgreSQL stores text in Unicode and does not support the
-- MySQL character-set conversion statements that used to live
-- here. Keep this file as a harmless note so nobody accidentally
-- runs a MySQL-only encoding script against the PostgreSQL DB.
-- =========================================================

DO $$
BEGIN
    RAISE NOTICE 'Encoding conversion is not required for PostgreSQL. No action taken.';
END $$;
