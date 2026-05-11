-- =========================================================
-- Car Detailing & Polishing Shop Management System
-- PostgreSQL Database Schema For Fresh Installation
-- WARNING: This file is intended for a fresh PostgreSQL database.
-- Database: car_detailing_db
-- =========================================================

DROP SCHEMA IF EXISTS public CASCADE;
CREATE SCHEMA public;
SET search_path TO public;

-- =========================================================
-- 1. Tenants
-- =========================================================
CREATE TABLE tenants (
    id BIGSERIAL NOT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_tenants_slug UNIQUE (slug)
);

-- =========================================================
-- 2. Users
-- =========================================================
CREATE TABLE users (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    employee_id INTEGER DEFAULT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'employee',
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_users_tenant_username UNIQUE (tenant_id, username),
    CONSTRAINT uq_users_tenant_email UNIQUE (tenant_id, email)
);

-- =========================================================
-- 2A. Remember Me Tokens
-- =========================================================
CREATE TABLE remember_me_tokens (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    user_id BIGINT NOT NULL,
    selector VARCHAR(32) NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at TIMESTAMP NULL,
    user_agent TEXT NULL,
    ip_address VARCHAR(45) NULL,
    CONSTRAINT pk_remember_me_tokens PRIMARY KEY (id),
    CONSTRAINT uq_remember_me_tokens_selector UNIQUE (selector),
    CONSTRAINT fk_remember_me_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

-- =========================================================
-- 3. Institution Settings
-- =========================================================
CREATE TABLE institution_settings (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    shop_name_ar VARCHAR(150) NOT NULL DEFAULT '',
    shop_name_en VARCHAR(150) NOT NULL DEFAULT '',
    address_ar TEXT DEFAULT NULL,
    address_en TEXT DEFAULT NULL,
    logo_path VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    commercial_register VARCHAR(80) DEFAULT NULL,
    tax_number VARCHAR(80) DEFAULT NULL,
    period_type VARCHAR(20) NOT NULL DEFAULT 'monthly',
    accounting_period_type VARCHAR(20) NOT NULL DEFAULT 'monthly',
    fiscal_year_start_month INTEGER NOT NULL DEFAULT 1,
    allow_open_periods SMALLINT NOT NULL DEFAULT 0,
    require_period_closure SMALLINT NOT NULL DEFAULT 1,
    require_employee_for_invoice SMALLINT NOT NULL DEFAULT 0,
    backup_schedule_enabled SMALLINT NOT NULL DEFAULT 0,
    backup_frequency VARCHAR(16) NOT NULL DEFAULT 'daily',
    backup_time CHAR(5) NOT NULL DEFAULT '02:00',
    backup_day_of_week SMALLINT NOT NULL DEFAULT 6,
    backup_day_of_month SMALLINT NOT NULL DEFAULT 1,
    backup_include_uploads SMALLINT NOT NULL DEFAULT 1,
    backup_retention_count INTEGER NOT NULL DEFAULT 10,
    backup_alert_enabled SMALLINT NOT NULL DEFAULT 1,
    backup_alert_hours INTEGER NOT NULL DEFAULT 30,
    last_backup_at TIMESTAMP DEFAULT NULL,
    last_backup_status VARCHAR(30) DEFAULT NULL,
    last_backup_message VARCHAR(255) DEFAULT NULL,
    updated_by INTEGER DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_institution_settings_tenant UNIQUE (tenant_id),
    CONSTRAINT fk_institution_settings_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_institution_settings_updated_by FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_institution_settings_backup_frequency CHECK (backup_frequency IN ('daily', 'weekly', 'monthly')),
    CONSTRAINT chk_institution_settings_period_type CHECK (period_type IN ('monthly', 'quarterly', 'semi_annually', 'annually')),
    CONSTRAINT chk_institution_settings_accounting_period_type CHECK (accounting_period_type IN ('monthly', 'quarterly', 'semi_annually', 'annually')),
    CONSTRAINT chk_institution_settings_fiscal_start_month CHECK (fiscal_year_start_month BETWEEN 1 AND 12)
);

-- =========================================================
-- 4. Customers
-- =========================================================
CREATE TABLE customers (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    name VARCHAR(120) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    alt_phone VARCHAR(20) DEFAULT NULL,
    customer_type VARCHAR(50) NOT NULL DEFAULT 'regular',
    address TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    total_credit DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
);

-- =========================================================
-- 5. Customer Cars
-- =========================================================
CREATE TABLE customer_cars (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    customer_id INTEGER NOT NULL,
    plate_number VARCHAR(20) NOT NULL,
    car_name VARCHAR(80) DEFAULT NULL,
    car_type VARCHAR(80) NOT NULL,
    car_model VARCHAR(80) DEFAULT NULL,
    car_color VARCHAR(30) DEFAULT NULL,
    year VARCHAR(10) DEFAULT NULL,
    vin VARCHAR(50) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_customer_cars_customer
        FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
);

-- =========================================================
-- 6. Employees
-- =========================================================
CREATE TABLE employees (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    name VARCHAR(120) NOT NULL,
    national_id VARCHAR(30) DEFAULT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    salary_type VARCHAR(50) NOT NULL DEFAULT 'fixed',
    base_salary DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    commission_percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    hire_date DATE DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_employees_tenant_national_id UNIQUE (tenant_id, national_id),
    CONSTRAINT fk_employees_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
);

-- =========================================================
-- 7. Suppliers
-- =========================================================
CREATE TABLE suppliers (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    name VARCHAR(120) NOT NULL,
    contact_person VARCHAR(120) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_suppliers_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
);

-- =========================================================
-- 8. Departments
-- =========================================================
CREATE TABLE departments (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    name VARCHAR(120) NOT NULL,
    name_en VARCHAR(120) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
);

-- =========================================================
-- 7. Services
-- =========================================================
CREATE TABLE services (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    department_id INTEGER DEFAULT NULL,
    name VARCHAR(120) NOT NULL,
    name_en VARCHAR(120) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    is_fixed_price SMALLINT NOT NULL DEFAULT 1,
    duration_minutes INT NOT NULL DEFAULT 60,
    commission_percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_services_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_services_department FOREIGN KEY (department_id) REFERENCES departments (id) ON DELETE SET NULL
);

-- =========================================================
-- 7. Products
-- =========================================================
CREATE TABLE products (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    name VARCHAR(120) NOT NULL,
    name_en VARCHAR(120) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    unit VARCHAR(20) NOT NULL DEFAULT 'piece',
    current_stock DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    consumption_stock DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    min_stock DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    avg_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    selling_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    supplier_id INTEGER DEFAULT NULL,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_products_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers (id) ON DELETE SET NULL
);

-- =========================================================
-- 8. Expense Categories
-- =========================================================
CREATE TABLE expense_categories (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    name VARCHAR(120) NOT NULL,
    name_en VARCHAR(120) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_expense_categories_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
);

-- =========================================================
-- 9. Accounts (Chart of Accounts)
-- =========================================================
CREATE TABLE accounts (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    account_code VARCHAR(20) NOT NULL,
    account_name VARCHAR(120) NOT NULL,
    account_type VARCHAR(50) NOT NULL,
    is_system SMALLINT NOT NULL DEFAULT 1,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_accounts_tenant_code UNIQUE (tenant_id, account_code),
    CONSTRAINT fk_accounts_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
);

-- =========================================================
-- 10. Invoices
-- =========================================================
CREATE TABLE invoices (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    invoice_number VARCHAR(30) NOT NULL,
    customer_id INTEGER NOT NULL,
    customer_car_id INTEGER DEFAULT NULL,
    employee_id INTEGER DEFAULT NULL,
    invoice_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    cash_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    network_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    credit_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    remaining_credit DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status VARCHAR(50) NOT NULL DEFAULT 'unpaid',
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_invoices_tenant_number UNIQUE (tenant_id, invoice_number),
    CONSTRAINT fk_invoices_customer
        FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE,
    CONSTRAINT fk_invoices_car
        FOREIGN KEY (customer_car_id) REFERENCES customer_cars (id) ON DELETE SET NULL,
    CONSTRAINT fk_invoices_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE SET NULL,
    CONSTRAINT fk_invoices_created_by
        FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_invoices_voided_by
        FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

-- =========================================================
-- 11. Invoice Items
-- =========================================================
CREATE TABLE invoice_items (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    invoice_id INTEGER NOT NULL,
    item_type VARCHAR(50) NOT NULL,
    item_id INTEGER DEFAULT NULL,
    item_name VARCHAR(120) NOT NULL,
    car_plate VARCHAR(20) DEFAULT NULL,
    quantity DECIMAL(12,3) NOT NULL DEFAULT 1.000,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    service_price DECIMAL(12,2) DEFAULT NULL,
    total_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    product_used DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_invoice_items_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_invoice_items_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE
);

-- =========================================================
-- 12. Stock Movements
-- =========================================================
CREATE TABLE stock_movements (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    product_id INTEGER NOT NULL,
    movement_type VARCHAR(50) NOT NULL,
    quantity DECIMAL(12,3) NOT NULL,
    unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    reference_type VARCHAR(50) DEFAULT NULL,
    reference_id INTEGER DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_stock_movements_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_stock_movements_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
    CONSTRAINT fk_stock_movements_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE
);

-- =========================================================
-- 12A. Inventory Issue Orders
-- =========================================================
CREATE TABLE inventory_issues (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    issue_number VARCHAR(30) NOT NULL,
    issue_date DATE NOT NULL,
    notes TEXT DEFAULT NULL,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_inventory_issues_tenant_number UNIQUE (tenant_id, issue_number),
    CONSTRAINT fk_inventory_issues_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_inventory_issues_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE
);

CREATE TABLE inventory_issue_items (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    issue_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantity DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    notes TEXT DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_inventory_issue_items_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_inventory_issue_items_issue FOREIGN KEY (issue_id) REFERENCES inventory_issues (id) ON DELETE CASCADE,
    CONSTRAINT fk_inventory_issue_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
);

-- =========================================================
-- 13. Customer Payments
-- =========================================================
CREATE TABLE customer_payments (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    invoice_id INTEGER NOT NULL,
    customer_id INTEGER NOT NULL,
    general_receipt_voucher_id INTEGER DEFAULT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    payment_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes TEXT DEFAULT NULL,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    received_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_customer_payments_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_customer_payments_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE,
    CONSTRAINT fk_customer_payments_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE,
    CONSTRAINT fk_customer_payments_received_by FOREIGN KEY (received_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_customer_payments_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

-- =========================================================
-- 14. Receipt Vouchers
-- =========================================================
CREATE TABLE receipt_vouchers (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    receipt_number VARCHAR(30) NOT NULL,
    customer_id INTEGER NOT NULL,
    invoice_id INTEGER DEFAULT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    receipt_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes TEXT DEFAULT NULL,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    received_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_receipt_vouchers_tenant_number UNIQUE (tenant_id, receipt_number),
    CONSTRAINT fk_receipt_vouchers_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_receipt_vouchers_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE,
    CONSTRAINT fk_receipt_vouchers_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE SET NULL,
    CONSTRAINT fk_receipt_vouchers_received_by FOREIGN KEY (received_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_receipt_vouchers_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

-- =========================================================
-- 15. Purchases
-- =========================================================
CREATE TABLE purchases (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    purchase_number VARCHAR(30) NOT NULL,
    paper_invoice_number VARCHAR(80) DEFAULT NULL,
    paper_invoice_pdf VARCHAR(255) DEFAULT NULL,
    supplier_id INTEGER DEFAULT NULL,
    purchase_date DATE NOT NULL,
    received_date DATE DEFAULT NULL,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    cash_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    network_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    remaining_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_purchases_tenant_number UNIQUE (tenant_id, purchase_number),
    CONSTRAINT fk_purchases_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_purchases_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers (id) ON DELETE SET NULL,
    CONSTRAINT fk_purchases_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_purchases_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

-- =========================================================
-- 16. Purchase Items
-- =========================================================
CREATE TABLE purchase_items (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    purchase_id INTEGER NOT NULL,
    product_id INTEGER DEFAULT NULL,
    item_name VARCHAR(120) NOT NULL,
    quantity DECIMAL(12,3) NOT NULL DEFAULT 1.000,
    unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    last_purchase_price DECIMAL(12,2) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_purchase_items_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_purchase_items_purchase FOREIGN KEY (purchase_id) REFERENCES purchases (id) ON DELETE CASCADE,
    CONSTRAINT fk_purchase_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
);

-- =========================================================
-- 17. Supplier Payments
-- =========================================================
CREATE TABLE supplier_payments (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    payment_number VARCHAR(30) NOT NULL,
    supplier_id INTEGER NOT NULL,
    purchase_id INTEGER NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    payment_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes TEXT DEFAULT NULL,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    paid_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_supplier_payments_tenant_number UNIQUE (tenant_id, payment_number),
    CONSTRAINT fk_supplier_payments_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_supplier_payments_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers (id) ON DELETE CASCADE,
    CONSTRAINT fk_supplier_payments_purchase FOREIGN KEY (purchase_id) REFERENCES purchases (id) ON DELETE CASCADE,
    CONSTRAINT fk_supplier_payments_paid_by FOREIGN KEY (paid_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_supplier_payments_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

-- =========================================================
-- 18. Payment Vouchers
-- =========================================================
CREATE TABLE payment_vouchers (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    voucher_number VARCHAR(30) NOT NULL,
    supplier_id INTEGER NOT NULL,
    purchase_id INTEGER NOT NULL,
    supplier_payment_id INTEGER NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    voucher_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes TEXT DEFAULT NULL,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    paid_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_payment_vouchers_tenant_number UNIQUE (tenant_id, voucher_number),
    CONSTRAINT fk_payment_vouchers_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_payment_vouchers_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers (id) ON DELETE CASCADE,
    CONSTRAINT fk_payment_vouchers_purchase FOREIGN KEY (purchase_id) REFERENCES purchases (id) ON DELETE CASCADE,
    CONSTRAINT fk_payment_vouchers_supplier_payment FOREIGN KEY (supplier_payment_id) REFERENCES supplier_payments (id) ON DELETE CASCADE,
    CONSTRAINT fk_payment_vouchers_paid_by FOREIGN KEY (paid_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_payment_vouchers_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

-- =========================================================
-- 19. Expenses
-- =========================================================
CREATE TABLE expenses (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    category_id INTEGER NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    expense_date DATE NOT NULL,
    description TEXT DEFAULT NULL,
    reference_number VARCHAR(50) DEFAULT NULL,
    paid_by INTEGER NOT NULL,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_expenses_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_expenses_category FOREIGN KEY (category_id) REFERENCES expense_categories (id) ON DELETE CASCADE,
    CONSTRAINT fk_expenses_paid_by FOREIGN KEY (paid_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_expenses_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_expenses_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

CREATE TABLE general_receipt_vouchers (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    receipt_number VARCHAR(30) NOT NULL,
    receipt_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    account_id INTEGER NOT NULL,
    received_from_name VARCHAR(120) NOT NULL,
    reference_number VARCHAR(80) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    journal_entry_id INTEGER DEFAULT NULL,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    received_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_general_receipt_vouchers_tenant_number UNIQUE (tenant_id, receipt_number),
    CONSTRAINT fk_general_receipt_vouchers_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_general_receipt_vouchers_account FOREIGN KEY (account_id) REFERENCES accounts (id) ON DELETE RESTRICT,
    CONSTRAINT fk_general_receipt_vouchers_received_by FOREIGN KEY (received_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_general_receipt_vouchers_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

CREATE TABLE general_payment_vouchers (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    voucher_number VARCHAR(30) NOT NULL,
    payment_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    account_id INTEGER NOT NULL,
    paid_to_name VARCHAR(120) NOT NULL,
    reference_number VARCHAR(80) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    journal_entry_id INTEGER DEFAULT NULL,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    paid_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_general_payment_vouchers_tenant_number UNIQUE (tenant_id, voucher_number),
    CONSTRAINT fk_general_payment_vouchers_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_general_payment_vouchers_account FOREIGN KEY (account_id) REFERENCES accounts (id) ON DELETE RESTRICT,
    CONSTRAINT fk_general_payment_vouchers_paid_by FOREIGN KEY (paid_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_general_payment_vouchers_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

ALTER TABLE users
    ADD CONSTRAINT fk_users_tenant
    FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE;

ALTER TABLE customers
    ADD CONSTRAINT fk_customers_tenant
    FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE;

ALTER TABLE customer_cars
    ADD CONSTRAINT fk_customer_cars_tenant
    FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE;

ALTER TABLE invoices
    ADD CONSTRAINT fk_invoices_tenant
    FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE;

ALTER TABLE users
    ADD CONSTRAINT fk_users_employee
    FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE SET NULL;

CREATE TABLE user_permissions (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    user_id INTEGER NOT NULL,
    module_key VARCHAR(50) NOT NULL,
    is_allowed SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_user_permissions_tenant_user_module UNIQUE (tenant_id, user_id, module_key),
    CONSTRAINT fk_user_permissions_tenant
        FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_permissions_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE TABLE user_permission_audit (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    target_user_id INTEGER NOT NULL,
    changed_by_user_id INTEGER NOT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    allowed_modules_json TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_user_permission_audit_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_permission_audit_target FOREIGN KEY (target_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_permission_audit_changed_by FOREIGN KEY (changed_by_user_id) REFERENCES users (id) ON DELETE CASCADE
);

-- =========================================================
-- 20. Cash To Network Transfers
-- =========================================================
CREATE TABLE cash_network_transfers (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    transfer_number VARCHAR(30) NOT NULL,
    transfer_date DATE NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    received_by_name VARCHAR(120) NOT NULL,
    notes TEXT DEFAULT NULL,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_cash_network_transfers_tenant_number UNIQUE (tenant_id, transfer_number),
    CONSTRAINT fk_cash_network_transfers_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_cash_network_transfers_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_cash_network_transfers_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE
);

ALTER TABLE customer_payments
    ADD CONSTRAINT fk_customer_payments_general_receipt
    FOREIGN KEY (general_receipt_voucher_id) REFERENCES general_receipt_vouchers (id) ON DELETE SET NULL;

-- =========================================================
-- 21. Employee Commissions
-- =========================================================
CREATE TABLE employee_commissions (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    employee_id INTEGER NOT NULL,
    invoice_id INTEGER NOT NULL,
    commission_date DATE NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status VARCHAR(50) NOT NULL DEFAULT 'pending',
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_employee_commissions_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_commissions_employee FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_commissions_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_commissions_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_commissions_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

-- =========================================================
-- 22. Employee Advances
-- =========================================================
CREATE TABLE employee_advances (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    advance_number VARCHAR(30) NOT NULL,
    employee_id INTEGER NOT NULL,
    advance_date DATE NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    settled_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    notes TEXT DEFAULT NULL,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    paid_by INTEGER NOT NULL,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_employee_advances_tenant_number UNIQUE (tenant_id, advance_number),
    CONSTRAINT fk_employee_advances_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_advances_employee FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_advances_paid_by FOREIGN KEY (paid_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_advances_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_advances_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

-- =========================================================
-- 23. Employee Salary Payments
-- =========================================================
CREATE TABLE employee_salary_payments (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    payroll_number VARCHAR(30) NOT NULL,
    employee_id INTEGER NOT NULL,
    payroll_month CHAR(7) NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    base_salary_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    commission_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    gross_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    manual_adjustment_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    advances_deducted DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    net_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    actual_paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    remaining_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    expense_id INTEGER DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    paid_by INTEGER NOT NULL,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_employee_salary_payments_tenant_number UNIQUE (tenant_id, payroll_number),
    CONSTRAINT uq_employee_salary_payments_tenant_employee_month UNIQUE (tenant_id, employee_id, payroll_month),
    CONSTRAINT fk_employee_salary_payments_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_salary_payments_employee FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_salary_payments_expense FOREIGN KEY (expense_id) REFERENCES expenses (id) ON DELETE SET NULL,
    CONSTRAINT fk_employee_salary_payments_paid_by FOREIGN KEY (paid_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_salary_payments_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_salary_payments_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

-- =========================================================
-- 24. Employee Penalties
-- =========================================================
CREATE TABLE employee_penalties (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    penalty_number VARCHAR(30) NOT NULL,
    employee_id INTEGER NOT NULL,
    penalty_date DATE NOT NULL,
    penalty_type VARCHAR(50) NOT NULL DEFAULT 'other',
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    settled_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    reason TEXT NOT NULL,
    notes TEXT DEFAULT NULL,
    is_void SMALLINT NOT NULL DEFAULT 0,
    void_reason TEXT DEFAULT NULL,
    voided_at TIMESTAMP DEFAULT NULL,
    voided_by INTEGER DEFAULT NULL,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_employee_penalties_tenant_number UNIQUE (tenant_id, penalty_number),
    CONSTRAINT fk_employee_penalties_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_penalties_employee FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_penalties_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_employee_penalties_voided_by FOREIGN KEY (voided_by) REFERENCES users (id) ON DELETE SET NULL
);

-- =========================================================
-- 25. Journal Entries
-- =========================================================
CREATE TABLE journal_entries (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    entry_date TIMESTAMP NOT NULL,
    reference_type VARCHAR(50) DEFAULT NULL,
    reference_id INTEGER DEFAULT NULL,
    description TEXT DEFAULT NULL,
    total_debit DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_credit DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_by INTEGER DEFAULT NULL,
    reversal_of_entry_id INTEGER DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_journal_entries_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_journal_entries_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_journal_entries_reversal_of FOREIGN KEY (reversal_of_entry_id) REFERENCES journal_entries (id) ON DELETE SET NULL
);

-- =========================================================
-- 26. Journal Entry Lines
-- =========================================================
CREATE TABLE journal_entry_lines (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    journal_entry_id INTEGER NOT NULL,
    account_id INTEGER NOT NULL,
    line_description VARCHAR(255) DEFAULT NULL,
    debit DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    credit DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id),
    CONSTRAINT fk_journal_entry_lines_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_journal_entry_lines_entry FOREIGN KEY (journal_entry_id) REFERENCES journal_entries (id) ON DELETE CASCADE,
    CONSTRAINT fk_journal_entry_lines_account FOREIGN KEY (account_id) REFERENCES accounts (id) ON DELETE CASCADE
);

-- =========================================================
-- 27. Activity Log
-- =========================================================
CREATE TABLE activity_log (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    user_id INTEGER NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    request_id VARCHAR(64) DEFAULT NULL,
    module VARCHAR(120) DEFAULT NULL,
    entity_type VARCHAR(120) DEFAULT NULL,
    entity_id BIGINT DEFAULT NULL,
    reason TEXT DEFAULT NULL,
    before_data JSONB DEFAULT NULL,
    after_data JSONB DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_activity_log_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_activity_log_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE INDEX idx_activity_log_tenant_created_at ON activity_log (tenant_id, created_at DESC);
CREATE INDEX idx_activity_log_tenant_user_created_at ON activity_log (tenant_id, user_id, created_at DESC);
CREATE INDEX idx_activity_log_tenant_action_created_at ON activity_log (tenant_id, action, created_at DESC);
CREATE INDEX idx_activity_log_tenant_module_created_at ON activity_log (tenant_id, module, created_at DESC);
CREATE INDEX idx_activity_log_tenant_entity ON activity_log (tenant_id, entity_type, entity_id);
CREATE INDEX idx_activity_log_request_id ON activity_log (request_id);

CREATE TABLE user_account_audit (
    id BIGSERIAL NOT NULL,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    target_user_id INTEGER NOT NULL,
    changed_by_user_id INTEGER NOT NULL,
    action_type VARCHAR(50) NOT NULL,
    old_value TEXT DEFAULT NULL,
    new_value TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_user_account_audit_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_account_audit_target FOREIGN KEY (target_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_account_audit_changed_by FOREIGN KEY (changed_by_user_id) REFERENCES users (id) ON DELETE CASCADE
);

-- =========================================================
-- Views
-- =========================================================
CREATE VIEW customer_reports AS
SELECT
    c.tenant_id,
    c.id AS customer_id,
    c.name AS customer_name,
    c.phone AS customer_phone,
    c.customer_type,
    cc.id AS car_id,
    cc.plate_number,
    cc.car_name,
    cc.car_type,
    cc.car_model,
    COALESCE(SUM(i.total_amount), 0) AS total_spent,
    COALESCE(SUM(i.remaining_credit), 0) AS total_credit,
    COUNT(DISTINCT i.id) AS total_invoices,
    MAX(i.invoice_date) AS last_visit
FROM customers c
LEFT JOIN customer_cars cc ON cc.customer_id = c.id AND cc.tenant_id = c.tenant_id AND cc.is_active = 1
LEFT JOIN invoices i ON i.customer_id = c.id AND i.tenant_id = c.tenant_id
WHERE c.is_active = 1
GROUP BY c.tenant_id, c.id, c.name, c.phone, c.customer_type, cc.id, cc.plate_number, cc.car_name, cc.car_type, cc.car_model;

CREATE VIEW customer_payment_tracking AS
SELECT
    c.tenant_id,
    c.id AS customer_id,
    c.name AS customer_name,
    c.phone,
    cc.plate_number,
    cc.car_name,
    cc.car_type,
    i.id AS invoice_id,
    i.invoice_number,
    i.invoice_date,
    i.total_amount,
    i.cash_paid,
    i.network_paid,
    i.credit_amount,
    i.remaining_credit,
    i.status,
    COALESCE(SUM(cp.amount), 0) AS total_payments,
    (i.total_amount - COALESCE(SUM(cp.amount), 0)) AS actual_remaining
FROM customers c
LEFT JOIN customer_cars cc ON cc.customer_id = c.id AND cc.tenant_id = c.tenant_id AND cc.is_active = 1
LEFT JOIN invoices i ON i.customer_id = c.id AND i.tenant_id = c.tenant_id
LEFT JOIN customer_payments cp ON cp.invoice_id = i.id AND cp.tenant_id = c.tenant_id
WHERE c.is_active = 1 AND i.id IS NOT NULL
GROUP BY c.tenant_id, c.id, c.name, c.phone, cc.plate_number, cc.car_name, cc.car_type, i.id, i.invoice_number, i.invoice_date, i.total_amount, i.cash_paid, i.network_paid, i.credit_amount, i.remaining_credit, i.status;

-- =========================================================
-- Default Data
-- =========================================================
INSERT INTO tenants (id, name, slug, status)
VALUES (1, 'Default Institution', 'default', 'active');

INSERT INTO users (tenant_id, username, password, full_name, email, role) VALUES
(1, 'superadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Platform Super Admin', 'superadmin@cardetailing.com', 'super_admin'),
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'admin@cardetailing.com', 'admin'),
(1, 'accountant', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Accountant User', 'accountant@cardetailing.com', 'accountant'),
(1, 'employee', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Employee User', 'employee@cardetailing.com', 'employee');

INSERT INTO expense_categories (tenant_id, name, name_en, description) VALUES
(1, 'Rent', 'Rent', 'Monthly rent'),
(1, 'Electricity', 'Electricity', 'Electricity bills'),
(1, 'Water', 'Water', 'Water bills'),
(1, 'Internet', 'Internet', 'Internet bills'),
(1, 'Salaries', 'Salaries', 'Employee salaries'),
(1, 'Maintenance', 'Maintenance', 'Maintenance expenses'),
(1, 'Supplies', 'Operating Supplies', 'Operating supplies'),
(1, 'Transport', 'Transportation', 'Transport expenses'),
(1, 'Other', 'Other', 'Other expenses');

INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system) VALUES
(1, '1000', 'Cash', 'asset', 1),
(1, '1010', 'Bank', 'asset', 1),
(1, '1100', 'Customer Receivables', 'asset', 1),
(1, '1200', 'Inventory', 'asset', 1),
(1, '1300', 'Employee Advances', 'asset', 1),
(1, '2100', 'Supplier Payables', 'liability', 1),
(1, '2200', 'Payroll Payables', 'liability', 1),
(1, '4000', 'Service Revenue', 'revenue', 1),
(1, '4010', 'Product Revenue', 'revenue', 1),
(1, '5000', 'Cost of Supplies', 'expense', 1),
(1, '5100', 'Wages and Commissions', 'expense', 1),
(1, '5200', 'Operating Expenses', 'expense', 1);

INSERT INTO services (tenant_id, name, name_en, description, price, is_fixed_price, duration_minutes, commission_percentage) VALUES
(1, 'Exterior Wash', 'Exterior Wash', 'Basic exterior wash', 50.00, 1, 30, 5.00),
(1, 'Interior Wash', 'Interior Wash', 'Basic interior cleaning', 80.00, 1, 45, 8.00),
(1, 'Exterior Polish', 'Exterior Polish', 'Full exterior polish', 300.00, 0, 180, 10.00),
(1, 'Interior Detailing', 'Interior Detailing', 'Full interior detailing', 250.00, 0, 120, 8.00),
(1, 'Thermal Insulation', 'Thermal Insulation', 'Thermal insulation service', 500.00, 0, 120, 12.00),
(1, 'Nano Coating', 'Nano Coating', 'Nano coating service', 900.00, 0, 360, 15.00),
(1, 'Interior Sterilization', 'Interior Sterilization', 'Interior sterilization service', 150.00, 1, 60, 7.00),
(1, 'Headlight Polish', 'Headlight Polish', 'Headlight polishing service', 100.00, 1, 30, 5.00);

INSERT INTO suppliers (tenant_id, name, contact_person, phone, email, address, notes) VALUES
(1, 'ChemCo', 'Sales Team', '0512345678', 'info@chemco.com', 'Riyadh', 'Cleaning chemicals supplier'),
(1, 'PolishCo', 'Support Team', '0523456789', 'sales@polishco.com', 'Jeddah', 'Polish products supplier'),
(1, 'EquipCo', 'Procurement', '0534567890', 'info@equipco.com', 'Dammam', 'Equipment supplier');

INSERT INTO products (tenant_id, name, name_en, description, unit, current_stock, min_stock, avg_cost, selling_price, supplier_id) VALUES
(1, 'Car Wax', 'Car Wax', 'Car wax product', 'piece', 50.000, 10.000, 45.00, 75.00, 1),
(1, 'Sterilizer', 'Sterilizer', 'Sterilizer product', 'piece', 30.000, 5.000, 25.00, 40.00, 1),
(1, 'Interior Cleaner', 'Interior Cleaner', 'Interior cleaner', 'piece', 40.000, 8.000, 18.00, 30.00, 2),
(1, 'Air Filter', 'Air Filter', 'Air filter', 'piece', 100.000, 20.000, 15.00, 25.00, 3),
(1, 'Microfiber Cloth', 'Microfiber Cloth', 'Microfiber cloth', 'piece', 200.000, 50.000, 5.00, 10.00, 2);

INSERT INTO employees (tenant_id, name, national_id, phone, email, salary_type, base_salary, commission_percentage, hire_date, notes) VALUES
(1, 'Mohamed Ali', '1000000001', '0541234567', 'mohamed@email.com', 'mixed', 3000.00, 5.00, '2024-01-01', 'Default employee'),
(1, 'Ali Omar', '1000000002', '0552345678', 'ali@email.com', 'commission', 0.00, 10.00, '2024-02-15', 'Default employee'),
(1, 'Fahd Saleh', '1000000003', '0563456789', 'fahd@email.com', 'fixed', 4500.00, 0.00, '2024-03-01', 'Default employee');

INSERT INTO institution_settings (id, tenant_id, shop_name_ar, shop_name_en, address_ar, address_en, phone, email, commercial_register, tax_number, backup_schedule_enabled, backup_frequency, backup_time, backup_day_of_week, backup_day_of_month, backup_include_uploads, backup_retention_count, backup_alert_enabled, backup_alert_hours)
VALUES (1, 1, '', 'Car Detailing Shop', '', 'Car Detailing Shop', '', '', '', '', 0, 'daily', '02:00', 6, 1, 1, 10, 1, 30);

-- =========================================================
-- End of fresh database schema
-- =========================================================
