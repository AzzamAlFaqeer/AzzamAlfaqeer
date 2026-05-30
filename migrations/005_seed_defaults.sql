-- Seed defaults derived from the historical pre-merge schema update flow (now consolidated into config/database.sql)

SET search_path TO public;

INSERT INTO tenants (id, name, slug, status)
SELECT 1, 'Default Institution', 'default', 'active'
WHERE NOT EXISTS (SELECT 1 FROM tenants WHERE id = 1);

INSERT INTO users (tenant_id, username, password, full_name, email, role)
SELECT 1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Default Institution Admin', 'admin@cardetailing.com', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin' AND tenant_id = 1);

INSERT INTO expense_categories (tenant_id, name, name_en, description)
SELECT 1, 'Rent', 'Rent', 'Monthly rent'
WHERE NOT EXISTS (SELECT 1 FROM expense_categories WHERE tenant_id = 1 AND name = 'Rent');

INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
SELECT 1, '1000', 'Cash', 'asset', 1
WHERE NOT EXISTS (SELECT 1 FROM accounts WHERE tenant_id = 1 AND account_code = '1000');

INSERT INTO services (tenant_id, name, name_en, description, price, is_fixed_price, duration_minutes, commission_percentage)
SELECT 1, 'Exterior Wash', 'Exterior Wash', 'Basic exterior wash', 50.00, 1, 30, 5.00
WHERE NOT EXISTS (SELECT 1 FROM services WHERE tenant_id = 1 AND name = 'Exterior Wash');

INSERT INTO suppliers (tenant_id, name, contact_person, phone, email, address, notes)
SELECT 1, 'ChemCo', 'Sales Team', '0512345678', 'info@chemco.com', 'Riyadh', 'Cleaning chemicals supplier'
WHERE NOT EXISTS (SELECT 1 FROM suppliers WHERE tenant_id = 1 AND name = 'ChemCo');

INSERT INTO products (tenant_id, name, name_en, description, unit, current_stock, min_stock, avg_cost, selling_price, supplier_id)
SELECT 1, 'Car Wax', 'Car Wax', 'Car wax product', 'piece', 50.000, 10.000, 45.00, 75.00, 1
WHERE NOT EXISTS (SELECT 1 FROM products WHERE tenant_id = 1 AND name = 'Car Wax');

INSERT INTO employees (tenant_id, name, national_id, phone, email, salary_type, base_salary, commission_percentage, hire_date, notes)
SELECT 1, 'Mohamed Ali', '1000000001', '0541234567', 'mohamed@email.com', 'mixed', 3000.00, 5.00, '2024-01-01', 'Default employee'
WHERE NOT EXISTS (SELECT 1 FROM employees WHERE tenant_id = 1 AND national_id = '1000000001');

INSERT INTO institution_settings (id, tenant_id, shop_name_ar, shop_name_en, address_ar, address_en, phone, email, commercial_register, tax_number, backup_schedule_enabled, backup_frequency, backup_time, backup_day_of_week, backup_day_of_month, backup_include_uploads, backup_retention_count, backup_alert_enabled, backup_alert_hours)
SELECT 1, 1, '', 'Car Detailing Shop', '', 'Car Detailing Shop', '', '', '', '', 0, 'daily', '02:00', 6, 1, 1, 10, 1, 30
WHERE NOT EXISTS (SELECT 1 FROM institution_settings WHERE tenant_id = 1);
