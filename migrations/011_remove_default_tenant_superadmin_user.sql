-- =========================================================
-- Migration: 011_remove_default_tenant_superadmin_user
-- Purpose:
--   Permanently remove the legacy superadmin user from the
--   default (virtual) tenant in users table.
--   NOTE: This does NOT touch super_admins table.
-- =========================================================

SET search_path TO public;

DO $$
DECLARE
    v_default_tenant_id INTEGER;
    v_user_ids INTEGER[];
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = current_schema()
          AND table_name = 'tenants'
    ) OR NOT EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = current_schema()
          AND table_name = 'users'
    ) THEN
        RAISE NOTICE 'Required tables not found. Skipping removal.';
        RETURN;
    END IF;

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
            LOWER('المؤسسة الافتراضية')
        )
           OR id = 1
        ORDER BY CASE WHEN id = 1 THEN 0 ELSE 1 END, id
        LIMIT 1;
    END IF;

    IF v_default_tenant_id IS NULL THEN
        RAISE NOTICE 'Default tenant not found. Skipping removal.';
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
        RAISE NOTICE 'No default-tenant superadmin user found.';
        RETURN;
    END IF;

    IF EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = current_schema()
          AND table_name = 'remember_me_tokens'
    ) THEN
        DELETE FROM remember_me_tokens WHERE user_id = ANY(v_user_ids);
    END IF;

    IF EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = current_schema()
          AND table_name = 'user_permissions'
    ) THEN
        DELETE FROM user_permissions WHERE user_id = ANY(v_user_ids);
    END IF;

    IF EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = current_schema()
          AND table_name = 'user_permission_audit'
    ) THEN
        DELETE FROM user_permission_audit
        WHERE target_user_id = ANY(v_user_ids)
           OR changed_by_user_id = ANY(v_user_ids);
    END IF;

    IF EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = current_schema()
          AND table_name = 'activity_log'
    ) THEN
        DELETE FROM activity_log WHERE user_id = ANY(v_user_ids);
    END IF;

    DELETE FROM users WHERE id = ANY(v_user_ids);
END $$;

-- =========================================================
-- End migration
-- =========================================================
