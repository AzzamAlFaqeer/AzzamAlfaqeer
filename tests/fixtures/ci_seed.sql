-- Minimal synthetic data so the test suite has a tenant and an admin user.
-- All values are fake. The password column holds a placeholder, not a usable hash.
INSERT INTO tenants (id, name, slug, status)
VALUES (1, 'Demo Car Center', 'demo', 'active')
ON CONFLICT (id) DO NOTHING;

INSERT INTO users (id, tenant_id, username, password, full_name, email, role, is_active)
VALUES (1, 1, 'ci_admin', 'not-a-real-hash', 'CI Admin', 'ci-admin@example.invalid', 'admin', 1)
ON CONFLICT (id) DO NOTHING;
