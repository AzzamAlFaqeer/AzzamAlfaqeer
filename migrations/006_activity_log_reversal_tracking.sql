DO $$
BEGIN
    IF to_regclass('activity_log') IS NOT NULL THEN
        ALTER TABLE activity_log
            ADD COLUMN IF NOT EXISTS related_entity_type VARCHAR(120),
            ADD COLUMN IF NOT EXISTS related_entity_id BIGINT,
            ADD COLUMN IF NOT EXISTS reversal_reason TEXT;
    ELSIF to_regclass('activity_logs') IS NOT NULL THEN
        ALTER TABLE activity_logs
            ADD COLUMN IF NOT EXISTS related_entity_type VARCHAR(120),
            ADD COLUMN IF NOT EXISTS related_entity_id BIGINT,
            ADD COLUMN IF NOT EXISTS reversal_reason TEXT;
    END IF;
END $$;
