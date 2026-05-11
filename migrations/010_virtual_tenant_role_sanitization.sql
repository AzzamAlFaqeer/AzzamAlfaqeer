-- =========================================================
-- Migration: 010_virtual_tenant_role_sanitization
-- Purpose:
--   Ensure the default/virtual tenant behaves as a regular tenant
--   and cannot keep accidental super-admin style privileges.
-- =========================================================

SET search_path TO public;

DO $$
DECLARE
    v_virtual_tenant_id INTEGER;
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'tenants') THEN
        RAISE NOTICE 'tenants table does not exist. Skipping virtual tenant sanitization.';
        RETURN;
    END IF;

    SELECT id
    INTO v_virtual_tenant_id
    FROM tenants
    WHERE slug = 'default'
    ORDER BY id
    LIMIT 1;

    IF v_virtual_tenant_id IS NULL THEN
        SELECT id
        INTO v_virtual_tenant_id
        FROM tenants
        WHERE LOWER(name) IN (LOWER('Virtual Company'), LOWER('Default Institution'))
           OR id = 1
        ORDER BY CASE WHEN id = 1 THEN 0 ELSE 1 END, id
        LIMIT 1;
    END IF;

    IF v_virtual_tenant_id IS NULL THEN
        RAISE NOTICE 'Virtual tenant not found. No privilege cleanup performed.';
        RETURN;
    END IF;

    -- Demote accidental super-admin users inside the virtual/default tenant.
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'users') THEN
        UPDATE users
        SET role = 'admin'
        WHERE tenant_id = v_virtual_tenant_id
          AND role = 'super_admin';
    END IF;

    -- Remove high-privilege module grants if they exist.
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'user_permissions') THEN
        DELETE FROM user_permissions up
        USING users u
        WHERE up.user_id = u.id
          AND u.tenant_id = v_virtual_tenant_id
          AND (
              up.module_key ILIKE 'platform%'
              OR up.module_key ILIKE '%tenant%'
              OR up.module_key ILIKE '%annual%'
              OR up.module_key ILIKE '%closing%'
              OR up.module_key ILIKE '%period_lock%'
              OR up.module_key ILIKE '%unlock%'
              OR up.module_key IN (
                  'platform',
                  'platform_tenants',
                  'tenants',
                  'annual_closing',
                  'period_locks',
                  'period_unlock_requests'
              )
          );
    END IF;

    -- Clear remember-me cookies for this tenant/users to force re-auth.
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'remember_me_tokens') THEN
        DELETE FROM remember_me_tokens
        WHERE tenant_id = v_virtual_tenant_id
           OR user_id IN (SELECT id FROM users WHERE tenant_id = v_virtual_tenant_id);
    END IF;
END $$;

-- =========================================================
-- End migration
-- =========================================================
