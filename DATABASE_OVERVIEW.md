# Database Overview

## Engine and Strategy

- Engine: PostgreSQL
- Charset / client encoding: UTF-8
- Design style: modular operational schema with tenant-aware tables

The database is represented by a single authoritative schema snapshot in `config/database.sql`, generated to match the actual PostgreSQL database used by the application.

## Multi-Tenant Design

Most business tables include a `tenant_id` column. Tenant context is resolved from the authenticated session and enforced in application queries rather than via separate schemas or row-level security.

Core tenant tables:

- `tenants`
- `institution_settings`
- `platform_tenants`

## Main Domains

## 1. Identity and Access

- `users`
- `remember_me_tokens`
- `user_permissions`
- `user_permission_audit`
- `user_account_audit`
- `security_events`
- `super_admin_sessions`
- `impersonation_log`

Relationships:

- `users.tenant_id -> tenants.id`
- `remember_me_tokens.user_id -> users.id`

## 2. Customer Operations

- `customers`
- `customer_cars`
- `invoices`
- `invoice_items`
- `customer_payments`
- `receipt_vouchers`

Relationships:

- `customer_cars.customer_id -> customers.id`
- `invoices.customer_id -> customers.id`
- `invoice_items.invoice_id -> invoices.id`
- `customer_payments.customer_id -> customers.id`

## 3. Products, Inventory, and Purchasing

- `products`
- `stock_movements`
- `inventory_issues`
- `inventory_issue_items`
- `suppliers`
- `purchases`
- `purchase_items`
- `supplier_payments`
- `payment_vouchers`

Relationships:

- `products.supplier_id -> suppliers.id`
- `purchase_items.purchase_id -> purchases.id`
- `purchase_items.product_id -> products.id`
- `stock_movements.product_id -> products.id`

## 4. Services and Departments

- `departments`
- `services`

Relationships:

- `services.department_id -> departments.id`

## 5. Employees and Payroll

- `employees`
- `employee_commissions`
- `employee_advances`
- `employee_penalties`
- `employee_salary_payments`

Relationships:

- payroll and adjustment tables reference `employees.id`

## 6. Accounting

- `accounts`
- `journal_entries`
- `journal_entry_lines`
- `expenses`
- `expense_categories`
- `cash_network_transfers`
- `general_receipt_vouchers`
- `general_payment_vouchers`

Relationships:

- `journal_entry_lines.journal_entry_id -> journal_entries.id`
- `expenses.category_id` typically maps to `expense_categories.id`

## 7. Financial Periods and Closing

Key financial period and closing tables include:

- `accounting_periods`
- `annual_closing_batches`
- `annual_closing_steps`
- `period_locks`
- `annual_closing_entries`
- `period_unlock_requests`
- `post_closing_tasks`
- `annual_closing_sample_reviews`
- `annual_closing_approvals`
- `fiscal_year_summary`

These tables support:

- fiscal year definitions
- period open/close states
- closing execution checkpoints
- approval and exception workflows

## 8. Fixed Assets

The active codebase also references:

- `fixed_assets`
- `fixed_asset_categories`
- `fixed_asset_movements`
- `depreciation_entries`

These support:

- asset registration
- category-based depreciation defaults
- monthly depreciation posting
- asset lifecycle events

These fixed asset structures are included in the unified schema snapshot.

## 9. Governance and Platform Operations

- `system_backups`
- `tenant_storage_usage`
- `schema_snapshots`
- `migration_tracker`
- `activity_log`

These tables support:

- backup tracking
- storage monitoring
- migration visibility
- operational auditing

## Installation Files

- `config/database.sql`
  - the single source of truth for schema structure
  - generated to match the current live database layout
  - drops and recreates objects, so it is best suited for fresh installs, staging rebuilds, and schema inspection

## Design Caveats

- The application relies on application-level tenant scoping, so query discipline is critical
- The schema is maintained as a consolidated snapshot, so operational upgrades should be planned carefully before applying destructive rebuilds
- The schema mixes operational and accounting concerns in one database, which is practical but increases migration complexity

## Recommended Future Improvements

- Add formal foreign keys where missing in legacy sections
- Document schema evolution in discrete migration notes even if the repository keeps a consolidated snapshot
- Introduce seed classes or structured migration scripts instead of large SQL monoliths
- Add schema tests for tenant scoping and closing integrity
