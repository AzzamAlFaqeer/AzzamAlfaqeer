-- Minimal synthetic data so the test suite has a tenant and an admin user.
-- All values are fake. The password column holds a placeholder, not a usable hash.
INSERT INTO tenants (id, name, slug, status)
VALUES (1, 'Demo Car Center', 'demo', 'active')
ON CONFLICT (id) DO NOTHING;

INSERT INTO users (id, tenant_id, username, password, full_name, email, role, is_active)
VALUES (1, 1, 'ci_admin', 'not-a-real-hash', 'CI Admin', 'ci-admin@example.invalid', 'admin', 1)
ON CONFLICT (id) DO NOTHING;

-- Active rows the integration tests look for. All synthetic.
INSERT INTO customers (id, tenant_id, name, phone, customer_type)
VALUES (1, 1, 'Demo Customer', '0500000000', 'regular')
ON CONFLICT (id) DO NOTHING;

INSERT INTO services (id, tenant_id, name, price)
VALUES (1, 1, 'Demo Wash', 50)
ON CONFLICT (id) DO NOTHING;

INSERT INTO products (id, tenant_id, name, unit, current_stock, min_stock, avg_cost, selling_price)
VALUES (1, 1, 'Demo Polish', 'pcs', 10, 2, 20, 35)
ON CONFLICT (id) DO NOTHING;
