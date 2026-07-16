--
-- PostgreSQL database dump
--


-- Dumped from database version 18.3
-- Dumped by pg_dump version 18.3

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

ALTER TABLE IF EXISTS ONLY public.post_closing_tasks DROP CONSTRAINT IF EXISTS post_closing_tasks_batch_id_fkey;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS fk_users_tenant;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS fk_users_employee;
ALTER TABLE IF EXISTS ONLY public.user_permissions DROP CONSTRAINT IF EXISTS fk_user_permissions_user;
ALTER TABLE IF EXISTS ONLY public.user_permissions DROP CONSTRAINT IF EXISTS fk_user_permissions_tenant;
ALTER TABLE IF EXISTS ONLY public.user_permission_audit DROP CONSTRAINT IF EXISTS fk_user_permission_audit_tenant;
ALTER TABLE IF EXISTS ONLY public.user_permission_audit DROP CONSTRAINT IF EXISTS fk_user_permission_audit_target;
ALTER TABLE IF EXISTS ONLY public.user_permission_audit DROP CONSTRAINT IF EXISTS fk_user_permission_audit_changed_by;
ALTER TABLE IF EXISTS ONLY public.user_account_audit DROP CONSTRAINT IF EXISTS fk_user_account_audit_tenant;
ALTER TABLE IF EXISTS ONLY public.user_account_audit DROP CONSTRAINT IF EXISTS fk_user_account_audit_target;
ALTER TABLE IF EXISTS ONLY public.user_account_audit DROP CONSTRAINT IF EXISTS fk_user_account_audit_changed_by;
ALTER TABLE IF EXISTS ONLY public.suppliers DROP CONSTRAINT IF EXISTS fk_suppliers_tenant;
ALTER TABLE IF EXISTS ONLY public.supplier_payments DROP CONSTRAINT IF EXISTS fk_supplier_payments_voided_by;
ALTER TABLE IF EXISTS ONLY public.supplier_payments DROP CONSTRAINT IF EXISTS fk_supplier_payments_tenant;
ALTER TABLE IF EXISTS ONLY public.supplier_payments DROP CONSTRAINT IF EXISTS fk_supplier_payments_supplier;
ALTER TABLE IF EXISTS ONLY public.supplier_payments DROP CONSTRAINT IF EXISTS fk_supplier_payments_purchase;
ALTER TABLE IF EXISTS ONLY public.supplier_payments DROP CONSTRAINT IF EXISTS fk_supplier_payments_paid_by;
ALTER TABLE IF EXISTS ONLY public.stock_movements DROP CONSTRAINT IF EXISTS fk_stock_movements_tenant;
ALTER TABLE IF EXISTS ONLY public.stock_movements DROP CONSTRAINT IF EXISTS fk_stock_movements_product;
ALTER TABLE IF EXISTS ONLY public.stock_movements DROP CONSTRAINT IF EXISTS fk_stock_movements_created_by;
ALTER TABLE IF EXISTS ONLY public.services DROP CONSTRAINT IF EXISTS fk_services_tenant;
ALTER TABLE IF EXISTS ONLY public.services DROP CONSTRAINT IF EXISTS fk_services_department;
ALTER TABLE IF EXISTS ONLY public.receipt_vouchers DROP CONSTRAINT IF EXISTS fk_receipt_vouchers_voided_by;
ALTER TABLE IF EXISTS ONLY public.receipt_vouchers DROP CONSTRAINT IF EXISTS fk_receipt_vouchers_tenant;
ALTER TABLE IF EXISTS ONLY public.receipt_vouchers DROP CONSTRAINT IF EXISTS fk_receipt_vouchers_received_by;
ALTER TABLE IF EXISTS ONLY public.receipt_vouchers DROP CONSTRAINT IF EXISTS fk_receipt_vouchers_invoice;
ALTER TABLE IF EXISTS ONLY public.receipt_vouchers DROP CONSTRAINT IF EXISTS fk_receipt_vouchers_customer;
ALTER TABLE IF EXISTS ONLY public.purchases DROP CONSTRAINT IF EXISTS fk_purchases_voided_by;
ALTER TABLE IF EXISTS ONLY public.purchases DROP CONSTRAINT IF EXISTS fk_purchases_tenant;
ALTER TABLE IF EXISTS ONLY public.purchases DROP CONSTRAINT IF EXISTS fk_purchases_supplier;
ALTER TABLE IF EXISTS ONLY public.purchases DROP CONSTRAINT IF EXISTS fk_purchases_created_by;
ALTER TABLE IF EXISTS ONLY public.purchase_items DROP CONSTRAINT IF EXISTS fk_purchase_items_tenant;
ALTER TABLE IF EXISTS ONLY public.purchase_items DROP CONSTRAINT IF EXISTS fk_purchase_items_purchase;
ALTER TABLE IF EXISTS ONLY public.purchase_items DROP CONSTRAINT IF EXISTS fk_purchase_items_product;
ALTER TABLE IF EXISTS ONLY public.products DROP CONSTRAINT IF EXISTS fk_products_tenant;
ALTER TABLE IF EXISTS ONLY public.products DROP CONSTRAINT IF EXISTS fk_products_supplier;
ALTER TABLE IF EXISTS ONLY public.payment_vouchers DROP CONSTRAINT IF EXISTS fk_payment_vouchers_voided_by;
ALTER TABLE IF EXISTS ONLY public.payment_vouchers DROP CONSTRAINT IF EXISTS fk_payment_vouchers_tenant;
ALTER TABLE IF EXISTS ONLY public.payment_vouchers DROP CONSTRAINT IF EXISTS fk_payment_vouchers_supplier_payment;
ALTER TABLE IF EXISTS ONLY public.payment_vouchers DROP CONSTRAINT IF EXISTS fk_payment_vouchers_supplier;
ALTER TABLE IF EXISTS ONLY public.payment_vouchers DROP CONSTRAINT IF EXISTS fk_payment_vouchers_purchase;
ALTER TABLE IF EXISTS ONLY public.payment_vouchers DROP CONSTRAINT IF EXISTS fk_payment_vouchers_paid_by;
ALTER TABLE IF EXISTS ONLY public.journal_entry_lines DROP CONSTRAINT IF EXISTS fk_journal_entry_lines_tenant;
ALTER TABLE IF EXISTS ONLY public.journal_entry_lines DROP CONSTRAINT IF EXISTS fk_journal_entry_lines_entry;
ALTER TABLE IF EXISTS ONLY public.journal_entry_lines DROP CONSTRAINT IF EXISTS fk_journal_entry_lines_account;
ALTER TABLE IF EXISTS ONLY public.journal_entries DROP CONSTRAINT IF EXISTS fk_journal_entries_tenant;
ALTER TABLE IF EXISTS ONLY public.journal_entries DROP CONSTRAINT IF EXISTS fk_journal_entries_reversal_of;
ALTER TABLE IF EXISTS ONLY public.journal_entries DROP CONSTRAINT IF EXISTS fk_journal_entries_created_by;
ALTER TABLE IF EXISTS ONLY public.invoices DROP CONSTRAINT IF EXISTS fk_invoices_voided_by;
ALTER TABLE IF EXISTS ONLY public.invoices DROP CONSTRAINT IF EXISTS fk_invoices_tenant;
ALTER TABLE IF EXISTS ONLY public.invoices DROP CONSTRAINT IF EXISTS fk_invoices_employee;
ALTER TABLE IF EXISTS ONLY public.invoices DROP CONSTRAINT IF EXISTS fk_invoices_customer;
ALTER TABLE IF EXISTS ONLY public.invoices DROP CONSTRAINT IF EXISTS fk_invoices_created_by;
ALTER TABLE IF EXISTS ONLY public.invoices DROP CONSTRAINT IF EXISTS fk_invoices_car;
ALTER TABLE IF EXISTS ONLY public.invoice_items DROP CONSTRAINT IF EXISTS fk_invoice_items_tenant;
ALTER TABLE IF EXISTS ONLY public.invoice_items DROP CONSTRAINT IF EXISTS fk_invoice_items_invoice;
ALTER TABLE IF EXISTS ONLY public.inventory_issues DROP CONSTRAINT IF EXISTS fk_inventory_issues_tenant;
ALTER TABLE IF EXISTS ONLY public.inventory_issues DROP CONSTRAINT IF EXISTS fk_inventory_issues_created_by;
ALTER TABLE IF EXISTS ONLY public.inventory_issue_items DROP CONSTRAINT IF EXISTS fk_inventory_issue_items_tenant;
ALTER TABLE IF EXISTS ONLY public.inventory_issue_items DROP CONSTRAINT IF EXISTS fk_inventory_issue_items_product;
ALTER TABLE IF EXISTS ONLY public.inventory_issue_items DROP CONSTRAINT IF EXISTS fk_inventory_issue_items_issue;
ALTER TABLE IF EXISTS ONLY public.institution_settings DROP CONSTRAINT IF EXISTS fk_institution_settings_updated_by;
ALTER TABLE IF EXISTS ONLY public.institution_settings DROP CONSTRAINT IF EXISTS fk_institution_settings_tenant;
ALTER TABLE IF EXISTS ONLY public.general_receipt_vouchers DROP CONSTRAINT IF EXISTS fk_general_receipt_vouchers_voided_by;
ALTER TABLE IF EXISTS ONLY public.general_receipt_vouchers DROP CONSTRAINT IF EXISTS fk_general_receipt_vouchers_tenant;
ALTER TABLE IF EXISTS ONLY public.general_receipt_vouchers DROP CONSTRAINT IF EXISTS fk_general_receipt_vouchers_received_by;
ALTER TABLE IF EXISTS ONLY public.general_receipt_vouchers DROP CONSTRAINT IF EXISTS fk_general_receipt_vouchers_account;
ALTER TABLE IF EXISTS ONLY public.general_payment_vouchers DROP CONSTRAINT IF EXISTS fk_general_payment_vouchers_voided_by;
ALTER TABLE IF EXISTS ONLY public.general_payment_vouchers DROP CONSTRAINT IF EXISTS fk_general_payment_vouchers_tenant;
ALTER TABLE IF EXISTS ONLY public.general_payment_vouchers DROP CONSTRAINT IF EXISTS fk_general_payment_vouchers_paid_by;
ALTER TABLE IF EXISTS ONLY public.general_payment_vouchers DROP CONSTRAINT IF EXISTS fk_general_payment_vouchers_account;
ALTER TABLE IF EXISTS ONLY public.fixed_assets DROP CONSTRAINT IF EXISTS fk_fixed_assets_tenant;
ALTER TABLE IF EXISTS ONLY public.fixed_assets DROP CONSTRAINT IF EXISTS fk_fixed_assets_custodian;
ALTER TABLE IF EXISTS ONLY public.fixed_assets DROP CONSTRAINT IF EXISTS fk_fixed_assets_created_by;
ALTER TABLE IF EXISTS ONLY public.fixed_assets DROP CONSTRAINT IF EXISTS fk_fixed_assets_category;
ALTER TABLE IF EXISTS ONLY public.fixed_asset_categories DROP CONSTRAINT IF EXISTS fk_fixed_asset_categories_tenant;
ALTER TABLE IF EXISTS ONLY public.expenses DROP CONSTRAINT IF EXISTS fk_expenses_voided_by;
ALTER TABLE IF EXISTS ONLY public.expenses DROP CONSTRAINT IF EXISTS fk_expenses_tenant;
ALTER TABLE IF EXISTS ONLY public.expenses DROP CONSTRAINT IF EXISTS fk_expenses_paid_by;
ALTER TABLE IF EXISTS ONLY public.expenses DROP CONSTRAINT IF EXISTS fk_expenses_created_by;
ALTER TABLE IF EXISTS ONLY public.expenses DROP CONSTRAINT IF EXISTS fk_expenses_category;
ALTER TABLE IF EXISTS ONLY public.expense_categories DROP CONSTRAINT IF EXISTS fk_expense_categories_tenant;
ALTER TABLE IF EXISTS ONLY public.employees DROP CONSTRAINT IF EXISTS fk_employees_tenant;
ALTER TABLE IF EXISTS ONLY public.employee_salary_payments DROP CONSTRAINT IF EXISTS fk_employee_salary_payments_voided_by;
ALTER TABLE IF EXISTS ONLY public.employee_salary_payments DROP CONSTRAINT IF EXISTS fk_employee_salary_payments_tenant;
ALTER TABLE IF EXISTS ONLY public.employee_salary_payments DROP CONSTRAINT IF EXISTS fk_employee_salary_payments_paid_by;
ALTER TABLE IF EXISTS ONLY public.employee_salary_payments DROP CONSTRAINT IF EXISTS fk_employee_salary_payments_expense;
ALTER TABLE IF EXISTS ONLY public.employee_salary_payments DROP CONSTRAINT IF EXISTS fk_employee_salary_payments_employee;
ALTER TABLE IF EXISTS ONLY public.employee_salary_payments DROP CONSTRAINT IF EXISTS fk_employee_salary_payments_created_by;
ALTER TABLE IF EXISTS ONLY public.employee_penalties DROP CONSTRAINT IF EXISTS fk_employee_penalties_voided_by;
ALTER TABLE IF EXISTS ONLY public.employee_penalties DROP CONSTRAINT IF EXISTS fk_employee_penalties_tenant;
ALTER TABLE IF EXISTS ONLY public.employee_penalties DROP CONSTRAINT IF EXISTS fk_employee_penalties_employee;
ALTER TABLE IF EXISTS ONLY public.employee_penalties DROP CONSTRAINT IF EXISTS fk_employee_penalties_created_by;
ALTER TABLE IF EXISTS ONLY public.employee_commissions DROP CONSTRAINT IF EXISTS fk_employee_commissions_voided_by;
ALTER TABLE IF EXISTS ONLY public.employee_commissions DROP CONSTRAINT IF EXISTS fk_employee_commissions_tenant;
ALTER TABLE IF EXISTS ONLY public.employee_commissions DROP CONSTRAINT IF EXISTS fk_employee_commissions_invoice;
ALTER TABLE IF EXISTS ONLY public.employee_commissions DROP CONSTRAINT IF EXISTS fk_employee_commissions_employee;
ALTER TABLE IF EXISTS ONLY public.employee_commissions DROP CONSTRAINT IF EXISTS fk_employee_commissions_created_by;
ALTER TABLE IF EXISTS ONLY public.employee_advances DROP CONSTRAINT IF EXISTS fk_employee_advances_voided_by;
ALTER TABLE IF EXISTS ONLY public.employee_advances DROP CONSTRAINT IF EXISTS fk_employee_advances_tenant;
ALTER TABLE IF EXISTS ONLY public.employee_advances DROP CONSTRAINT IF EXISTS fk_employee_advances_paid_by;
ALTER TABLE IF EXISTS ONLY public.employee_advances DROP CONSTRAINT IF EXISTS fk_employee_advances_employee;
ALTER TABLE IF EXISTS ONLY public.employee_advances DROP CONSTRAINT IF EXISTS fk_employee_advances_created_by;
ALTER TABLE IF EXISTS ONLY public.depreciation_entries DROP CONSTRAINT IF EXISTS fk_depreciation_entries_tenant;
ALTER TABLE IF EXISTS ONLY public.depreciation_entries DROP CONSTRAINT IF EXISTS fk_depreciation_entries_posted_by;
ALTER TABLE IF EXISTS ONLY public.depreciation_entries DROP CONSTRAINT IF EXISTS fk_depreciation_entries_journal;
ALTER TABLE IF EXISTS ONLY public.depreciation_entries DROP CONSTRAINT IF EXISTS fk_depreciation_entries_asset;
ALTER TABLE IF EXISTS ONLY public.customers DROP CONSTRAINT IF EXISTS fk_customers_tenant;
ALTER TABLE IF EXISTS ONLY public.customer_payments DROP CONSTRAINT IF EXISTS fk_customer_payments_voided_by;
ALTER TABLE IF EXISTS ONLY public.customer_payments DROP CONSTRAINT IF EXISTS fk_customer_payments_tenant;
ALTER TABLE IF EXISTS ONLY public.customer_payments DROP CONSTRAINT IF EXISTS fk_customer_payments_received_by;
ALTER TABLE IF EXISTS ONLY public.customer_payments DROP CONSTRAINT IF EXISTS fk_customer_payments_invoice;
ALTER TABLE IF EXISTS ONLY public.customer_payments DROP CONSTRAINT IF EXISTS fk_customer_payments_general_receipt;
ALTER TABLE IF EXISTS ONLY public.customer_payments DROP CONSTRAINT IF EXISTS fk_customer_payments_customer;
ALTER TABLE IF EXISTS ONLY public.customer_cars DROP CONSTRAINT IF EXISTS fk_customer_cars_tenant;
ALTER TABLE IF EXISTS ONLY public.customer_cars DROP CONSTRAINT IF EXISTS fk_customer_cars_customer;
ALTER TABLE IF EXISTS ONLY public.cash_network_transfers DROP CONSTRAINT IF EXISTS fk_cash_network_transfers_voided_by;
ALTER TABLE IF EXISTS ONLY public.cash_network_transfers DROP CONSTRAINT IF EXISTS fk_cash_network_transfers_tenant;
ALTER TABLE IF EXISTS ONLY public.cash_network_transfers DROP CONSTRAINT IF EXISTS fk_cash_network_transfers_created_by;
ALTER TABLE IF EXISTS ONLY public.fixed_asset_movements DROP CONSTRAINT IF EXISTS fk_asset_movements_tenant;
ALTER TABLE IF EXISTS ONLY public.fixed_asset_movements DROP CONSTRAINT IF EXISTS fk_asset_movements_created_by;
ALTER TABLE IF EXISTS ONLY public.fixed_asset_movements DROP CONSTRAINT IF EXISTS fk_asset_movements_asset;
ALTER TABLE IF EXISTS ONLY public.activity_log DROP CONSTRAINT IF EXISTS fk_activity_log_user;
ALTER TABLE IF EXISTS ONLY public.activity_log DROP CONSTRAINT IF EXISTS fk_activity_log_tenant;
ALTER TABLE IF EXISTS ONLY public.accounts DROP CONSTRAINT IF EXISTS fk_accounts_tenant;
ALTER TABLE IF EXISTS ONLY public.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS annual_closing_sample_reviews_batch_id_fkey;
ALTER TABLE IF EXISTS ONLY public.annual_closing_approvals DROP CONSTRAINT IF EXISTS annual_closing_approvals_batch_id_fkey;
DROP INDEX IF EXISTS public.idx_tenant_storage_usage_tenant;
DROP INDEX IF EXISTS public.idx_tenant_fiscal_schemas_active;
DROP INDEX IF EXISTS public.idx_super_admins_username;
DROP INDEX IF EXISTS public.idx_super_admins_is_active;
DROP INDEX IF EXISTS public.idx_super_admins_email;
DROP INDEX IF EXISTS public.idx_super_admin_sessions_tenant;
DROP INDEX IF EXISTS public.idx_super_admin_sessions_active;
DROP INDEX IF EXISTS public.idx_security_events_type;
DROP INDEX IF EXISTS public.idx_security_events_severity;
DROP INDEX IF EXISTS public.idx_security_events_ip;
DROP INDEX IF EXISTS public.idx_security_events_created;
DROP INDEX IF EXISTS public.idx_schema_snapshots_tenant_date;
DROP INDEX IF EXISTS public.idx_platform_tenants_subscription_end;
DROP INDEX IF EXISTS public.idx_platform_tenants_status;
DROP INDEX IF EXISTS public.idx_platform_tenants_slug;
DROP INDEX IF EXISTS public.idx_platform_notifications_tenant;
DROP INDEX IF EXISTS public.idx_platform_logs_target;
DROP INDEX IF EXISTS public.idx_platform_logs_super_admin;
DROP INDEX IF EXISTS public.idx_platform_logs_created_at;
DROP INDEX IF EXISTS public.idx_platform_logs_action;
DROP INDEX IF EXISTS public.idx_period_lock_tenant_period;
DROP INDEX IF EXISTS public.idx_migration_tracker_tenant;
DROP INDEX IF EXISTS public.idx_migration_tracker_status;
DROP INDEX IF EXISTS public.idx_journal_entry_lines_cost_center;
DROP INDEX IF EXISTS public.idx_journal_entry_lines_branch;
DROP INDEX IF EXISTS public.idx_fixed_assets_tenant;
DROP INDEX IF EXISTS public.idx_fixed_assets_code;
DROP INDEX IF EXISTS public.idx_fixed_asset_categories_tenant;
DROP INDEX IF EXISTS public.idx_fiscal_year_summary_tenant;
DROP INDEX IF EXISTS public.idx_depreciation_entries_asset_month;
DROP INDEX IF EXISTS public.idx_annual_closing_approvals_super_admin;
DROP INDEX IF EXISTS public.idx_annual_closing_approvals_batch;
DROP INDEX IF EXISTS public.idx_annual_close_tenant_year;
DROP INDEX IF EXISTS public.idx_activity_log_tenant_user_created_at;
DROP INDEX IF EXISTS public.idx_activity_log_tenant_module_created_at;
DROP INDEX IF EXISTS public.idx_activity_log_tenant_entity;
DROP INDEX IF EXISTS public.idx_activity_log_tenant_created_at;
DROP INDEX IF EXISTS public.idx_activity_log_tenant_action_created_at;
DROP INDEX IF EXISTS public.idx_activity_log_request_id;
DROP INDEX IF EXISTS public.idx_accounting_periods_tenant_year;
DROP INDEX IF EXISTS public.idx_accounting_periods_tenant;
DROP INDEX IF EXISTS public.idx_accounting_periods_status;
DROP INDEX IF EXISTS public.idx_accounting_periods_dates;
DROP INDEX IF EXISTS fy_t4_2027.tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx;
DROP INDEX IF EXISTS fy_t4_2027.super_admins_username_idx;
DROP INDEX IF EXISTS fy_t4_2027.super_admins_is_active_idx;
DROP INDEX IF EXISTS fy_t4_2027.super_admins_email_idx;
DROP INDEX IF EXISTS fy_t4_2027.platform_tenants_subscription_end_idx;
DROP INDEX IF EXISTS fy_t4_2027.platform_tenants_status_idx;
DROP INDEX IF EXISTS fy_t4_2027.platform_tenants_slug_idx;
DROP INDEX IF EXISTS fy_t4_2027.platform_notifications_tenant_id_is_read_created_at_idx;
DROP INDEX IF EXISTS fy_t4_2027.platform_logs_target_type_target_id_idx;
DROP INDEX IF EXISTS fy_t4_2027.platform_logs_super_admin_id_created_at_idx;
DROP INDEX IF EXISTS fy_t4_2027.platform_logs_created_at_idx;
DROP INDEX IF EXISTS fy_t4_2027.platform_logs_action_created_at_idx;
DROP INDEX IF EXISTS fy_t4_2027.period_locks_tenant_id_period_type_period_value_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t4_2027.journal_entry_lines_cost_center_id_idx;
DROP INDEX IF EXISTS fy_t4_2027.journal_entry_lines_branch_id_idx;
DROP INDEX IF EXISTS fy_t4_2027.fixed_assets_tenant_id_idx;
DROP INDEX IF EXISTS fy_t4_2027.fixed_assets_asset_code_idx;
DROP INDEX IF EXISTS fy_t4_2027.fixed_asset_categories_tenant_id_idx;
DROP INDEX IF EXISTS fy_t4_2027.depreciation_entries_asset_id_entry_month_idx;
DROP INDEX IF EXISTS fy_t4_2027.annual_closing_batches_tenant_id_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t4_2027.annual_closing_approvals_super_admin_id_idx;
DROP INDEX IF EXISTS fy_t4_2027.annual_closing_approvals_batch_id_idx;
DROP INDEX IF EXISTS fy_t4_2027.activity_log_tenant_id_user_id_created_at_idx;
DROP INDEX IF EXISTS fy_t4_2027.activity_log_tenant_id_module_created_at_idx;
DROP INDEX IF EXISTS fy_t4_2027.activity_log_tenant_id_entity_type_entity_id_idx;
DROP INDEX IF EXISTS fy_t4_2027.activity_log_tenant_id_created_at_idx;
DROP INDEX IF EXISTS fy_t4_2027.activity_log_tenant_id_action_created_at_idx;
DROP INDEX IF EXISTS fy_t4_2027.activity_log_request_id_idx;
DROP INDEX IF EXISTS fy_t4_2027.accounting_periods_tenant_id_status_idx;
DROP INDEX IF EXISTS fy_t4_2027.accounting_periods_tenant_id_fiscal_year_idx1;
DROP INDEX IF EXISTS fy_t4_2027.accounting_periods_tenant_id_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t4_2027.accounting_periods_start_date_end_date_idx;
DROP INDEX IF EXISTS fy_t18_2027.tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx;
DROP INDEX IF EXISTS fy_t18_2027.super_admins_username_idx;
DROP INDEX IF EXISTS fy_t18_2027.super_admins_is_active_idx;
DROP INDEX IF EXISTS fy_t18_2027.super_admins_email_idx;
DROP INDEX IF EXISTS fy_t18_2027.platform_tenants_subscription_end_idx;
DROP INDEX IF EXISTS fy_t18_2027.platform_tenants_status_idx;
DROP INDEX IF EXISTS fy_t18_2027.platform_tenants_slug_idx;
DROP INDEX IF EXISTS fy_t18_2027.platform_notifications_tenant_id_is_read_created_at_idx;
DROP INDEX IF EXISTS fy_t18_2027.platform_logs_target_type_target_id_idx;
DROP INDEX IF EXISTS fy_t18_2027.platform_logs_super_admin_id_created_at_idx;
DROP INDEX IF EXISTS fy_t18_2027.platform_logs_created_at_idx;
DROP INDEX IF EXISTS fy_t18_2027.platform_logs_action_created_at_idx;
DROP INDEX IF EXISTS fy_t18_2027.period_locks_tenant_id_period_type_period_value_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t18_2027.journal_entry_lines_cost_center_id_idx;
DROP INDEX IF EXISTS fy_t18_2027.journal_entry_lines_branch_id_idx;
DROP INDEX IF EXISTS fy_t18_2027.fixed_assets_tenant_id_idx;
DROP INDEX IF EXISTS fy_t18_2027.fixed_assets_asset_code_idx;
DROP INDEX IF EXISTS fy_t18_2027.fixed_asset_categories_tenant_id_idx;
DROP INDEX IF EXISTS fy_t18_2027.depreciation_entries_asset_id_entry_month_idx;
DROP INDEX IF EXISTS fy_t18_2027.annual_closing_batches_tenant_id_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t18_2027.annual_closing_approvals_super_admin_id_idx;
DROP INDEX IF EXISTS fy_t18_2027.annual_closing_approvals_batch_id_idx;
DROP INDEX IF EXISTS fy_t18_2027.activity_log_tenant_id_user_id_created_at_idx;
DROP INDEX IF EXISTS fy_t18_2027.activity_log_tenant_id_module_created_at_idx;
DROP INDEX IF EXISTS fy_t18_2027.activity_log_tenant_id_entity_type_entity_id_idx;
DROP INDEX IF EXISTS fy_t18_2027.activity_log_tenant_id_created_at_idx;
DROP INDEX IF EXISTS fy_t18_2027.activity_log_tenant_id_action_created_at_idx;
DROP INDEX IF EXISTS fy_t18_2027.activity_log_request_id_idx;
DROP INDEX IF EXISTS fy_t18_2027.accounting_periods_tenant_id_status_idx;
DROP INDEX IF EXISTS fy_t18_2027.accounting_periods_tenant_id_fiscal_year_idx1;
DROP INDEX IF EXISTS fy_t18_2027.accounting_periods_tenant_id_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t18_2027.accounting_periods_start_date_end_date_idx;
DROP INDEX IF EXISTS fy_t17_2027.tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx;
DROP INDEX IF EXISTS fy_t17_2027.super_admins_username_idx;
DROP INDEX IF EXISTS fy_t17_2027.super_admins_is_active_idx;
DROP INDEX IF EXISTS fy_t17_2027.super_admins_email_idx;
DROP INDEX IF EXISTS fy_t17_2027.platform_tenants_subscription_end_idx;
DROP INDEX IF EXISTS fy_t17_2027.platform_tenants_status_idx;
DROP INDEX IF EXISTS fy_t17_2027.platform_tenants_slug_idx;
DROP INDEX IF EXISTS fy_t17_2027.platform_notifications_tenant_id_is_read_created_at_idx;
DROP INDEX IF EXISTS fy_t17_2027.platform_logs_target_type_target_id_idx;
DROP INDEX IF EXISTS fy_t17_2027.platform_logs_super_admin_id_created_at_idx;
DROP INDEX IF EXISTS fy_t17_2027.platform_logs_created_at_idx;
DROP INDEX IF EXISTS fy_t17_2027.platform_logs_action_created_at_idx;
DROP INDEX IF EXISTS fy_t17_2027.period_locks_tenant_id_period_type_period_value_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t17_2027.journal_entry_lines_cost_center_id_idx;
DROP INDEX IF EXISTS fy_t17_2027.journal_entry_lines_branch_id_idx;
DROP INDEX IF EXISTS fy_t17_2027.fixed_assets_tenant_id_idx;
DROP INDEX IF EXISTS fy_t17_2027.fixed_assets_asset_code_idx;
DROP INDEX IF EXISTS fy_t17_2027.fixed_asset_categories_tenant_id_idx;
DROP INDEX IF EXISTS fy_t17_2027.depreciation_entries_asset_id_entry_month_idx;
DROP INDEX IF EXISTS fy_t17_2027.annual_closing_batches_tenant_id_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t17_2027.annual_closing_approvals_super_admin_id_idx;
DROP INDEX IF EXISTS fy_t17_2027.annual_closing_approvals_batch_id_idx;
DROP INDEX IF EXISTS fy_t17_2027.activity_log_tenant_id_user_id_created_at_idx;
DROP INDEX IF EXISTS fy_t17_2027.activity_log_tenant_id_module_created_at_idx;
DROP INDEX IF EXISTS fy_t17_2027.activity_log_tenant_id_entity_type_entity_id_idx;
DROP INDEX IF EXISTS fy_t17_2027.activity_log_tenant_id_created_at_idx;
DROP INDEX IF EXISTS fy_t17_2027.activity_log_tenant_id_action_created_at_idx;
DROP INDEX IF EXISTS fy_t17_2027.activity_log_request_id_idx;
DROP INDEX IF EXISTS fy_t17_2027.accounting_periods_tenant_id_status_idx;
DROP INDEX IF EXISTS fy_t17_2027.accounting_periods_tenant_id_fiscal_year_idx1;
DROP INDEX IF EXISTS fy_t17_2027.accounting_periods_tenant_id_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t17_2027.accounting_periods_start_date_end_date_idx;
DROP INDEX IF EXISTS fy_t16_2027.tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx;
DROP INDEX IF EXISTS fy_t16_2027.super_admins_username_idx;
DROP INDEX IF EXISTS fy_t16_2027.super_admins_is_active_idx;
DROP INDEX IF EXISTS fy_t16_2027.super_admins_email_idx;
DROP INDEX IF EXISTS fy_t16_2027.platform_tenants_subscription_end_idx;
DROP INDEX IF EXISTS fy_t16_2027.platform_tenants_status_idx;
DROP INDEX IF EXISTS fy_t16_2027.platform_tenants_slug_idx;
DROP INDEX IF EXISTS fy_t16_2027.platform_notifications_tenant_id_is_read_created_at_idx;
DROP INDEX IF EXISTS fy_t16_2027.platform_logs_target_type_target_id_idx;
DROP INDEX IF EXISTS fy_t16_2027.platform_logs_super_admin_id_created_at_idx;
DROP INDEX IF EXISTS fy_t16_2027.platform_logs_created_at_idx;
DROP INDEX IF EXISTS fy_t16_2027.platform_logs_action_created_at_idx;
DROP INDEX IF EXISTS fy_t16_2027.period_locks_tenant_id_period_type_period_value_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t16_2027.journal_entry_lines_cost_center_id_idx;
DROP INDEX IF EXISTS fy_t16_2027.journal_entry_lines_branch_id_idx;
DROP INDEX IF EXISTS fy_t16_2027.fixed_assets_tenant_id_idx;
DROP INDEX IF EXISTS fy_t16_2027.fixed_assets_asset_code_idx;
DROP INDEX IF EXISTS fy_t16_2027.fixed_asset_categories_tenant_id_idx;
DROP INDEX IF EXISTS fy_t16_2027.depreciation_entries_asset_id_entry_month_idx;
DROP INDEX IF EXISTS fy_t16_2027.annual_closing_batches_tenant_id_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t16_2027.annual_closing_approvals_super_admin_id_idx;
DROP INDEX IF EXISTS fy_t16_2027.annual_closing_approvals_batch_id_idx;
DROP INDEX IF EXISTS fy_t16_2027.activity_log_tenant_id_user_id_created_at_idx;
DROP INDEX IF EXISTS fy_t16_2027.activity_log_tenant_id_module_created_at_idx;
DROP INDEX IF EXISTS fy_t16_2027.activity_log_tenant_id_entity_type_entity_id_idx;
DROP INDEX IF EXISTS fy_t16_2027.activity_log_tenant_id_created_at_idx;
DROP INDEX IF EXISTS fy_t16_2027.activity_log_tenant_id_action_created_at_idx;
DROP INDEX IF EXISTS fy_t16_2027.activity_log_request_id_idx;
DROP INDEX IF EXISTS fy_t16_2027.accounting_periods_tenant_id_status_idx;
DROP INDEX IF EXISTS fy_t16_2027.accounting_periods_tenant_id_fiscal_year_idx1;
DROP INDEX IF EXISTS fy_t16_2027.accounting_periods_tenant_id_fiscal_year_idx;
DROP INDEX IF EXISTS fy_t16_2027.accounting_periods_start_date_end_date_idx;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_pkey;
ALTER TABLE IF EXISTS ONLY public.user_permissions DROP CONSTRAINT IF EXISTS user_permissions_pkey;
ALTER TABLE IF EXISTS ONLY public.user_permission_audit DROP CONSTRAINT IF EXISTS user_permission_audit_pkey;
ALTER TABLE IF EXISTS ONLY public.user_account_audit DROP CONSTRAINT IF EXISTS user_account_audit_pkey;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS uq_users_tenant_username;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS uq_users_tenant_email;
ALTER TABLE IF EXISTS ONLY public.user_permissions DROP CONSTRAINT IF EXISTS uq_user_permissions_tenant_user_module;
ALTER TABLE IF EXISTS ONLY public.tenants DROP CONSTRAINT IF EXISTS uq_tenants_slug;
ALTER TABLE IF EXISTS ONLY public.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS uq_tenant_fiscal_schemas_tenant_year;
ALTER TABLE IF EXISTS ONLY public.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS uq_tenant_fiscal_schemas_name;
ALTER TABLE IF EXISTS ONLY public.supplier_payments DROP CONSTRAINT IF EXISTS uq_supplier_payments_tenant_number;
ALTER TABLE IF EXISTS ONLY public.receipt_vouchers DROP CONSTRAINT IF EXISTS uq_receipt_vouchers_tenant_number;
ALTER TABLE IF EXISTS ONLY public.purchases DROP CONSTRAINT IF EXISTS uq_purchases_tenant_number;
ALTER TABLE IF EXISTS ONLY public.payment_vouchers DROP CONSTRAINT IF EXISTS uq_payment_vouchers_tenant_number;
ALTER TABLE IF EXISTS ONLY public.invoices DROP CONSTRAINT IF EXISTS uq_invoices_tenant_number;
ALTER TABLE IF EXISTS ONLY public.inventory_issues DROP CONSTRAINT IF EXISTS uq_inventory_issues_tenant_number;
ALTER TABLE IF EXISTS ONLY public.institution_settings DROP CONSTRAINT IF EXISTS uq_institution_settings_tenant;
ALTER TABLE IF EXISTS ONLY public.general_receipt_vouchers DROP CONSTRAINT IF EXISTS uq_general_receipt_vouchers_tenant_number;
ALTER TABLE IF EXISTS ONLY public.general_payment_vouchers DROP CONSTRAINT IF EXISTS uq_general_payment_vouchers_tenant_number;
ALTER TABLE IF EXISTS ONLY public.fixed_assets DROP CONSTRAINT IF EXISTS uq_fixed_assets_tenant_code;
ALTER TABLE IF EXISTS ONLY public.employees DROP CONSTRAINT IF EXISTS uq_employees_tenant_national_id;
ALTER TABLE IF EXISTS ONLY public.employee_salary_payments DROP CONSTRAINT IF EXISTS uq_employee_salary_payments_tenant_number;
ALTER TABLE IF EXISTS ONLY public.employee_salary_payments DROP CONSTRAINT IF EXISTS uq_employee_salary_payments_tenant_employee_month;
ALTER TABLE IF EXISTS ONLY public.employee_penalties DROP CONSTRAINT IF EXISTS uq_employee_penalties_tenant_number;
ALTER TABLE IF EXISTS ONLY public.employee_advances DROP CONSTRAINT IF EXISTS uq_employee_advances_tenant_number;
ALTER TABLE IF EXISTS ONLY public.depreciation_entries DROP CONSTRAINT IF EXISTS uq_depreciation_entries_asset_month;
ALTER TABLE IF EXISTS ONLY public.cash_network_transfers DROP CONSTRAINT IF EXISTS uq_cash_network_transfers_tenant_number;
ALTER TABLE IF EXISTS ONLY public.accounts DROP CONSTRAINT IF EXISTS uq_accounts_tenant_code;
ALTER TABLE IF EXISTS ONLY public.accounting_periods DROP CONSTRAINT IF EXISTS unique_tenant_period;
ALTER TABLE IF EXISTS ONLY public.fiscal_year_summary DROP CONSTRAINT IF EXISTS unique_tenant_fiscal_year;
ALTER TABLE IF EXISTS ONLY public.post_closing_tasks DROP CONSTRAINT IF EXISTS unique_batch_task;
ALTER TABLE IF EXISTS ONLY public.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS unique_batch_line_review;
ALTER TABLE IF EXISTS ONLY public.annual_closing_approvals DROP CONSTRAINT IF EXISTS unique_batch_approval;
ALTER TABLE IF EXISTS ONLY public.tenants DROP CONSTRAINT IF EXISTS tenants_pkey;
ALTER TABLE IF EXISTS ONLY public.tenant_storage_usage DROP CONSTRAINT IF EXISTS tenant_storage_usage_pkey;
ALTER TABLE IF EXISTS ONLY public.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_pkey;
ALTER TABLE IF EXISTS ONLY public.system_backups DROP CONSTRAINT IF EXISTS system_backups_pkey;
ALTER TABLE IF EXISTS ONLY public.suppliers DROP CONSTRAINT IF EXISTS suppliers_pkey;
ALTER TABLE IF EXISTS ONLY public.supplier_payments DROP CONSTRAINT IF EXISTS supplier_payments_pkey;
ALTER TABLE IF EXISTS ONLY public.super_admins DROP CONSTRAINT IF EXISTS super_admins_username_key;
ALTER TABLE IF EXISTS ONLY public.super_admins DROP CONSTRAINT IF EXISTS super_admins_pkey;
ALTER TABLE IF EXISTS ONLY public.super_admins DROP CONSTRAINT IF EXISTS super_admins_email_key;
ALTER TABLE IF EXISTS ONLY public.super_admin_sessions DROP CONSTRAINT IF EXISTS super_admin_sessions_pkey;
ALTER TABLE IF EXISTS ONLY public.stock_movements DROP CONSTRAINT IF EXISTS stock_movements_pkey;
ALTER TABLE IF EXISTS ONLY public.services DROP CONSTRAINT IF EXISTS services_pkey;
ALTER TABLE IF EXISTS ONLY public.security_events DROP CONSTRAINT IF EXISTS security_events_pkey;
ALTER TABLE IF EXISTS ONLY public.schema_snapshots DROP CONSTRAINT IF EXISTS schema_snapshots_pkey;
ALTER TABLE IF EXISTS ONLY public.remember_me_tokens DROP CONSTRAINT IF EXISTS remember_me_tokens_selector_key;
ALTER TABLE IF EXISTS ONLY public.remember_me_tokens DROP CONSTRAINT IF EXISTS remember_me_tokens_pkey;
ALTER TABLE IF EXISTS ONLY public.receipt_vouchers DROP CONSTRAINT IF EXISTS receipt_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY public.purchases DROP CONSTRAINT IF EXISTS purchases_pkey;
ALTER TABLE IF EXISTS ONLY public.purchase_items DROP CONSTRAINT IF EXISTS purchase_items_pkey;
ALTER TABLE IF EXISTS ONLY public.products DROP CONSTRAINT IF EXISTS products_pkey;
ALTER TABLE IF EXISTS ONLY public.post_closing_tasks DROP CONSTRAINT IF EXISTS post_closing_tasks_pkey;
ALTER TABLE IF EXISTS ONLY public.platform_tenants DROP CONSTRAINT IF EXISTS platform_tenants_slug_key;
ALTER TABLE IF EXISTS ONLY public.platform_tenants DROP CONSTRAINT IF EXISTS platform_tenants_pkey;
ALTER TABLE IF EXISTS ONLY public.platform_notifications DROP CONSTRAINT IF EXISTS platform_notifications_pkey;
ALTER TABLE IF EXISTS ONLY public.platform_logs DROP CONSTRAINT IF EXISTS platform_logs_pkey;
ALTER TABLE IF EXISTS ONLY public.period_unlock_requests DROP CONSTRAINT IF EXISTS period_unlock_requests_pkey;
ALTER TABLE IF EXISTS ONLY public.period_locks DROP CONSTRAINT IF EXISTS period_locks_pkey;
ALTER TABLE IF EXISTS ONLY public.payment_vouchers DROP CONSTRAINT IF EXISTS payment_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY public.migrations DROP CONSTRAINT IF EXISTS migrations_pkey;
ALTER TABLE IF EXISTS ONLY public.migration_tracker DROP CONSTRAINT IF EXISTS migration_tracker_pkey;
ALTER TABLE IF EXISTS ONLY public.journal_entry_lines DROP CONSTRAINT IF EXISTS journal_entry_lines_pkey;
ALTER TABLE IF EXISTS ONLY public.journal_entries DROP CONSTRAINT IF EXISTS journal_entries_pkey;
ALTER TABLE IF EXISTS ONLY public.invoices DROP CONSTRAINT IF EXISTS invoices_pkey;
ALTER TABLE IF EXISTS ONLY public.invoice_items DROP CONSTRAINT IF EXISTS invoice_items_pkey;
ALTER TABLE IF EXISTS ONLY public.inventory_issues DROP CONSTRAINT IF EXISTS inventory_issues_pkey;
ALTER TABLE IF EXISTS ONLY public.inventory_issue_items DROP CONSTRAINT IF EXISTS inventory_issue_items_pkey;
ALTER TABLE IF EXISTS ONLY public.institution_settings DROP CONSTRAINT IF EXISTS institution_settings_pkey;
ALTER TABLE IF EXISTS ONLY public.impersonation_log DROP CONSTRAINT IF EXISTS impersonation_log_pkey;
ALTER TABLE IF EXISTS ONLY public.general_receipt_vouchers DROP CONSTRAINT IF EXISTS general_receipt_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY public.general_payment_vouchers DROP CONSTRAINT IF EXISTS general_payment_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY public.fixed_assets DROP CONSTRAINT IF EXISTS fixed_assets_pkey;
ALTER TABLE IF EXISTS ONLY public.fixed_asset_movements DROP CONSTRAINT IF EXISTS fixed_asset_movements_pkey;
ALTER TABLE IF EXISTS ONLY public.fixed_asset_categories DROP CONSTRAINT IF EXISTS fixed_asset_categories_pkey;
ALTER TABLE IF EXISTS ONLY public.fiscal_year_summary DROP CONSTRAINT IF EXISTS fiscal_year_summary_pkey;
ALTER TABLE IF EXISTS ONLY public.expenses DROP CONSTRAINT IF EXISTS expenses_pkey;
ALTER TABLE IF EXISTS ONLY public.expense_categories DROP CONSTRAINT IF EXISTS expense_categories_pkey;
ALTER TABLE IF EXISTS ONLY public.employees DROP CONSTRAINT IF EXISTS employees_pkey;
ALTER TABLE IF EXISTS ONLY public.employee_salary_penalty_settlements DROP CONSTRAINT IF EXISTS employee_salary_penalty_settlements_pkey;
ALTER TABLE IF EXISTS ONLY public.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_pkey;
ALTER TABLE IF EXISTS ONLY public.employee_salary_advance_settlements DROP CONSTRAINT IF EXISTS employee_salary_advance_settlements_pkey;
ALTER TABLE IF EXISTS ONLY public.employee_penalties DROP CONSTRAINT IF EXISTS employee_penalties_pkey;
ALTER TABLE IF EXISTS ONLY public.employee_commissions DROP CONSTRAINT IF EXISTS employee_commissions_pkey;
ALTER TABLE IF EXISTS ONLY public.employee_advances DROP CONSTRAINT IF EXISTS employee_advances_pkey;
ALTER TABLE IF EXISTS ONLY public.depreciation_entries DROP CONSTRAINT IF EXISTS depreciation_entries_pkey;
ALTER TABLE IF EXISTS ONLY public.departments DROP CONSTRAINT IF EXISTS departments_pkey;
ALTER TABLE IF EXISTS ONLY public.customers DROP CONSTRAINT IF EXISTS customers_pkey;
ALTER TABLE IF EXISTS ONLY public.customer_payments DROP CONSTRAINT IF EXISTS customer_payments_pkey;
ALTER TABLE IF EXISTS ONLY public.customer_cars DROP CONSTRAINT IF EXISTS customer_cars_pkey;
ALTER TABLE IF EXISTS ONLY public.cash_network_transfers DROP CONSTRAINT IF EXISTS cash_network_transfers_pkey;
ALTER TABLE IF EXISTS ONLY public.annual_closing_steps DROP CONSTRAINT IF EXISTS annual_closing_steps_pkey;
ALTER TABLE IF EXISTS ONLY public.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS annual_closing_sample_reviews_pkey;
ALTER TABLE IF EXISTS ONLY public.annual_closing_entries DROP CONSTRAINT IF EXISTS annual_closing_entries_pkey;
ALTER TABLE IF EXISTS ONLY public.annual_closing_batches DROP CONSTRAINT IF EXISTS annual_closing_batches_pkey;
ALTER TABLE IF EXISTS ONLY public.annual_closing_approvals DROP CONSTRAINT IF EXISTS annual_closing_approvals_pkey;
ALTER TABLE IF EXISTS ONLY public.activity_log DROP CONSTRAINT IF EXISTS activity_log_pkey;
ALTER TABLE IF EXISTS ONLY public.accounts DROP CONSTRAINT IF EXISTS accounts_pkey;
ALTER TABLE IF EXISTS ONLY public.accounting_periods DROP CONSTRAINT IF EXISTS accounting_periods_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.users DROP CONSTRAINT IF EXISTS users_tenant_id_username_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.users DROP CONSTRAINT IF EXISTS users_tenant_id_email_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.users DROP CONSTRAINT IF EXISTS users_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.user_permissions DROP CONSTRAINT IF EXISTS user_permissions_tenant_id_user_id_module_key_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.user_permissions DROP CONSTRAINT IF EXISTS user_permissions_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.user_permission_audit DROP CONSTRAINT IF EXISTS user_permission_audit_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.user_account_audit DROP CONSTRAINT IF EXISTS user_account_audit_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.tenants DROP CONSTRAINT IF EXISTS tenants_slug_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.tenants DROP CONSTRAINT IF EXISTS tenants_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_tenant_id_fiscal_year_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_schema_name_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.system_backups DROP CONSTRAINT IF EXISTS system_backups_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.suppliers DROP CONSTRAINT IF EXISTS suppliers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.supplier_payments DROP CONSTRAINT IF EXISTS supplier_payments_tenant_id_payment_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.supplier_payments DROP CONSTRAINT IF EXISTS supplier_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_username_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_email_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.stock_movements DROP CONSTRAINT IF EXISTS stock_movements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.services DROP CONSTRAINT IF EXISTS services_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.remember_me_tokens DROP CONSTRAINT IF EXISTS remember_me_tokens_selector_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.remember_me_tokens DROP CONSTRAINT IF EXISTS remember_me_tokens_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.receipt_vouchers DROP CONSTRAINT IF EXISTS receipt_vouchers_tenant_id_receipt_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.receipt_vouchers DROP CONSTRAINT IF EXISTS receipt_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.purchases DROP CONSTRAINT IF EXISTS purchases_tenant_id_purchase_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.purchases DROP CONSTRAINT IF EXISTS purchases_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.purchase_items DROP CONSTRAINT IF EXISTS purchase_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.products DROP CONSTRAINT IF EXISTS products_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.post_closing_tasks DROP CONSTRAINT IF EXISTS post_closing_tasks_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.post_closing_tasks DROP CONSTRAINT IF EXISTS post_closing_tasks_batch_id_task_key_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.platform_tenants DROP CONSTRAINT IF EXISTS platform_tenants_slug_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.platform_tenants DROP CONSTRAINT IF EXISTS platform_tenants_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.platform_notifications DROP CONSTRAINT IF EXISTS platform_notifications_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.platform_logs DROP CONSTRAINT IF EXISTS platform_logs_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.period_unlock_requests DROP CONSTRAINT IF EXISTS period_unlock_requests_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.period_locks DROP CONSTRAINT IF EXISTS period_locks_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.payment_vouchers DROP CONSTRAINT IF EXISTS payment_vouchers_tenant_id_voucher_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.payment_vouchers DROP CONSTRAINT IF EXISTS payment_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.migrations DROP CONSTRAINT IF EXISTS migrations_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.journal_entry_lines DROP CONSTRAINT IF EXISTS journal_entry_lines_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.journal_entries DROP CONSTRAINT IF EXISTS journal_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.invoices DROP CONSTRAINT IF EXISTS invoices_tenant_id_invoice_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.invoices DROP CONSTRAINT IF EXISTS invoices_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.invoice_items DROP CONSTRAINT IF EXISTS invoice_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.inventory_issues DROP CONSTRAINT IF EXISTS inventory_issues_tenant_id_issue_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.inventory_issues DROP CONSTRAINT IF EXISTS inventory_issues_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.inventory_issue_items DROP CONSTRAINT IF EXISTS inventory_issue_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.institution_settings DROP CONSTRAINT IF EXISTS institution_settings_tenant_id_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.institution_settings DROP CONSTRAINT IF EXISTS institution_settings_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.general_receipt_vouchers DROP CONSTRAINT IF EXISTS general_receipt_vouchers_tenant_id_receipt_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.general_receipt_vouchers DROP CONSTRAINT IF EXISTS general_receipt_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.general_payment_vouchers DROP CONSTRAINT IF EXISTS general_payment_vouchers_tenant_id_voucher_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.general_payment_vouchers DROP CONSTRAINT IF EXISTS general_payment_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.fixed_assets DROP CONSTRAINT IF EXISTS fixed_assets_tenant_id_asset_code_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.fixed_assets DROP CONSTRAINT IF EXISTS fixed_assets_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.fixed_asset_movements DROP CONSTRAINT IF EXISTS fixed_asset_movements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.fixed_asset_categories DROP CONSTRAINT IF EXISTS fixed_asset_categories_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.expenses DROP CONSTRAINT IF EXISTS expenses_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.expense_categories DROP CONSTRAINT IF EXISTS expense_categories_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employees DROP CONSTRAINT IF EXISTS employees_tenant_id_national_id_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employees DROP CONSTRAINT IF EXISTS employees_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employee_salary_penalty_settlements DROP CONSTRAINT IF EXISTS employee_salary_penalty_settlements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_tenant_id_payroll_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_tenant_id_employee_id_payroll_mont_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employee_salary_advance_settlements DROP CONSTRAINT IF EXISTS employee_salary_advance_settlements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employee_penalties DROP CONSTRAINT IF EXISTS employee_penalties_tenant_id_penalty_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employee_penalties DROP CONSTRAINT IF EXISTS employee_penalties_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employee_commissions DROP CONSTRAINT IF EXISTS employee_commissions_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employee_advances DROP CONSTRAINT IF EXISTS employee_advances_tenant_id_advance_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.employee_advances DROP CONSTRAINT IF EXISTS employee_advances_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.depreciation_entries DROP CONSTRAINT IF EXISTS depreciation_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.depreciation_entries DROP CONSTRAINT IF EXISTS depreciation_entries_asset_id_entry_month_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.departments DROP CONSTRAINT IF EXISTS departments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.customers DROP CONSTRAINT IF EXISTS customers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.customer_payments DROP CONSTRAINT IF EXISTS customer_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.customer_cars DROP CONSTRAINT IF EXISTS customer_cars_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.cash_network_transfers DROP CONSTRAINT IF EXISTS cash_network_transfers_tenant_id_transfer_number_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.cash_network_transfers DROP CONSTRAINT IF EXISTS cash_network_transfers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.annual_closing_steps DROP CONSTRAINT IF EXISTS annual_closing_steps_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS annual_closing_sample_reviews_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS annual_closing_sample_reviews_batch_id_entry_line_id_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.annual_closing_entries DROP CONSTRAINT IF EXISTS annual_closing_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.annual_closing_batches DROP CONSTRAINT IF EXISTS annual_closing_batches_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.annual_closing_approvals DROP CONSTRAINT IF EXISTS annual_closing_approvals_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.annual_closing_approvals DROP CONSTRAINT IF EXISTS annual_closing_approvals_batch_id_approver_type_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.activity_log DROP CONSTRAINT IF EXISTS activity_log_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.accounts DROP CONSTRAINT IF EXISTS accounts_tenant_id_account_code_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.accounts DROP CONSTRAINT IF EXISTS accounts_pkey;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.accounting_periods DROP CONSTRAINT IF EXISTS accounting_periods_tenant_id_fiscal_year_period_type_period_key;
ALTER TABLE IF EXISTS ONLY fy_t4_2027.accounting_periods DROP CONSTRAINT IF EXISTS accounting_periods_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.users DROP CONSTRAINT IF EXISTS users_tenant_id_username_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.users DROP CONSTRAINT IF EXISTS users_tenant_id_email_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.users DROP CONSTRAINT IF EXISTS users_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.user_permissions DROP CONSTRAINT IF EXISTS user_permissions_tenant_id_user_id_module_key_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.user_permissions DROP CONSTRAINT IF EXISTS user_permissions_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.user_permission_audit DROP CONSTRAINT IF EXISTS user_permission_audit_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.user_account_audit DROP CONSTRAINT IF EXISTS user_account_audit_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.tenants DROP CONSTRAINT IF EXISTS tenants_slug_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.tenants DROP CONSTRAINT IF EXISTS tenants_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_tenant_id_fiscal_year_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_schema_name_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.system_backups DROP CONSTRAINT IF EXISTS system_backups_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.suppliers DROP CONSTRAINT IF EXISTS suppliers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.supplier_payments DROP CONSTRAINT IF EXISTS supplier_payments_tenant_id_payment_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.supplier_payments DROP CONSTRAINT IF EXISTS supplier_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_username_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_email_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.stock_movements DROP CONSTRAINT IF EXISTS stock_movements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.services DROP CONSTRAINT IF EXISTS services_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.remember_me_tokens DROP CONSTRAINT IF EXISTS remember_me_tokens_selector_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.remember_me_tokens DROP CONSTRAINT IF EXISTS remember_me_tokens_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.receipt_vouchers DROP CONSTRAINT IF EXISTS receipt_vouchers_tenant_id_receipt_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.receipt_vouchers DROP CONSTRAINT IF EXISTS receipt_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.purchases DROP CONSTRAINT IF EXISTS purchases_tenant_id_purchase_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.purchases DROP CONSTRAINT IF EXISTS purchases_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.purchase_items DROP CONSTRAINT IF EXISTS purchase_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.products DROP CONSTRAINT IF EXISTS products_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.post_closing_tasks DROP CONSTRAINT IF EXISTS post_closing_tasks_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.post_closing_tasks DROP CONSTRAINT IF EXISTS post_closing_tasks_batch_id_task_key_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.platform_tenants DROP CONSTRAINT IF EXISTS platform_tenants_slug_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.platform_tenants DROP CONSTRAINT IF EXISTS platform_tenants_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.platform_notifications DROP CONSTRAINT IF EXISTS platform_notifications_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.platform_logs DROP CONSTRAINT IF EXISTS platform_logs_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.period_unlock_requests DROP CONSTRAINT IF EXISTS period_unlock_requests_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.period_locks DROP CONSTRAINT IF EXISTS period_locks_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.payment_vouchers DROP CONSTRAINT IF EXISTS payment_vouchers_tenant_id_voucher_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.payment_vouchers DROP CONSTRAINT IF EXISTS payment_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.migrations DROP CONSTRAINT IF EXISTS migrations_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.journal_entry_lines DROP CONSTRAINT IF EXISTS journal_entry_lines_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.journal_entries DROP CONSTRAINT IF EXISTS journal_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.invoices DROP CONSTRAINT IF EXISTS invoices_tenant_id_invoice_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.invoices DROP CONSTRAINT IF EXISTS invoices_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.invoice_items DROP CONSTRAINT IF EXISTS invoice_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.inventory_issues DROP CONSTRAINT IF EXISTS inventory_issues_tenant_id_issue_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.inventory_issues DROP CONSTRAINT IF EXISTS inventory_issues_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.inventory_issue_items DROP CONSTRAINT IF EXISTS inventory_issue_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.institution_settings DROP CONSTRAINT IF EXISTS institution_settings_tenant_id_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.institution_settings DROP CONSTRAINT IF EXISTS institution_settings_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.general_receipt_vouchers DROP CONSTRAINT IF EXISTS general_receipt_vouchers_tenant_id_receipt_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.general_receipt_vouchers DROP CONSTRAINT IF EXISTS general_receipt_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.general_payment_vouchers DROP CONSTRAINT IF EXISTS general_payment_vouchers_tenant_id_voucher_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.general_payment_vouchers DROP CONSTRAINT IF EXISTS general_payment_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.fixed_assets DROP CONSTRAINT IF EXISTS fixed_assets_tenant_id_asset_code_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.fixed_assets DROP CONSTRAINT IF EXISTS fixed_assets_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.fixed_asset_movements DROP CONSTRAINT IF EXISTS fixed_asset_movements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.fixed_asset_categories DROP CONSTRAINT IF EXISTS fixed_asset_categories_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.expenses DROP CONSTRAINT IF EXISTS expenses_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.expense_categories DROP CONSTRAINT IF EXISTS expense_categories_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employees DROP CONSTRAINT IF EXISTS employees_tenant_id_national_id_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employees DROP CONSTRAINT IF EXISTS employees_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employee_salary_penalty_settlements DROP CONSTRAINT IF EXISTS employee_salary_penalty_settlements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_tenant_id_payroll_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_tenant_id_employee_id_payroll_mont_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employee_salary_advance_settlements DROP CONSTRAINT IF EXISTS employee_salary_advance_settlements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employee_penalties DROP CONSTRAINT IF EXISTS employee_penalties_tenant_id_penalty_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employee_penalties DROP CONSTRAINT IF EXISTS employee_penalties_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employee_commissions DROP CONSTRAINT IF EXISTS employee_commissions_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employee_advances DROP CONSTRAINT IF EXISTS employee_advances_tenant_id_advance_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.employee_advances DROP CONSTRAINT IF EXISTS employee_advances_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.depreciation_entries DROP CONSTRAINT IF EXISTS depreciation_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.depreciation_entries DROP CONSTRAINT IF EXISTS depreciation_entries_asset_id_entry_month_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.departments DROP CONSTRAINT IF EXISTS departments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.customers DROP CONSTRAINT IF EXISTS customers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.customer_payments DROP CONSTRAINT IF EXISTS customer_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.customer_cars DROP CONSTRAINT IF EXISTS customer_cars_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.cash_network_transfers DROP CONSTRAINT IF EXISTS cash_network_transfers_tenant_id_transfer_number_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.cash_network_transfers DROP CONSTRAINT IF EXISTS cash_network_transfers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.annual_closing_steps DROP CONSTRAINT IF EXISTS annual_closing_steps_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS annual_closing_sample_reviews_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS annual_closing_sample_reviews_batch_id_entry_line_id_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.annual_closing_entries DROP CONSTRAINT IF EXISTS annual_closing_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.annual_closing_batches DROP CONSTRAINT IF EXISTS annual_closing_batches_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.annual_closing_approvals DROP CONSTRAINT IF EXISTS annual_closing_approvals_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.annual_closing_approvals DROP CONSTRAINT IF EXISTS annual_closing_approvals_batch_id_approver_type_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.activity_log DROP CONSTRAINT IF EXISTS activity_log_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.accounts DROP CONSTRAINT IF EXISTS accounts_tenant_id_account_code_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.accounts DROP CONSTRAINT IF EXISTS accounts_pkey;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.accounting_periods DROP CONSTRAINT IF EXISTS accounting_periods_tenant_id_fiscal_year_period_type_period_key;
ALTER TABLE IF EXISTS ONLY fy_t18_2027.accounting_periods DROP CONSTRAINT IF EXISTS accounting_periods_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.users DROP CONSTRAINT IF EXISTS users_tenant_id_username_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.users DROP CONSTRAINT IF EXISTS users_tenant_id_email_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.users DROP CONSTRAINT IF EXISTS users_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.user_permissions DROP CONSTRAINT IF EXISTS user_permissions_tenant_id_user_id_module_key_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.user_permissions DROP CONSTRAINT IF EXISTS user_permissions_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.user_permission_audit DROP CONSTRAINT IF EXISTS user_permission_audit_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.user_account_audit DROP CONSTRAINT IF EXISTS user_account_audit_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.tenants DROP CONSTRAINT IF EXISTS tenants_slug_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.tenants DROP CONSTRAINT IF EXISTS tenants_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_tenant_id_fiscal_year_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_schema_name_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.system_backups DROP CONSTRAINT IF EXISTS system_backups_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.suppliers DROP CONSTRAINT IF EXISTS suppliers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.supplier_payments DROP CONSTRAINT IF EXISTS supplier_payments_tenant_id_payment_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.supplier_payments DROP CONSTRAINT IF EXISTS supplier_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_username_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_email_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.stock_movements DROP CONSTRAINT IF EXISTS stock_movements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.services DROP CONSTRAINT IF EXISTS services_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.remember_me_tokens DROP CONSTRAINT IF EXISTS remember_me_tokens_selector_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.remember_me_tokens DROP CONSTRAINT IF EXISTS remember_me_tokens_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.receipt_vouchers DROP CONSTRAINT IF EXISTS receipt_vouchers_tenant_id_receipt_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.receipt_vouchers DROP CONSTRAINT IF EXISTS receipt_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.purchases DROP CONSTRAINT IF EXISTS purchases_tenant_id_purchase_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.purchases DROP CONSTRAINT IF EXISTS purchases_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.purchase_items DROP CONSTRAINT IF EXISTS purchase_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.products DROP CONSTRAINT IF EXISTS products_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.post_closing_tasks DROP CONSTRAINT IF EXISTS post_closing_tasks_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.post_closing_tasks DROP CONSTRAINT IF EXISTS post_closing_tasks_batch_id_task_key_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.platform_tenants DROP CONSTRAINT IF EXISTS platform_tenants_slug_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.platform_tenants DROP CONSTRAINT IF EXISTS platform_tenants_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.platform_notifications DROP CONSTRAINT IF EXISTS platform_notifications_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.platform_logs DROP CONSTRAINT IF EXISTS platform_logs_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.period_unlock_requests DROP CONSTRAINT IF EXISTS period_unlock_requests_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.period_locks DROP CONSTRAINT IF EXISTS period_locks_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.payment_vouchers DROP CONSTRAINT IF EXISTS payment_vouchers_tenant_id_voucher_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.payment_vouchers DROP CONSTRAINT IF EXISTS payment_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.migrations DROP CONSTRAINT IF EXISTS migrations_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.journal_entry_lines DROP CONSTRAINT IF EXISTS journal_entry_lines_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.journal_entries DROP CONSTRAINT IF EXISTS journal_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.invoices DROP CONSTRAINT IF EXISTS invoices_tenant_id_invoice_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.invoices DROP CONSTRAINT IF EXISTS invoices_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.invoice_items DROP CONSTRAINT IF EXISTS invoice_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.inventory_issues DROP CONSTRAINT IF EXISTS inventory_issues_tenant_id_issue_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.inventory_issues DROP CONSTRAINT IF EXISTS inventory_issues_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.inventory_issue_items DROP CONSTRAINT IF EXISTS inventory_issue_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.institution_settings DROP CONSTRAINT IF EXISTS institution_settings_tenant_id_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.institution_settings DROP CONSTRAINT IF EXISTS institution_settings_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.general_receipt_vouchers DROP CONSTRAINT IF EXISTS general_receipt_vouchers_tenant_id_receipt_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.general_receipt_vouchers DROP CONSTRAINT IF EXISTS general_receipt_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.general_payment_vouchers DROP CONSTRAINT IF EXISTS general_payment_vouchers_tenant_id_voucher_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.general_payment_vouchers DROP CONSTRAINT IF EXISTS general_payment_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.fixed_assets DROP CONSTRAINT IF EXISTS fixed_assets_tenant_id_asset_code_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.fixed_assets DROP CONSTRAINT IF EXISTS fixed_assets_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.fixed_asset_movements DROP CONSTRAINT IF EXISTS fixed_asset_movements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.fixed_asset_categories DROP CONSTRAINT IF EXISTS fixed_asset_categories_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.expenses DROP CONSTRAINT IF EXISTS expenses_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.expense_categories DROP CONSTRAINT IF EXISTS expense_categories_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employees DROP CONSTRAINT IF EXISTS employees_tenant_id_national_id_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employees DROP CONSTRAINT IF EXISTS employees_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employee_salary_penalty_settlements DROP CONSTRAINT IF EXISTS employee_salary_penalty_settlements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_tenant_id_payroll_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_tenant_id_employee_id_payroll_mont_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employee_salary_advance_settlements DROP CONSTRAINT IF EXISTS employee_salary_advance_settlements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employee_penalties DROP CONSTRAINT IF EXISTS employee_penalties_tenant_id_penalty_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employee_penalties DROP CONSTRAINT IF EXISTS employee_penalties_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employee_commissions DROP CONSTRAINT IF EXISTS employee_commissions_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employee_advances DROP CONSTRAINT IF EXISTS employee_advances_tenant_id_advance_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.employee_advances DROP CONSTRAINT IF EXISTS employee_advances_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.depreciation_entries DROP CONSTRAINT IF EXISTS depreciation_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.depreciation_entries DROP CONSTRAINT IF EXISTS depreciation_entries_asset_id_entry_month_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.departments DROP CONSTRAINT IF EXISTS departments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.customers DROP CONSTRAINT IF EXISTS customers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.customer_payments DROP CONSTRAINT IF EXISTS customer_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.customer_cars DROP CONSTRAINT IF EXISTS customer_cars_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.cash_network_transfers DROP CONSTRAINT IF EXISTS cash_network_transfers_tenant_id_transfer_number_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.cash_network_transfers DROP CONSTRAINT IF EXISTS cash_network_transfers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.annual_closing_steps DROP CONSTRAINT IF EXISTS annual_closing_steps_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS annual_closing_sample_reviews_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS annual_closing_sample_reviews_batch_id_entry_line_id_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.annual_closing_entries DROP CONSTRAINT IF EXISTS annual_closing_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.annual_closing_batches DROP CONSTRAINT IF EXISTS annual_closing_batches_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.annual_closing_approvals DROP CONSTRAINT IF EXISTS annual_closing_approvals_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.annual_closing_approvals DROP CONSTRAINT IF EXISTS annual_closing_approvals_batch_id_approver_type_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.activity_log DROP CONSTRAINT IF EXISTS activity_log_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.accounts DROP CONSTRAINT IF EXISTS accounts_tenant_id_account_code_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.accounts DROP CONSTRAINT IF EXISTS accounts_pkey;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.accounting_periods DROP CONSTRAINT IF EXISTS accounting_periods_tenant_id_fiscal_year_period_type_period_key;
ALTER TABLE IF EXISTS ONLY fy_t17_2027.accounting_periods DROP CONSTRAINT IF EXISTS accounting_periods_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.users DROP CONSTRAINT IF EXISTS users_tenant_id_username_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.users DROP CONSTRAINT IF EXISTS users_tenant_id_email_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.users DROP CONSTRAINT IF EXISTS users_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.user_permissions DROP CONSTRAINT IF EXISTS user_permissions_tenant_id_user_id_module_key_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.user_permissions DROP CONSTRAINT IF EXISTS user_permissions_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.user_permission_audit DROP CONSTRAINT IF EXISTS user_permission_audit_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.user_account_audit DROP CONSTRAINT IF EXISTS user_account_audit_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.tenants DROP CONSTRAINT IF EXISTS tenants_slug_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.tenants DROP CONSTRAINT IF EXISTS tenants_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_tenant_id_fiscal_year_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_schema_name_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.tenant_fiscal_schemas DROP CONSTRAINT IF EXISTS tenant_fiscal_schemas_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.system_backups DROP CONSTRAINT IF EXISTS system_backups_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.suppliers DROP CONSTRAINT IF EXISTS suppliers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.supplier_payments DROP CONSTRAINT IF EXISTS supplier_payments_tenant_id_payment_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.supplier_payments DROP CONSTRAINT IF EXISTS supplier_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_username_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.super_admins DROP CONSTRAINT IF EXISTS super_admins_email_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.stock_movements DROP CONSTRAINT IF EXISTS stock_movements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.services DROP CONSTRAINT IF EXISTS services_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.remember_me_tokens DROP CONSTRAINT IF EXISTS remember_me_tokens_selector_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.remember_me_tokens DROP CONSTRAINT IF EXISTS remember_me_tokens_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.receipt_vouchers DROP CONSTRAINT IF EXISTS receipt_vouchers_tenant_id_receipt_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.receipt_vouchers DROP CONSTRAINT IF EXISTS receipt_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.purchases DROP CONSTRAINT IF EXISTS purchases_tenant_id_purchase_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.purchases DROP CONSTRAINT IF EXISTS purchases_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.purchase_items DROP CONSTRAINT IF EXISTS purchase_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.products DROP CONSTRAINT IF EXISTS products_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.post_closing_tasks DROP CONSTRAINT IF EXISTS post_closing_tasks_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.post_closing_tasks DROP CONSTRAINT IF EXISTS post_closing_tasks_batch_id_task_key_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.platform_tenants DROP CONSTRAINT IF EXISTS platform_tenants_slug_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.platform_tenants DROP CONSTRAINT IF EXISTS platform_tenants_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.platform_notifications DROP CONSTRAINT IF EXISTS platform_notifications_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.platform_logs DROP CONSTRAINT IF EXISTS platform_logs_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.period_unlock_requests DROP CONSTRAINT IF EXISTS period_unlock_requests_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.period_locks DROP CONSTRAINT IF EXISTS period_locks_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.payment_vouchers DROP CONSTRAINT IF EXISTS payment_vouchers_tenant_id_voucher_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.payment_vouchers DROP CONSTRAINT IF EXISTS payment_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.migrations DROP CONSTRAINT IF EXISTS migrations_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.journal_entry_lines DROP CONSTRAINT IF EXISTS journal_entry_lines_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.journal_entries DROP CONSTRAINT IF EXISTS journal_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.invoices DROP CONSTRAINT IF EXISTS invoices_tenant_id_invoice_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.invoices DROP CONSTRAINT IF EXISTS invoices_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.invoice_items DROP CONSTRAINT IF EXISTS invoice_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.inventory_issues DROP CONSTRAINT IF EXISTS inventory_issues_tenant_id_issue_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.inventory_issues DROP CONSTRAINT IF EXISTS inventory_issues_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.inventory_issue_items DROP CONSTRAINT IF EXISTS inventory_issue_items_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.institution_settings DROP CONSTRAINT IF EXISTS institution_settings_tenant_id_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.institution_settings DROP CONSTRAINT IF EXISTS institution_settings_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.general_receipt_vouchers DROP CONSTRAINT IF EXISTS general_receipt_vouchers_tenant_id_receipt_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.general_receipt_vouchers DROP CONSTRAINT IF EXISTS general_receipt_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.general_payment_vouchers DROP CONSTRAINT IF EXISTS general_payment_vouchers_tenant_id_voucher_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.general_payment_vouchers DROP CONSTRAINT IF EXISTS general_payment_vouchers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.fixed_assets DROP CONSTRAINT IF EXISTS fixed_assets_tenant_id_asset_code_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.fixed_assets DROP CONSTRAINT IF EXISTS fixed_assets_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.fixed_asset_movements DROP CONSTRAINT IF EXISTS fixed_asset_movements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.fixed_asset_categories DROP CONSTRAINT IF EXISTS fixed_asset_categories_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.expenses DROP CONSTRAINT IF EXISTS expenses_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.expense_categories DROP CONSTRAINT IF EXISTS expense_categories_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employees DROP CONSTRAINT IF EXISTS employees_tenant_id_national_id_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employees DROP CONSTRAINT IF EXISTS employees_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employee_salary_penalty_settlements DROP CONSTRAINT IF EXISTS employee_salary_penalty_settlements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_tenant_id_payroll_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_tenant_id_employee_id_payroll_mont_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employee_salary_payments DROP CONSTRAINT IF EXISTS employee_salary_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employee_salary_advance_settlements DROP CONSTRAINT IF EXISTS employee_salary_advance_settlements_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employee_penalties DROP CONSTRAINT IF EXISTS employee_penalties_tenant_id_penalty_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employee_penalties DROP CONSTRAINT IF EXISTS employee_penalties_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employee_commissions DROP CONSTRAINT IF EXISTS employee_commissions_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employee_advances DROP CONSTRAINT IF EXISTS employee_advances_tenant_id_advance_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.employee_advances DROP CONSTRAINT IF EXISTS employee_advances_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.depreciation_entries DROP CONSTRAINT IF EXISTS depreciation_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.depreciation_entries DROP CONSTRAINT IF EXISTS depreciation_entries_asset_id_entry_month_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.departments DROP CONSTRAINT IF EXISTS departments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.customers DROP CONSTRAINT IF EXISTS customers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.customer_payments DROP CONSTRAINT IF EXISTS customer_payments_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.customer_cars DROP CONSTRAINT IF EXISTS customer_cars_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.cash_network_transfers DROP CONSTRAINT IF EXISTS cash_network_transfers_tenant_id_transfer_number_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.cash_network_transfers DROP CONSTRAINT IF EXISTS cash_network_transfers_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.annual_closing_steps DROP CONSTRAINT IF EXISTS annual_closing_steps_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS annual_closing_sample_reviews_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.annual_closing_sample_reviews DROP CONSTRAINT IF EXISTS annual_closing_sample_reviews_batch_id_entry_line_id_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.annual_closing_entries DROP CONSTRAINT IF EXISTS annual_closing_entries_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.annual_closing_batches DROP CONSTRAINT IF EXISTS annual_closing_batches_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.annual_closing_approvals DROP CONSTRAINT IF EXISTS annual_closing_approvals_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.annual_closing_approvals DROP CONSTRAINT IF EXISTS annual_closing_approvals_batch_id_approver_type_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.activity_log DROP CONSTRAINT IF EXISTS activity_log_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.accounts DROP CONSTRAINT IF EXISTS accounts_tenant_id_account_code_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.accounts DROP CONSTRAINT IF EXISTS accounts_pkey;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.accounting_periods DROP CONSTRAINT IF EXISTS accounting_periods_tenant_id_fiscal_year_period_type_period_key;
ALTER TABLE IF EXISTS ONLY fy_t16_2027.accounting_periods DROP CONSTRAINT IF EXISTS accounting_periods_pkey;
ALTER TABLE IF EXISTS public.users ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.user_permissions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.user_permission_audit ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.user_account_audit ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.tenants ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.tenant_storage_usage ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.tenant_fiscal_schemas ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.system_backups ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.suppliers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.supplier_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.super_admins ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.super_admin_sessions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.stock_movements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.services ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.security_events ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.schema_snapshots ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.remember_me_tokens ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.receipt_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.purchases ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.purchase_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.products ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.post_closing_tasks ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.platform_tenants ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.platform_notifications ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.platform_logs ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.period_unlock_requests ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.period_locks ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.payment_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.migrations ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.migration_tracker ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.journal_entry_lines ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.journal_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.invoices ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.invoice_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.inventory_issues ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.inventory_issue_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.institution_settings ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.impersonation_log ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.general_receipt_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.general_payment_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.fixed_assets ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.fixed_asset_movements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.fixed_asset_categories ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.fiscal_year_summary ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.expenses ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.expense_categories ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.employees ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.employee_salary_penalty_settlements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.employee_salary_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.employee_salary_advance_settlements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.employee_penalties ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.employee_commissions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.employee_advances ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.depreciation_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.departments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.customers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.customer_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.customer_cars ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.cash_network_transfers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.annual_closing_steps ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.annual_closing_sample_reviews ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.annual_closing_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.annual_closing_batches ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.annual_closing_approvals ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.activity_log ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.accounts ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.accounting_periods ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.users ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.user_permissions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.user_permission_audit ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.user_account_audit ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.tenants ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.tenant_fiscal_schemas ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.system_backups ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.suppliers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.supplier_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.super_admins ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.stock_movements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.services ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.remember_me_tokens ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.receipt_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.purchases ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.purchase_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.products ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.post_closing_tasks ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.platform_tenants ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.platform_notifications ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.platform_logs ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.period_unlock_requests ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.period_locks ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.payment_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.migrations ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.journal_entry_lines ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.journal_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.invoices ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.invoice_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.inventory_issues ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.inventory_issue_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.institution_settings ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.general_receipt_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.general_payment_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.fixed_assets ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.fixed_asset_movements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.fixed_asset_categories ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.expenses ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.expense_categories ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.employees ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.employee_salary_penalty_settlements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.employee_salary_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.employee_salary_advance_settlements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.employee_penalties ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.employee_commissions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.employee_advances ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.depreciation_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.departments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.customers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.customer_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.customer_cars ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.cash_network_transfers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.annual_closing_steps ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.annual_closing_sample_reviews ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.annual_closing_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.annual_closing_batches ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.annual_closing_approvals ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.activity_log ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.accounts ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t4_2027.accounting_periods ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.users ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.user_permissions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.user_permission_audit ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.user_account_audit ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.tenants ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.tenant_fiscal_schemas ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.system_backups ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.suppliers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.supplier_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.super_admins ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.stock_movements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.services ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.remember_me_tokens ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.receipt_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.purchases ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.purchase_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.products ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.post_closing_tasks ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.platform_tenants ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.platform_notifications ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.platform_logs ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.period_unlock_requests ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.period_locks ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.payment_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.migrations ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.journal_entry_lines ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.journal_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.invoices ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.invoice_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.inventory_issues ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.inventory_issue_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.institution_settings ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.general_receipt_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.general_payment_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.fixed_assets ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.fixed_asset_movements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.fixed_asset_categories ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.expenses ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.expense_categories ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.employees ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.employee_salary_penalty_settlements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.employee_salary_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.employee_salary_advance_settlements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.employee_penalties ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.employee_commissions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.employee_advances ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.depreciation_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.departments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.customers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.customer_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.customer_cars ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.cash_network_transfers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.annual_closing_steps ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.annual_closing_sample_reviews ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.annual_closing_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.annual_closing_batches ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.annual_closing_approvals ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.activity_log ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.accounts ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t18_2027.accounting_periods ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.users ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.user_permissions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.user_permission_audit ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.user_account_audit ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.tenants ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.tenant_fiscal_schemas ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.system_backups ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.suppliers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.supplier_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.super_admins ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.stock_movements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.services ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.remember_me_tokens ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.receipt_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.purchases ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.purchase_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.products ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.post_closing_tasks ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.platform_tenants ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.platform_notifications ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.platform_logs ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.period_unlock_requests ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.period_locks ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.payment_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.migrations ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.journal_entry_lines ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.journal_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.invoices ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.invoice_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.inventory_issues ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.inventory_issue_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.institution_settings ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.general_receipt_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.general_payment_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.fixed_assets ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.fixed_asset_movements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.fixed_asset_categories ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.expenses ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.expense_categories ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.employees ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.employee_salary_penalty_settlements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.employee_salary_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.employee_salary_advance_settlements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.employee_penalties ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.employee_commissions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.employee_advances ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.depreciation_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.departments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.customers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.customer_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.customer_cars ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.cash_network_transfers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.annual_closing_steps ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.annual_closing_sample_reviews ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.annual_closing_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.annual_closing_batches ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.annual_closing_approvals ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.activity_log ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.accounts ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t17_2027.accounting_periods ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.users ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.user_permissions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.user_permission_audit ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.user_account_audit ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.tenants ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.tenant_fiscal_schemas ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.system_backups ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.suppliers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.supplier_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.super_admins ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.stock_movements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.services ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.remember_me_tokens ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.receipt_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.purchases ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.purchase_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.products ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.post_closing_tasks ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.platform_tenants ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.platform_notifications ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.platform_logs ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.period_unlock_requests ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.period_locks ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.payment_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.migrations ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.journal_entry_lines ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.journal_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.invoices ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.invoice_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.inventory_issues ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.inventory_issue_items ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.institution_settings ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.general_receipt_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.general_payment_vouchers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.fixed_assets ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.fixed_asset_movements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.fixed_asset_categories ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.expenses ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.expense_categories ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.employees ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.employee_salary_penalty_settlements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.employee_salary_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.employee_salary_advance_settlements ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.employee_penalties ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.employee_commissions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.employee_advances ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.depreciation_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.departments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.customers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.customer_payments ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.customer_cars ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.cash_network_transfers ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.annual_closing_steps ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.annual_closing_sample_reviews ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.annual_closing_entries ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.annual_closing_batches ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.annual_closing_approvals ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.activity_log ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.accounts ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS fy_t16_2027.accounting_periods ALTER COLUMN id DROP DEFAULT;
DROP SEQUENCE IF EXISTS public.users_id_seq;
DROP TABLE IF EXISTS public.users;
DROP SEQUENCE IF EXISTS public.user_permissions_id_seq;
DROP TABLE IF EXISTS public.user_permissions;
DROP SEQUENCE IF EXISTS public.user_permission_audit_id_seq;
DROP TABLE IF EXISTS public.user_permission_audit;
DROP SEQUENCE IF EXISTS public.user_account_audit_id_seq;
DROP TABLE IF EXISTS public.user_account_audit;
DROP SEQUENCE IF EXISTS public.tenants_id_seq;
DROP TABLE IF EXISTS public.tenants;
DROP SEQUENCE IF EXISTS public.tenant_storage_usage_id_seq;
DROP TABLE IF EXISTS public.tenant_storage_usage;
DROP SEQUENCE IF EXISTS public.tenant_fiscal_schemas_id_seq;
DROP TABLE IF EXISTS public.tenant_fiscal_schemas;
DROP SEQUENCE IF EXISTS public.system_backups_id_seq;
DROP TABLE IF EXISTS public.system_backups;
DROP SEQUENCE IF EXISTS public.suppliers_id_seq;
DROP TABLE IF EXISTS public.suppliers;
DROP SEQUENCE IF EXISTS public.supplier_payments_id_seq;
DROP TABLE IF EXISTS public.supplier_payments;
DROP SEQUENCE IF EXISTS public.super_admins_id_seq;
DROP TABLE IF EXISTS public.super_admins;
DROP SEQUENCE IF EXISTS public.super_admin_sessions_id_seq;
DROP TABLE IF EXISTS public.super_admin_sessions;
DROP SEQUENCE IF EXISTS public.stock_movements_id_seq;
DROP TABLE IF EXISTS public.stock_movements;
DROP SEQUENCE IF EXISTS public.services_id_seq;
DROP TABLE IF EXISTS public.services;
DROP SEQUENCE IF EXISTS public.security_events_id_seq;
DROP TABLE IF EXISTS public.security_events;
DROP SEQUENCE IF EXISTS public.schema_snapshots_id_seq;
DROP TABLE IF EXISTS public.schema_snapshots;
DROP SEQUENCE IF EXISTS public.remember_me_tokens_id_seq;
DROP TABLE IF EXISTS public.remember_me_tokens;
DROP SEQUENCE IF EXISTS public.receipt_vouchers_id_seq;
DROP TABLE IF EXISTS public.receipt_vouchers;
DROP SEQUENCE IF EXISTS public.purchases_id_seq;
DROP TABLE IF EXISTS public.purchases;
DROP SEQUENCE IF EXISTS public.purchase_items_id_seq;
DROP TABLE IF EXISTS public.purchase_items;
DROP SEQUENCE IF EXISTS public.products_id_seq;
DROP TABLE IF EXISTS public.products;
DROP SEQUENCE IF EXISTS public.post_closing_tasks_id_seq;
DROP TABLE IF EXISTS public.post_closing_tasks;
DROP SEQUENCE IF EXISTS public.platform_tenants_id_seq;
DROP TABLE IF EXISTS public.platform_tenants;
DROP SEQUENCE IF EXISTS public.platform_notifications_id_seq;
DROP TABLE IF EXISTS public.platform_notifications;
DROP SEQUENCE IF EXISTS public.platform_logs_id_seq;
DROP TABLE IF EXISTS public.platform_logs;
DROP SEQUENCE IF EXISTS public.period_unlock_requests_id_seq;
DROP TABLE IF EXISTS public.period_unlock_requests;
DROP SEQUENCE IF EXISTS public.period_locks_id_seq;
DROP TABLE IF EXISTS public.period_locks;
DROP SEQUENCE IF EXISTS public.payment_vouchers_id_seq;
DROP TABLE IF EXISTS public.payment_vouchers;
DROP SEQUENCE IF EXISTS public.migrations_id_seq;
DROP TABLE IF EXISTS public.migrations;
DROP SEQUENCE IF EXISTS public.migration_tracker_id_seq;
DROP TABLE IF EXISTS public.migration_tracker;
DROP SEQUENCE IF EXISTS public.journal_entry_lines_id_seq;
DROP TABLE IF EXISTS public.journal_entry_lines;
DROP SEQUENCE IF EXISTS public.journal_entries_id_seq;
DROP TABLE IF EXISTS public.journal_entries;
DROP SEQUENCE IF EXISTS public.invoices_id_seq;
DROP SEQUENCE IF EXISTS public.invoice_items_id_seq;
DROP TABLE IF EXISTS public.invoice_items;
DROP SEQUENCE IF EXISTS public.inventory_issues_id_seq;
DROP TABLE IF EXISTS public.inventory_issues;
DROP SEQUENCE IF EXISTS public.inventory_issue_items_id_seq;
DROP TABLE IF EXISTS public.inventory_issue_items;
DROP SEQUENCE IF EXISTS public.institution_settings_id_seq;
DROP TABLE IF EXISTS public.institution_settings;
DROP SEQUENCE IF EXISTS public.impersonation_log_id_seq;
DROP TABLE IF EXISTS public.impersonation_log;
DROP SEQUENCE IF EXISTS public.general_receipt_vouchers_id_seq;
DROP TABLE IF EXISTS public.general_receipt_vouchers;
DROP SEQUENCE IF EXISTS public.general_payment_vouchers_id_seq;
DROP TABLE IF EXISTS public.general_payment_vouchers;
DROP SEQUENCE IF EXISTS public.fixed_assets_id_seq;
DROP TABLE IF EXISTS public.fixed_assets;
DROP SEQUENCE IF EXISTS public.fixed_asset_movements_id_seq;
DROP TABLE IF EXISTS public.fixed_asset_movements;
DROP SEQUENCE IF EXISTS public.fixed_asset_categories_id_seq;
DROP TABLE IF EXISTS public.fixed_asset_categories;
DROP SEQUENCE IF EXISTS public.fiscal_year_summary_id_seq;
DROP TABLE IF EXISTS public.fiscal_year_summary;
DROP SEQUENCE IF EXISTS public.expenses_id_seq;
DROP TABLE IF EXISTS public.expenses;
DROP SEQUENCE IF EXISTS public.expense_categories_id_seq;
DROP TABLE IF EXISTS public.expense_categories;
DROP SEQUENCE IF EXISTS public.employees_id_seq;
DROP TABLE IF EXISTS public.employees;
DROP SEQUENCE IF EXISTS public.employee_salary_penalty_settlements_id_seq;
DROP TABLE IF EXISTS public.employee_salary_penalty_settlements;
DROP SEQUENCE IF EXISTS public.employee_salary_payments_id_seq;
DROP TABLE IF EXISTS public.employee_salary_payments;
DROP SEQUENCE IF EXISTS public.employee_salary_advance_settlements_id_seq;
DROP TABLE IF EXISTS public.employee_salary_advance_settlements;
DROP SEQUENCE IF EXISTS public.employee_penalties_id_seq;
DROP TABLE IF EXISTS public.employee_penalties;
DROP SEQUENCE IF EXISTS public.employee_commissions_id_seq;
DROP TABLE IF EXISTS public.employee_commissions;
DROP SEQUENCE IF EXISTS public.employee_advances_id_seq;
DROP TABLE IF EXISTS public.employee_advances;
DROP SEQUENCE IF EXISTS public.depreciation_entries_id_seq;
DROP TABLE IF EXISTS public.depreciation_entries;
DROP SEQUENCE IF EXISTS public.departments_id_seq;
DROP TABLE IF EXISTS public.departments;
DROP SEQUENCE IF EXISTS public.customers_id_seq;
DROP VIEW IF EXISTS public.customer_reports;
DROP SEQUENCE IF EXISTS public.customer_payments_id_seq;
DROP VIEW IF EXISTS public.customer_payment_tracking;
DROP TABLE IF EXISTS public.invoices;
DROP TABLE IF EXISTS public.customers;
DROP TABLE IF EXISTS public.customer_payments;
DROP SEQUENCE IF EXISTS public.customer_cars_id_seq;
DROP TABLE IF EXISTS public.customer_cars;
DROP SEQUENCE IF EXISTS public.cash_network_transfers_id_seq;
DROP TABLE IF EXISTS public.cash_network_transfers;
DROP SEQUENCE IF EXISTS public.annual_closing_steps_id_seq;
DROP TABLE IF EXISTS public.annual_closing_steps;
DROP SEQUENCE IF EXISTS public.annual_closing_sample_reviews_id_seq;
DROP TABLE IF EXISTS public.annual_closing_sample_reviews;
DROP SEQUENCE IF EXISTS public.annual_closing_entries_id_seq;
DROP TABLE IF EXISTS public.annual_closing_entries;
DROP SEQUENCE IF EXISTS public.annual_closing_batches_id_seq;
DROP TABLE IF EXISTS public.annual_closing_batches;
DROP SEQUENCE IF EXISTS public.annual_closing_approvals_id_seq;
DROP TABLE IF EXISTS public.annual_closing_approvals;
DROP SEQUENCE IF EXISTS public.activity_log_id_seq;
DROP TABLE IF EXISTS public.activity_log;
DROP SEQUENCE IF EXISTS public.accounts_id_seq;
DROP TABLE IF EXISTS public.accounts;
DROP SEQUENCE IF EXISTS public.accounting_periods_id_seq;
DROP TABLE IF EXISTS public.accounting_periods;
DROP SEQUENCE IF EXISTS fy_t4_2027.users_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.users;
DROP SEQUENCE IF EXISTS fy_t4_2027.user_permissions_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.user_permissions;
DROP SEQUENCE IF EXISTS fy_t4_2027.user_permission_audit_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.user_permission_audit;
DROP SEQUENCE IF EXISTS fy_t4_2027.user_account_audit_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.user_account_audit;
DROP SEQUENCE IF EXISTS fy_t4_2027.tenants_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.tenants;
DROP SEQUENCE IF EXISTS fy_t4_2027.tenant_fiscal_schemas_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.tenant_fiscal_schemas;
DROP SEQUENCE IF EXISTS fy_t4_2027.system_backups_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.system_backups;
DROP SEQUENCE IF EXISTS fy_t4_2027.suppliers_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.suppliers;
DROP SEQUENCE IF EXISTS fy_t4_2027.supplier_payments_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.supplier_payments;
DROP SEQUENCE IF EXISTS fy_t4_2027.super_admins_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.super_admins;
DROP SEQUENCE IF EXISTS fy_t4_2027.stock_movements_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.stock_movements;
DROP SEQUENCE IF EXISTS fy_t4_2027.services_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.services;
DROP SEQUENCE IF EXISTS fy_t4_2027.remember_me_tokens_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.remember_me_tokens;
DROP SEQUENCE IF EXISTS fy_t4_2027.receipt_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.receipt_vouchers;
DROP SEQUENCE IF EXISTS fy_t4_2027.purchases_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.purchases;
DROP SEQUENCE IF EXISTS fy_t4_2027.purchase_items_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.purchase_items;
DROP SEQUENCE IF EXISTS fy_t4_2027.products_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.products;
DROP SEQUENCE IF EXISTS fy_t4_2027.post_closing_tasks_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.post_closing_tasks;
DROP SEQUENCE IF EXISTS fy_t4_2027.platform_tenants_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.platform_tenants;
DROP SEQUENCE IF EXISTS fy_t4_2027.platform_notifications_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.platform_notifications;
DROP SEQUENCE IF EXISTS fy_t4_2027.platform_logs_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.platform_logs;
DROP SEQUENCE IF EXISTS fy_t4_2027.period_unlock_requests_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.period_unlock_requests;
DROP SEQUENCE IF EXISTS fy_t4_2027.period_locks_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.period_locks;
DROP SEQUENCE IF EXISTS fy_t4_2027.payment_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.payment_vouchers;
DROP SEQUENCE IF EXISTS fy_t4_2027.migrations_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.migrations;
DROP SEQUENCE IF EXISTS fy_t4_2027.journal_entry_lines_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.journal_entry_lines;
DROP SEQUENCE IF EXISTS fy_t4_2027.journal_entries_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.journal_entries;
DROP SEQUENCE IF EXISTS fy_t4_2027.invoices_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.invoices;
DROP SEQUENCE IF EXISTS fy_t4_2027.invoice_items_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.invoice_items;
DROP SEQUENCE IF EXISTS fy_t4_2027.inventory_issues_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.inventory_issues;
DROP SEQUENCE IF EXISTS fy_t4_2027.inventory_issue_items_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.inventory_issue_items;
DROP SEQUENCE IF EXISTS fy_t4_2027.institution_settings_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.institution_settings;
DROP SEQUENCE IF EXISTS fy_t4_2027.general_receipt_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.general_receipt_vouchers;
DROP SEQUENCE IF EXISTS fy_t4_2027.general_payment_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.general_payment_vouchers;
DROP SEQUENCE IF EXISTS fy_t4_2027.fixed_assets_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.fixed_assets;
DROP SEQUENCE IF EXISTS fy_t4_2027.fixed_asset_movements_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.fixed_asset_movements;
DROP SEQUENCE IF EXISTS fy_t4_2027.fixed_asset_categories_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.fixed_asset_categories;
DROP SEQUENCE IF EXISTS fy_t4_2027.expenses_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.expenses;
DROP SEQUENCE IF EXISTS fy_t4_2027.expense_categories_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.expense_categories;
DROP SEQUENCE IF EXISTS fy_t4_2027.employees_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.employees;
DROP SEQUENCE IF EXISTS fy_t4_2027.employee_salary_penalty_settlements_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.employee_salary_penalty_settlements;
DROP SEQUENCE IF EXISTS fy_t4_2027.employee_salary_payments_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.employee_salary_payments;
DROP SEQUENCE IF EXISTS fy_t4_2027.employee_salary_advance_settlements_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.employee_salary_advance_settlements;
DROP SEQUENCE IF EXISTS fy_t4_2027.employee_penalties_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.employee_penalties;
DROP SEQUENCE IF EXISTS fy_t4_2027.employee_commissions_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.employee_commissions;
DROP SEQUENCE IF EXISTS fy_t4_2027.employee_advances_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.employee_advances;
DROP SEQUENCE IF EXISTS fy_t4_2027.depreciation_entries_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.depreciation_entries;
DROP SEQUENCE IF EXISTS fy_t4_2027.departments_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.departments;
DROP SEQUENCE IF EXISTS fy_t4_2027.customers_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.customers;
DROP SEQUENCE IF EXISTS fy_t4_2027.customer_payments_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.customer_payments;
DROP SEQUENCE IF EXISTS fy_t4_2027.customer_cars_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.customer_cars;
DROP SEQUENCE IF EXISTS fy_t4_2027.cash_network_transfers_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.cash_network_transfers;
DROP SEQUENCE IF EXISTS fy_t4_2027.annual_closing_steps_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.annual_closing_steps;
DROP SEQUENCE IF EXISTS fy_t4_2027.annual_closing_sample_reviews_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.annual_closing_sample_reviews;
DROP SEQUENCE IF EXISTS fy_t4_2027.annual_closing_entries_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.annual_closing_entries;
DROP SEQUENCE IF EXISTS fy_t4_2027.annual_closing_batches_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.annual_closing_batches;
DROP SEQUENCE IF EXISTS fy_t4_2027.annual_closing_approvals_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.annual_closing_approvals;
DROP SEQUENCE IF EXISTS fy_t4_2027.activity_log_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.activity_log;
DROP SEQUENCE IF EXISTS fy_t4_2027.accounts_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.accounts;
DROP SEQUENCE IF EXISTS fy_t4_2027.accounting_periods_id_seq;
DROP TABLE IF EXISTS fy_t4_2027.accounting_periods;
DROP SEQUENCE IF EXISTS fy_t18_2027.users_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.users;
DROP SEQUENCE IF EXISTS fy_t18_2027.user_permissions_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.user_permissions;
DROP SEQUENCE IF EXISTS fy_t18_2027.user_permission_audit_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.user_permission_audit;
DROP SEQUENCE IF EXISTS fy_t18_2027.user_account_audit_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.user_account_audit;
DROP SEQUENCE IF EXISTS fy_t18_2027.tenants_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.tenants;
DROP SEQUENCE IF EXISTS fy_t18_2027.tenant_fiscal_schemas_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.tenant_fiscal_schemas;
DROP SEQUENCE IF EXISTS fy_t18_2027.system_backups_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.system_backups;
DROP SEQUENCE IF EXISTS fy_t18_2027.suppliers_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.suppliers;
DROP SEQUENCE IF EXISTS fy_t18_2027.supplier_payments_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.supplier_payments;
DROP SEQUENCE IF EXISTS fy_t18_2027.super_admins_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.super_admins;
DROP SEQUENCE IF EXISTS fy_t18_2027.stock_movements_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.stock_movements;
DROP SEQUENCE IF EXISTS fy_t18_2027.services_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.services;
DROP SEQUENCE IF EXISTS fy_t18_2027.remember_me_tokens_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.remember_me_tokens;
DROP SEQUENCE IF EXISTS fy_t18_2027.receipt_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.receipt_vouchers;
DROP SEQUENCE IF EXISTS fy_t18_2027.purchases_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.purchases;
DROP SEQUENCE IF EXISTS fy_t18_2027.purchase_items_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.purchase_items;
DROP SEQUENCE IF EXISTS fy_t18_2027.products_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.products;
DROP SEQUENCE IF EXISTS fy_t18_2027.post_closing_tasks_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.post_closing_tasks;
DROP SEQUENCE IF EXISTS fy_t18_2027.platform_tenants_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.platform_tenants;
DROP SEQUENCE IF EXISTS fy_t18_2027.platform_notifications_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.platform_notifications;
DROP SEQUENCE IF EXISTS fy_t18_2027.platform_logs_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.platform_logs;
DROP SEQUENCE IF EXISTS fy_t18_2027.period_unlock_requests_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.period_unlock_requests;
DROP SEQUENCE IF EXISTS fy_t18_2027.period_locks_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.period_locks;
DROP SEQUENCE IF EXISTS fy_t18_2027.payment_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.payment_vouchers;
DROP SEQUENCE IF EXISTS fy_t18_2027.migrations_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.migrations;
DROP SEQUENCE IF EXISTS fy_t18_2027.journal_entry_lines_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.journal_entry_lines;
DROP SEQUENCE IF EXISTS fy_t18_2027.journal_entries_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.journal_entries;
DROP SEQUENCE IF EXISTS fy_t18_2027.invoices_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.invoices;
DROP SEQUENCE IF EXISTS fy_t18_2027.invoice_items_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.invoice_items;
DROP SEQUENCE IF EXISTS fy_t18_2027.inventory_issues_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.inventory_issues;
DROP SEQUENCE IF EXISTS fy_t18_2027.inventory_issue_items_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.inventory_issue_items;
DROP SEQUENCE IF EXISTS fy_t18_2027.institution_settings_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.institution_settings;
DROP SEQUENCE IF EXISTS fy_t18_2027.general_receipt_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.general_receipt_vouchers;
DROP SEQUENCE IF EXISTS fy_t18_2027.general_payment_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.general_payment_vouchers;
DROP SEQUENCE IF EXISTS fy_t18_2027.fixed_assets_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.fixed_assets;
DROP SEQUENCE IF EXISTS fy_t18_2027.fixed_asset_movements_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.fixed_asset_movements;
DROP SEQUENCE IF EXISTS fy_t18_2027.fixed_asset_categories_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.fixed_asset_categories;
DROP SEQUENCE IF EXISTS fy_t18_2027.expenses_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.expenses;
DROP SEQUENCE IF EXISTS fy_t18_2027.expense_categories_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.expense_categories;
DROP SEQUENCE IF EXISTS fy_t18_2027.employees_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.employees;
DROP SEQUENCE IF EXISTS fy_t18_2027.employee_salary_penalty_settlements_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.employee_salary_penalty_settlements;
DROP SEQUENCE IF EXISTS fy_t18_2027.employee_salary_payments_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.employee_salary_payments;
DROP SEQUENCE IF EXISTS fy_t18_2027.employee_salary_advance_settlements_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.employee_salary_advance_settlements;
DROP SEQUENCE IF EXISTS fy_t18_2027.employee_penalties_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.employee_penalties;
DROP SEQUENCE IF EXISTS fy_t18_2027.employee_commissions_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.employee_commissions;
DROP SEQUENCE IF EXISTS fy_t18_2027.employee_advances_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.employee_advances;
DROP SEQUENCE IF EXISTS fy_t18_2027.depreciation_entries_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.depreciation_entries;
DROP SEQUENCE IF EXISTS fy_t18_2027.departments_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.departments;
DROP SEQUENCE IF EXISTS fy_t18_2027.customers_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.customers;
DROP SEQUENCE IF EXISTS fy_t18_2027.customer_payments_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.customer_payments;
DROP SEQUENCE IF EXISTS fy_t18_2027.customer_cars_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.customer_cars;
DROP SEQUENCE IF EXISTS fy_t18_2027.cash_network_transfers_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.cash_network_transfers;
DROP SEQUENCE IF EXISTS fy_t18_2027.annual_closing_steps_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.annual_closing_steps;
DROP SEQUENCE IF EXISTS fy_t18_2027.annual_closing_sample_reviews_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.annual_closing_sample_reviews;
DROP SEQUENCE IF EXISTS fy_t18_2027.annual_closing_entries_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.annual_closing_entries;
DROP SEQUENCE IF EXISTS fy_t18_2027.annual_closing_batches_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.annual_closing_batches;
DROP SEQUENCE IF EXISTS fy_t18_2027.annual_closing_approvals_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.annual_closing_approvals;
DROP SEQUENCE IF EXISTS fy_t18_2027.activity_log_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.activity_log;
DROP SEQUENCE IF EXISTS fy_t18_2027.accounts_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.accounts;
DROP SEQUENCE IF EXISTS fy_t18_2027.accounting_periods_id_seq;
DROP TABLE IF EXISTS fy_t18_2027.accounting_periods;
DROP SEQUENCE IF EXISTS fy_t17_2027.users_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.users;
DROP SEQUENCE IF EXISTS fy_t17_2027.user_permissions_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.user_permissions;
DROP SEQUENCE IF EXISTS fy_t17_2027.user_permission_audit_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.user_permission_audit;
DROP SEQUENCE IF EXISTS fy_t17_2027.user_account_audit_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.user_account_audit;
DROP SEQUENCE IF EXISTS fy_t17_2027.tenants_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.tenants;
DROP SEQUENCE IF EXISTS fy_t17_2027.tenant_fiscal_schemas_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.tenant_fiscal_schemas;
DROP SEQUENCE IF EXISTS fy_t17_2027.system_backups_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.system_backups;
DROP SEQUENCE IF EXISTS fy_t17_2027.suppliers_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.suppliers;
DROP SEQUENCE IF EXISTS fy_t17_2027.supplier_payments_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.supplier_payments;
DROP SEQUENCE IF EXISTS fy_t17_2027.super_admins_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.super_admins;
DROP SEQUENCE IF EXISTS fy_t17_2027.stock_movements_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.stock_movements;
DROP SEQUENCE IF EXISTS fy_t17_2027.services_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.services;
DROP SEQUENCE IF EXISTS fy_t17_2027.remember_me_tokens_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.remember_me_tokens;
DROP SEQUENCE IF EXISTS fy_t17_2027.receipt_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.receipt_vouchers;
DROP SEQUENCE IF EXISTS fy_t17_2027.purchases_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.purchases;
DROP SEQUENCE IF EXISTS fy_t17_2027.purchase_items_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.purchase_items;
DROP SEQUENCE IF EXISTS fy_t17_2027.products_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.products;
DROP SEQUENCE IF EXISTS fy_t17_2027.post_closing_tasks_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.post_closing_tasks;
DROP SEQUENCE IF EXISTS fy_t17_2027.platform_tenants_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.platform_tenants;
DROP SEQUENCE IF EXISTS fy_t17_2027.platform_notifications_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.platform_notifications;
DROP SEQUENCE IF EXISTS fy_t17_2027.platform_logs_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.platform_logs;
DROP SEQUENCE IF EXISTS fy_t17_2027.period_unlock_requests_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.period_unlock_requests;
DROP SEQUENCE IF EXISTS fy_t17_2027.period_locks_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.period_locks;
DROP SEQUENCE IF EXISTS fy_t17_2027.payment_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.payment_vouchers;
DROP SEQUENCE IF EXISTS fy_t17_2027.migrations_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.migrations;
DROP SEQUENCE IF EXISTS fy_t17_2027.journal_entry_lines_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.journal_entry_lines;
DROP SEQUENCE IF EXISTS fy_t17_2027.journal_entries_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.journal_entries;
DROP SEQUENCE IF EXISTS fy_t17_2027.invoices_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.invoices;
DROP SEQUENCE IF EXISTS fy_t17_2027.invoice_items_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.invoice_items;
DROP SEQUENCE IF EXISTS fy_t17_2027.inventory_issues_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.inventory_issues;
DROP SEQUENCE IF EXISTS fy_t17_2027.inventory_issue_items_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.inventory_issue_items;
DROP SEQUENCE IF EXISTS fy_t17_2027.institution_settings_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.institution_settings;
DROP SEQUENCE IF EXISTS fy_t17_2027.general_receipt_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.general_receipt_vouchers;
DROP SEQUENCE IF EXISTS fy_t17_2027.general_payment_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.general_payment_vouchers;
DROP SEQUENCE IF EXISTS fy_t17_2027.fixed_assets_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.fixed_assets;
DROP SEQUENCE IF EXISTS fy_t17_2027.fixed_asset_movements_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.fixed_asset_movements;
DROP SEQUENCE IF EXISTS fy_t17_2027.fixed_asset_categories_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.fixed_asset_categories;
DROP SEQUENCE IF EXISTS fy_t17_2027.expenses_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.expenses;
DROP SEQUENCE IF EXISTS fy_t17_2027.expense_categories_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.expense_categories;
DROP SEQUENCE IF EXISTS fy_t17_2027.employees_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.employees;
DROP SEQUENCE IF EXISTS fy_t17_2027.employee_salary_penalty_settlements_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.employee_salary_penalty_settlements;
DROP SEQUENCE IF EXISTS fy_t17_2027.employee_salary_payments_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.employee_salary_payments;
DROP SEQUENCE IF EXISTS fy_t17_2027.employee_salary_advance_settlements_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.employee_salary_advance_settlements;
DROP SEQUENCE IF EXISTS fy_t17_2027.employee_penalties_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.employee_penalties;
DROP SEQUENCE IF EXISTS fy_t17_2027.employee_commissions_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.employee_commissions;
DROP SEQUENCE IF EXISTS fy_t17_2027.employee_advances_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.employee_advances;
DROP SEQUENCE IF EXISTS fy_t17_2027.depreciation_entries_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.depreciation_entries;
DROP SEQUENCE IF EXISTS fy_t17_2027.departments_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.departments;
DROP SEQUENCE IF EXISTS fy_t17_2027.customers_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.customers;
DROP SEQUENCE IF EXISTS fy_t17_2027.customer_payments_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.customer_payments;
DROP SEQUENCE IF EXISTS fy_t17_2027.customer_cars_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.customer_cars;
DROP SEQUENCE IF EXISTS fy_t17_2027.cash_network_transfers_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.cash_network_transfers;
DROP SEQUENCE IF EXISTS fy_t17_2027.annual_closing_steps_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.annual_closing_steps;
DROP SEQUENCE IF EXISTS fy_t17_2027.annual_closing_sample_reviews_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.annual_closing_sample_reviews;
DROP SEQUENCE IF EXISTS fy_t17_2027.annual_closing_entries_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.annual_closing_entries;
DROP SEQUENCE IF EXISTS fy_t17_2027.annual_closing_batches_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.annual_closing_batches;
DROP SEQUENCE IF EXISTS fy_t17_2027.annual_closing_approvals_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.annual_closing_approvals;
DROP SEQUENCE IF EXISTS fy_t17_2027.activity_log_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.activity_log;
DROP SEQUENCE IF EXISTS fy_t17_2027.accounts_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.accounts;
DROP SEQUENCE IF EXISTS fy_t17_2027.accounting_periods_id_seq;
DROP TABLE IF EXISTS fy_t17_2027.accounting_periods;
DROP SEQUENCE IF EXISTS fy_t16_2027.users_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.users;
DROP SEQUENCE IF EXISTS fy_t16_2027.user_permissions_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.user_permissions;
DROP SEQUENCE IF EXISTS fy_t16_2027.user_permission_audit_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.user_permission_audit;
DROP SEQUENCE IF EXISTS fy_t16_2027.user_account_audit_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.user_account_audit;
DROP SEQUENCE IF EXISTS fy_t16_2027.tenants_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.tenants;
DROP SEQUENCE IF EXISTS fy_t16_2027.tenant_fiscal_schemas_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.tenant_fiscal_schemas;
DROP SEQUENCE IF EXISTS fy_t16_2027.system_backups_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.system_backups;
DROP SEQUENCE IF EXISTS fy_t16_2027.suppliers_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.suppliers;
DROP SEQUENCE IF EXISTS fy_t16_2027.supplier_payments_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.supplier_payments;
DROP SEQUENCE IF EXISTS fy_t16_2027.super_admins_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.super_admins;
DROP SEQUENCE IF EXISTS fy_t16_2027.stock_movements_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.stock_movements;
DROP SEQUENCE IF EXISTS fy_t16_2027.services_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.services;
DROP SEQUENCE IF EXISTS fy_t16_2027.remember_me_tokens_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.remember_me_tokens;
DROP SEQUENCE IF EXISTS fy_t16_2027.receipt_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.receipt_vouchers;
DROP SEQUENCE IF EXISTS fy_t16_2027.purchases_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.purchases;
DROP SEQUENCE IF EXISTS fy_t16_2027.purchase_items_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.purchase_items;
DROP SEQUENCE IF EXISTS fy_t16_2027.products_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.products;
DROP SEQUENCE IF EXISTS fy_t16_2027.post_closing_tasks_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.post_closing_tasks;
DROP SEQUENCE IF EXISTS fy_t16_2027.platform_tenants_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.platform_tenants;
DROP SEQUENCE IF EXISTS fy_t16_2027.platform_notifications_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.platform_notifications;
DROP SEQUENCE IF EXISTS fy_t16_2027.platform_logs_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.platform_logs;
DROP SEQUENCE IF EXISTS fy_t16_2027.period_unlock_requests_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.period_unlock_requests;
DROP SEQUENCE IF EXISTS fy_t16_2027.period_locks_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.period_locks;
DROP SEQUENCE IF EXISTS fy_t16_2027.payment_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.payment_vouchers;
DROP SEQUENCE IF EXISTS fy_t16_2027.migrations_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.migrations;
DROP SEQUENCE IF EXISTS fy_t16_2027.journal_entry_lines_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.journal_entry_lines;
DROP SEQUENCE IF EXISTS fy_t16_2027.journal_entries_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.journal_entries;
DROP SEQUENCE IF EXISTS fy_t16_2027.invoices_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.invoices;
DROP SEQUENCE IF EXISTS fy_t16_2027.invoice_items_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.invoice_items;
DROP SEQUENCE IF EXISTS fy_t16_2027.inventory_issues_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.inventory_issues;
DROP SEQUENCE IF EXISTS fy_t16_2027.inventory_issue_items_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.inventory_issue_items;
DROP SEQUENCE IF EXISTS fy_t16_2027.institution_settings_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.institution_settings;
DROP SEQUENCE IF EXISTS fy_t16_2027.general_receipt_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.general_receipt_vouchers;
DROP SEQUENCE IF EXISTS fy_t16_2027.general_payment_vouchers_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.general_payment_vouchers;
DROP SEQUENCE IF EXISTS fy_t16_2027.fixed_assets_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.fixed_assets;
DROP SEQUENCE IF EXISTS fy_t16_2027.fixed_asset_movements_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.fixed_asset_movements;
DROP SEQUENCE IF EXISTS fy_t16_2027.fixed_asset_categories_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.fixed_asset_categories;
DROP SEQUENCE IF EXISTS fy_t16_2027.expenses_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.expenses;
DROP SEQUENCE IF EXISTS fy_t16_2027.expense_categories_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.expense_categories;
DROP SEQUENCE IF EXISTS fy_t16_2027.employees_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.employees;
DROP SEQUENCE IF EXISTS fy_t16_2027.employee_salary_penalty_settlements_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.employee_salary_penalty_settlements;
DROP SEQUENCE IF EXISTS fy_t16_2027.employee_salary_payments_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.employee_salary_payments;
DROP SEQUENCE IF EXISTS fy_t16_2027.employee_salary_advance_settlements_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.employee_salary_advance_settlements;
DROP SEQUENCE IF EXISTS fy_t16_2027.employee_penalties_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.employee_penalties;
DROP SEQUENCE IF EXISTS fy_t16_2027.employee_commissions_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.employee_commissions;
DROP SEQUENCE IF EXISTS fy_t16_2027.employee_advances_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.employee_advances;
DROP SEQUENCE IF EXISTS fy_t16_2027.depreciation_entries_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.depreciation_entries;
DROP SEQUENCE IF EXISTS fy_t16_2027.departments_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.departments;
DROP SEQUENCE IF EXISTS fy_t16_2027.customers_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.customers;
DROP SEQUENCE IF EXISTS fy_t16_2027.customer_payments_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.customer_payments;
DROP SEQUENCE IF EXISTS fy_t16_2027.customer_cars_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.customer_cars;
DROP SEQUENCE IF EXISTS fy_t16_2027.cash_network_transfers_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.cash_network_transfers;
DROP SEQUENCE IF EXISTS fy_t16_2027.annual_closing_steps_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.annual_closing_steps;
DROP SEQUENCE IF EXISTS fy_t16_2027.annual_closing_sample_reviews_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.annual_closing_sample_reviews;
DROP SEQUENCE IF EXISTS fy_t16_2027.annual_closing_entries_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.annual_closing_entries;
DROP SEQUENCE IF EXISTS fy_t16_2027.annual_closing_batches_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.annual_closing_batches;
DROP SEQUENCE IF EXISTS fy_t16_2027.annual_closing_approvals_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.annual_closing_approvals;
DROP SEQUENCE IF EXISTS fy_t16_2027.activity_log_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.activity_log;
DROP SEQUENCE IF EXISTS fy_t16_2027.accounts_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.accounts;
DROP SEQUENCE IF EXISTS fy_t16_2027.accounting_periods_id_seq;
DROP TABLE IF EXISTS fy_t16_2027.accounting_periods;
-- *not* dropping schema, since initdb creates it
DROP SCHEMA IF EXISTS fy_t4_2027;
DROP SCHEMA IF EXISTS fy_t18_2027;
DROP SCHEMA IF EXISTS fy_t17_2027;
DROP SCHEMA IF EXISTS fy_t16_2027;
--
-- Name: fy_t16_2027; Type: SCHEMA; Schema: -; Owner: -
--

CREATE SCHEMA fy_t16_2027;


--
-- Name: fy_t17_2027; Type: SCHEMA; Schema: -; Owner: -
--

CREATE SCHEMA fy_t17_2027;


--
-- Name: fy_t18_2027; Type: SCHEMA; Schema: -; Owner: -
--

CREATE SCHEMA fy_t18_2027;


--
-- Name: fy_t4_2027; Type: SCHEMA; Schema: -; Owner: -
--

CREATE SCHEMA fy_t4_2027;


--
-- Name: public; Type: SCHEMA; Schema: -; Owner: -
--

-- *not* creating schema, since initdb creates it


--
-- Name: SCHEMA public; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON SCHEMA public IS '';


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: accounting_periods; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.accounting_periods (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    fiscal_year integer NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    period_value integer DEFAULT 1 NOT NULL,
    period_name character varying(100) NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    status character varying(20) DEFAULT 'open'::character varying NOT NULL,
    closed_at timestamp without time zone,
    closed_by integer,
    lock_reason text,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: accounting_periods_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.accounting_periods_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounting_periods_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.accounting_periods_id_seq OWNED BY fy_t16_2027.accounting_periods.id;


--
-- Name: accounts; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.accounts (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    account_code character varying(20) NOT NULL,
    account_name character varying(120) NOT NULL,
    account_type character varying(50) NOT NULL,
    is_system smallint DEFAULT 1 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: accounts_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.accounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounts_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.accounts_id_seq OWNED BY fy_t16_2027.accounts.id;


--
-- Name: activity_log; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.activity_log (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id integer NOT NULL,
    action character varying(100) NOT NULL,
    description text,
    ip_address character varying(45) DEFAULT NULL::character varying,
    user_agent text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    request_id character varying(64),
    module character varying(120),
    entity_type character varying(120),
    entity_id bigint,
    reason text,
    before_data jsonb,
    after_data jsonb,
    related_entity_type character varying(120),
    related_entity_id bigint,
    reversal_reason text
);


--
-- Name: activity_log_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.activity_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: activity_log_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.activity_log_id_seq OWNED BY fy_t16_2027.activity_log.id;


--
-- Name: annual_closing_approvals; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.annual_closing_approvals (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    approver_type character varying(20) DEFAULT 'super_admin'::character varying NOT NULL,
    approved_by integer,
    super_admin_id integer,
    approved_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    approval_notes text,
    signature_hash character varying(64),
    ip_address character varying(45),
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_approvals_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.annual_closing_approvals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_approvals_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.annual_closing_approvals_id_seq OWNED BY fy_t16_2027.annual_closing_approvals.id;


--
-- Name: annual_closing_batches; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.annual_closing_batches (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    batch_uuid uuid DEFAULT gen_random_uuid() NOT NULL,
    fiscal_year integer NOT NULL,
    status character varying(20) DEFAULT 'draft'::character varying NOT NULL,
    executed_by integer,
    executed_at timestamp without time zone,
    dry_run_result jsonb,
    final_result jsonb,
    rollback_reason text,
    rollback_requested_by integer,
    rollback_approved_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone
);


--
-- Name: annual_closing_batches_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.annual_closing_batches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_batches_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.annual_closing_batches_id_seq OWNED BY fy_t16_2027.annual_closing_batches.id;


--
-- Name: annual_closing_entries; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.annual_closing_entries (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    journal_entry_id integer,
    account_id integer NOT NULL,
    account_code character varying(20) NOT NULL,
    debit_amount numeric(15,2) DEFAULT 0.00 NOT NULL,
    credit_amount numeric(15,2) DEFAULT 0.00 NOT NULL,
    description text,
    is_reversed boolean DEFAULT false NOT NULL,
    reversed_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_entries_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.annual_closing_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.annual_closing_entries_id_seq OWNED BY fy_t16_2027.annual_closing_entries.id;


--
-- Name: annual_closing_sample_reviews; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.annual_closing_sample_reviews (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    entry_line_id integer NOT NULL,
    account_code character varying(20),
    account_name character varying(200),
    debit numeric(15,2),
    credit numeric(15,2),
    entry_date date,
    review_status character varying(20) DEFAULT 'pending'::character varying,
    reviewed_by integer,
    reviewed_at timestamp without time zone,
    is_passed boolean,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_sample_reviews_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.annual_closing_sample_reviews_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_sample_reviews_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.annual_closing_sample_reviews_id_seq OWNED BY fy_t16_2027.annual_closing_sample_reviews.id;


--
-- Name: annual_closing_steps; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.annual_closing_steps (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    step_name character varying(100) NOT NULL,
    step_order integer NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    error_message text,
    execution_time_ms integer,
    executed_at timestamp without time zone,
    details jsonb,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_steps_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.annual_closing_steps_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_steps_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.annual_closing_steps_id_seq OWNED BY fy_t16_2027.annual_closing_steps.id;


--
-- Name: cash_network_transfers; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.cash_network_transfers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    transfer_number character varying(30) NOT NULL,
    transfer_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    received_by_name character varying(120) NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: cash_network_transfers_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.cash_network_transfers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cash_network_transfers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.cash_network_transfers_id_seq OWNED BY fy_t16_2027.cash_network_transfers.id;


--
-- Name: customer_cars; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.customer_cars (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    customer_id integer NOT NULL,
    plate_number character varying(20) NOT NULL,
    car_name character varying(80) DEFAULT NULL::character varying,
    car_type character varying(80) NOT NULL,
    car_model character varying(80) DEFAULT NULL::character varying,
    car_color character varying(30) DEFAULT NULL::character varying,
    year character varying(10) DEFAULT NULL::character varying,
    vin character varying(50) DEFAULT NULL::character varying,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customer_cars_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.customer_cars_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_cars_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.customer_cars_id_seq OWNED BY fy_t16_2027.customer_cars.id;


--
-- Name: customer_payments; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.customer_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_id integer NOT NULL,
    customer_id integer NOT NULL,
    general_receipt_voucher_id integer,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customer_payments_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.customer_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.customer_payments_id_seq OWNED BY fy_t16_2027.customer_payments.id;


--
-- Name: customers; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.customers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    phone character varying(20) NOT NULL,
    alt_phone character varying(20) DEFAULT NULL::character varying,
    customer_type character varying(50) DEFAULT 'regular'::character varying NOT NULL,
    address text,
    notes text,
    total_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customers_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.customers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.customers_id_seq OWNED BY fy_t16_2027.customers.id;


--
-- Name: departments; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.departments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: departments_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.departments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: departments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.departments_id_seq OWNED BY fy_t16_2027.departments.id;


--
-- Name: depreciation_entries; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.depreciation_entries (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_id integer NOT NULL,
    entry_month character(7) NOT NULL,
    depreciation_amount numeric(14,2) DEFAULT 0.00 NOT NULL,
    accumulated_depreciation numeric(14,2) DEFAULT 0.00 NOT NULL,
    net_book_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    journal_entry_id integer,
    is_posted smallint DEFAULT 0 NOT NULL,
    posted_at timestamp without time zone,
    posted_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: depreciation_entries_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.depreciation_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: depreciation_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.depreciation_entries_id_seq OWNED BY fy_t16_2027.depreciation_entries.id;


--
-- Name: employee_advances; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.employee_advances (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    advance_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    advance_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    settled_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_advances_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.employee_advances_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_advances_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.employee_advances_id_seq OWNED BY fy_t16_2027.employee_advances.id;


--
-- Name: employee_commissions; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.employee_commissions (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    employee_id integer NOT NULL,
    invoice_id integer NOT NULL,
    commission_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    status character varying(50) DEFAULT 'pending'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_commissions_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.employee_commissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_commissions_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.employee_commissions_id_seq OWNED BY fy_t16_2027.employee_commissions.id;


--
-- Name: employee_penalties; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.employee_penalties (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    penalty_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    penalty_date date NOT NULL,
    penalty_type character varying(50) DEFAULT 'other'::character varying NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    settled_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    reason text NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_penalties_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.employee_penalties_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_penalties_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.employee_penalties_id_seq OWNED BY fy_t16_2027.employee_penalties.id;


--
-- Name: employee_salary_advance_settlements; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.employee_salary_advance_settlements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    salary_payment_id integer NOT NULL,
    advance_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_advance_settlements_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.employee_salary_advance_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_advance_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.employee_salary_advance_settlements_id_seq OWNED BY fy_t16_2027.employee_salary_advance_settlements.id;


--
-- Name: employee_salary_payments; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.employee_salary_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    payroll_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    payroll_month character(7) NOT NULL,
    period_start date NOT NULL,
    period_end date NOT NULL,
    base_salary_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    commission_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    gross_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    manual_adjustment_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    advances_deducted numeric(12,2) DEFAULT 0.00 NOT NULL,
    net_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    actual_paid_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    expense_id integer,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_payments_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.employee_salary_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.employee_salary_payments_id_seq OWNED BY fy_t16_2027.employee_salary_payments.id;


--
-- Name: employee_salary_penalty_settlements; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.employee_salary_penalty_settlements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    salary_payment_id integer NOT NULL,
    penalty_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_penalty_settlements_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.employee_salary_penalty_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_penalty_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.employee_salary_penalty_settlements_id_seq OWNED BY fy_t16_2027.employee_salary_penalty_settlements.id;


--
-- Name: employees; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.employees (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    national_id character varying(30) DEFAULT NULL::character varying,
    phone character varying(20) NOT NULL,
    email character varying(100) DEFAULT NULL::character varying,
    salary_type character varying(50) DEFAULT 'fixed'::character varying NOT NULL,
    base_salary numeric(12,2) DEFAULT 0.00 NOT NULL,
    commission_percentage numeric(5,2) DEFAULT 0.00 NOT NULL,
    hire_date date,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employees_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.employees_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employees_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.employees_id_seq OWNED BY fy_t16_2027.employees.id;


--
-- Name: expense_categories; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.expense_categories (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: expense_categories_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.expense_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: expense_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.expense_categories_id_seq OWNED BY fy_t16_2027.expense_categories.id;


--
-- Name: expenses; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.expenses (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    category_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    expense_date date NOT NULL,
    description text,
    reference_number character varying(50) DEFAULT NULL::character varying,
    paid_by integer NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: expenses_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.expenses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: expenses_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.expenses_id_seq OWNED BY fy_t16_2027.expenses.id;


--
-- Name: fixed_asset_categories; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.fixed_asset_categories (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(100) NOT NULL,
    name_en character varying(100),
    useful_life_months integer DEFAULT 60 NOT NULL,
    depreciation_method character varying(20) DEFAULT 'straight_line'::character varying NOT NULL,
    depreciation_rate numeric(5,2) DEFAULT NULL::numeric,
    account_code character varying(20) NOT NULL,
    accumulated_depreciation_account_code character varying(20) CONSTRAINT fixed_asset_categories_accumulated_depreciation_accoun_not_null NOT NULL,
    depreciation_expense_account_code character varying(20) CONSTRAINT fixed_asset_categories_depreciation_expense_account_co_not_null NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_asset_categories_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.fixed_asset_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_asset_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.fixed_asset_categories_id_seq OWNED BY fy_t16_2027.fixed_asset_categories.id;


--
-- Name: fixed_asset_movements; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.fixed_asset_movements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_id integer NOT NULL,
    movement_type character varying(50) NOT NULL,
    movement_date date NOT NULL,
    amount numeric(14,2) DEFAULT 0.00 NOT NULL,
    accumulated_depreciation_change numeric(14,2) DEFAULT 0.00,
    reason text,
    reference_number character varying(50),
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_asset_movements_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.fixed_asset_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_asset_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.fixed_asset_movements_id_seq OWNED BY fy_t16_2027.fixed_asset_movements.id;


--
-- Name: fixed_assets; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.fixed_assets (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_code character varying(50) NOT NULL,
    asset_name character varying(150) NOT NULL,
    asset_type character varying(50) NOT NULL,
    category_id integer,
    serial_number character varying(100),
    manufacturer character varying(100),
    model character varying(100),
    purchase_date date NOT NULL,
    purchase_cost numeric(14,2) DEFAULT 0.00 NOT NULL,
    salvage_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    useful_life_months integer DEFAULT 60 NOT NULL,
    depreciation_method character varying(20) DEFAULT 'straight_line'::character varying NOT NULL,
    depreciation_rate numeric(5,2) DEFAULT NULL::numeric,
    accumulated_depreciation numeric(14,2) DEFAULT 0.00 NOT NULL,
    net_book_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    location character varying(100),
    custodian_id integer,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    disposed smallint DEFAULT 0 NOT NULL,
    disposed_date date,
    disposal_reason text,
    disposal_proceeds numeric(14,2) DEFAULT 0.00,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_assets_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.fixed_assets_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_assets_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.fixed_assets_id_seq OWNED BY fy_t16_2027.fixed_assets.id;


--
-- Name: general_payment_vouchers; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.general_payment_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    voucher_number character varying(30) NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    account_id integer NOT NULL,
    paid_to_name character varying(120) NOT NULL,
    reference_number character varying(80) DEFAULT NULL::character varying,
    notes text,
    journal_entry_id integer,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: general_payment_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.general_payment_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: general_payment_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.general_payment_vouchers_id_seq OWNED BY fy_t16_2027.general_payment_vouchers.id;


--
-- Name: general_receipt_vouchers; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.general_receipt_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    receipt_number character varying(30) NOT NULL,
    receipt_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    account_id integer NOT NULL,
    received_from_name character varying(120) NOT NULL,
    reference_number character varying(80) DEFAULT NULL::character varying,
    notes text,
    journal_entry_id integer,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: general_receipt_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.general_receipt_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: general_receipt_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.general_receipt_vouchers_id_seq OWNED BY fy_t16_2027.general_receipt_vouchers.id;


--
-- Name: institution_settings; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.institution_settings (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    shop_name_ar character varying(150) DEFAULT ''::character varying NOT NULL,
    shop_name_en character varying(150) DEFAULT ''::character varying NOT NULL,
    address_ar text,
    address_en text,
    logo_path character varying(255) DEFAULT NULL::character varying,
    phone character varying(30) DEFAULT NULL::character varying,
    email character varying(150) DEFAULT NULL::character varying,
    commercial_register character varying(80) DEFAULT NULL::character varying,
    tax_number character varying(80) DEFAULT NULL::character varying,
    backup_schedule_enabled smallint DEFAULT 0 NOT NULL,
    backup_frequency character varying(16) DEFAULT 'daily'::character varying NOT NULL,
    backup_time character(5) DEFAULT '02:00'::bpchar NOT NULL,
    backup_day_of_week smallint DEFAULT 6 NOT NULL,
    backup_day_of_month smallint DEFAULT 1 NOT NULL,
    backup_include_uploads smallint DEFAULT 1 NOT NULL,
    backup_retention_count integer DEFAULT 10 NOT NULL,
    backup_alert_enabled smallint DEFAULT 1 NOT NULL,
    backup_alert_hours integer DEFAULT 30 NOT NULL,
    last_backup_at timestamp without time zone,
    last_backup_status character varying(30) DEFAULT NULL::character varying,
    last_backup_message character varying(255) DEFAULT NULL::character varying,
    updated_by integer,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    fiscal_year_start_month integer DEFAULT 1 NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    accounting_period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    allow_open_periods smallint DEFAULT 0 NOT NULL,
    require_period_closure smallint DEFAULT 1 NOT NULL,
    currency_code character varying(3) DEFAULT 'SAR'::character varying NOT NULL,
    currency_symbol character varying(10) DEFAULT 'ر.س'::character varying NOT NULL,
    CONSTRAINT chk_accounting_period_type CHECK (((accounting_period_type)::text = ANY ((ARRAY['monthly'::character varying, 'quarterly'::character varying, 'semi_annually'::character varying, 'annually'::character varying])::text[]))),
    CONSTRAINT chk_fiscal_year_start_month CHECK (((fiscal_year_start_month >= 1) AND (fiscal_year_start_month <= 12))),
    CONSTRAINT chk_institution_settings_backup_frequency CHECK (((backup_frequency)::text = ANY ((ARRAY['daily'::character varying, 'weekly'::character varying, 'monthly'::character varying])::text[])))
);


--
-- Name: institution_settings_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.institution_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: institution_settings_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.institution_settings_id_seq OWNED BY fy_t16_2027.institution_settings.id;


--
-- Name: inventory_issue_items; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.inventory_issue_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    issue_id integer NOT NULL,
    product_id integer NOT NULL,
    quantity numeric(12,3) DEFAULT 0.000 NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    notes text
);


--
-- Name: inventory_issue_items_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.inventory_issue_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_issue_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.inventory_issue_items_id_seq OWNED BY fy_t16_2027.inventory_issue_items.id;


--
-- Name: inventory_issues; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.inventory_issues (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    issue_number character varying(30) NOT NULL,
    issue_date date NOT NULL,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: inventory_issues_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.inventory_issues_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_issues_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.inventory_issues_id_seq OWNED BY fy_t16_2027.inventory_issues.id;


--
-- Name: invoice_items; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.invoice_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_id integer NOT NULL,
    item_type character varying(50) NOT NULL,
    item_id integer,
    item_name character varying(120) NOT NULL,
    car_plate character varying(20) DEFAULT NULL::character varying,
    quantity numeric(12,3) DEFAULT 1.000 NOT NULL,
    unit_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    service_price numeric(12,2) DEFAULT NULL::numeric,
    total_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    product_used numeric(12,3) DEFAULT 0.000 NOT NULL,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: invoice_items_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.invoice_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoice_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.invoice_items_id_seq OWNED BY fy_t16_2027.invoice_items.id;


--
-- Name: invoices; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.invoices (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_number character varying(30) NOT NULL,
    customer_id integer NOT NULL,
    customer_car_id integer,
    employee_id integer,
    invoice_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    subtotal numeric(12,2) DEFAULT 0.00 NOT NULL,
    discount numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    cash_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    network_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    credit_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    status character varying(50) DEFAULT 'unpaid'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: invoices_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.invoices_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoices_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.invoices_id_seq OWNED BY fy_t16_2027.invoices.id;


--
-- Name: journal_entries; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.journal_entries (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    entry_date timestamp without time zone NOT NULL,
    reference_type character varying(50) DEFAULT NULL::character varying,
    reference_id integer,
    description text,
    total_debit numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_by integer,
    reversal_of_entry_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    period_id integer
);


--
-- Name: journal_entries_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.journal_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.journal_entries_id_seq OWNED BY fy_t16_2027.journal_entries.id;


--
-- Name: journal_entry_lines; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.journal_entry_lines (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    journal_entry_id integer NOT NULL,
    account_id integer NOT NULL,
    line_description character varying(255) DEFAULT NULL::character varying,
    debit numeric(12,2) DEFAULT 0.00 NOT NULL,
    credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    cost_center_id integer,
    branch_id integer
);


--
-- Name: journal_entry_lines_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.journal_entry_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_entry_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.journal_entry_lines_id_seq OWNED BY fy_t16_2027.journal_entry_lines.id;


--
-- Name: migrations; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.migrations (
    id bigint NOT NULL,
    migration_name character varying(255) NOT NULL,
    executed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    batch_number integer NOT NULL,
    checksum character varying(64) NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.migrations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.migrations_id_seq OWNED BY fy_t16_2027.migrations.id;


--
-- Name: payment_vouchers; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.payment_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    voucher_number character varying(30) NOT NULL,
    supplier_id integer NOT NULL,
    purchase_id integer NOT NULL,
    supplier_payment_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    voucher_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: payment_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.payment_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payment_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.payment_vouchers_id_seq OWNED BY fy_t16_2027.payment_vouchers.id;


--
-- Name: period_locks; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.period_locks (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    period_value integer NOT NULL,
    fiscal_year integer NOT NULL,
    is_locked boolean DEFAULT false NOT NULL,
    locked_by integer,
    locked_at timestamp without time zone,
    unlock_requested_by integer,
    unlock_requested_at timestamp without time zone,
    unlock_approved_by integer,
    unlock_approved_at timestamp without time zone,
    unlock_reason text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: period_locks_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.period_locks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: period_locks_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.period_locks_id_seq OWNED BY fy_t16_2027.period_locks.id;


--
-- Name: period_unlock_requests; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.period_unlock_requests (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    period_lock_id integer NOT NULL,
    requested_by integer NOT NULL,
    reason text NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone,
    approval_notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: period_unlock_requests_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.period_unlock_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: period_unlock_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.period_unlock_requests_id_seq OWNED BY fy_t16_2027.period_unlock_requests.id;


--
-- Name: platform_logs; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.platform_logs (
    id bigint NOT NULL,
    super_admin_id integer NOT NULL,
    action character varying(100) NOT NULL,
    target_type character varying(50),
    target_id integer,
    target_name character varying(150),
    description text,
    ip_address character varying(45),
    user_agent text,
    old_values jsonb,
    new_values jsonb,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_logs_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.platform_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.platform_logs_id_seq OWNED BY fy_t16_2027.platform_logs.id;


--
-- Name: platform_notifications; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.platform_notifications (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    type character varying(50) NOT NULL,
    title character varying(200) NOT NULL,
    message text,
    is_read smallint DEFAULT 0 NOT NULL,
    sent_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_notifications_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.platform_notifications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_notifications_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.platform_notifications_id_seq OWNED BY fy_t16_2027.platform_notifications.id;


--
-- Name: platform_tenants; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.platform_tenants (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    slug character varying(80) NOT NULL,
    email character varying(150),
    phone character varying(30),
    address text,
    package character varying(50) DEFAULT 'basic'::character varying NOT NULL,
    subscription_start date,
    subscription_end date,
    status character varying(30) DEFAULT 'active'::character varying NOT NULL,
    max_users integer DEFAULT 5 NOT NULL,
    max_storage_mb integer DEFAULT 1024 NOT NULL,
    allow_api_access smallint DEFAULT 0 NOT NULL,
    settings jsonb,
    created_by_super_admin integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_tenants_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.platform_tenants_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_tenants_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.platform_tenants_id_seq OWNED BY fy_t16_2027.platform_tenants.id;


--
-- Name: post_closing_tasks; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.post_closing_tasks (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    task_key character varying(50) NOT NULL,
    task_label character varying(200) NOT NULL,
    is_required boolean DEFAULT true,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    completed_by integer,
    completed_at timestamp without time zone,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: post_closing_tasks_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.post_closing_tasks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: post_closing_tasks_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.post_closing_tasks_id_seq OWNED BY fy_t16_2027.post_closing_tasks.id;


--
-- Name: products; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.products (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    unit character varying(20) DEFAULT 'piece'::character varying NOT NULL,
    current_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    consumption_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    min_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    avg_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    selling_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    supplier_id integer,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: products_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.products_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: products_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.products_id_seq OWNED BY fy_t16_2027.products.id;


--
-- Name: purchase_items; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.purchase_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    purchase_id integer NOT NULL,
    product_id integer,
    item_name character varying(120) NOT NULL,
    quantity numeric(12,3) DEFAULT 1.000 NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    last_purchase_price numeric(12,2) DEFAULT NULL::numeric,
    notes text
);


--
-- Name: purchase_items_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.purchase_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchase_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.purchase_items_id_seq OWNED BY fy_t16_2027.purchase_items.id;


--
-- Name: purchases; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.purchases (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    purchase_number character varying(30) NOT NULL,
    paper_invoice_number character varying(80) DEFAULT NULL::character varying,
    paper_invoice_pdf character varying(255) DEFAULT NULL::character varying,
    supplier_id integer,
    purchase_date date NOT NULL,
    received_date date,
    total_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    cash_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    network_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: purchases_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.purchases_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchases_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.purchases_id_seq OWNED BY fy_t16_2027.purchases.id;


--
-- Name: receipt_vouchers; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.receipt_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    receipt_number character varying(30) NOT NULL,
    customer_id integer NOT NULL,
    invoice_id integer,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    receipt_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: receipt_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.receipt_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: receipt_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.receipt_vouchers_id_seq OWNED BY fy_t16_2027.receipt_vouchers.id;


--
-- Name: remember_me_tokens; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.remember_me_tokens (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id bigint NOT NULL,
    selector character varying(32) NOT NULL,
    token_hash character varying(255) NOT NULL,
    expires_at timestamp without time zone NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    last_used_at timestamp without time zone,
    user_agent text,
    ip_address character varying(45)
);


--
-- Name: remember_me_tokens_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.remember_me_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: remember_me_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.remember_me_tokens_id_seq OWNED BY fy_t16_2027.remember_me_tokens.id;


--
-- Name: services; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.services (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    department_id integer,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    price numeric(12,2) DEFAULT 0.00 NOT NULL,
    is_fixed_price smallint DEFAULT 1 NOT NULL,
    duration_minutes integer DEFAULT 60 NOT NULL,
    commission_percentage numeric(5,2) DEFAULT 0.00 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: services_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.services_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: services_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.services_id_seq OWNED BY fy_t16_2027.services.id;


--
-- Name: stock_movements; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.stock_movements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    product_id integer NOT NULL,
    movement_type character varying(50) NOT NULL,
    quantity numeric(12,3) NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    reference_type character varying(50) DEFAULT NULL::character varying,
    reference_id integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: stock_movements_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.stock_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.stock_movements_id_seq OWNED BY fy_t16_2027.stock_movements.id;


--
-- Name: super_admins; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.super_admins (
    id bigint NOT NULL,
    username character varying(50) NOT NULL,
    email character varying(150) NOT NULL,
    password_hash character varying(255) NOT NULL,
    full_name character varying(150) NOT NULL,
    role character varying(50) DEFAULT 'super_admin'::character varying NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    last_login_at timestamp without time zone,
    last_login_ip character varying(45),
    password_changed_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: super_admins_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.super_admins_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: super_admins_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.super_admins_id_seq OWNED BY fy_t16_2027.super_admins.id;


--
-- Name: supplier_payments; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.supplier_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    payment_number character varying(30) NOT NULL,
    supplier_id integer NOT NULL,
    purchase_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: supplier_payments_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.supplier_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: supplier_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.supplier_payments_id_seq OWNED BY fy_t16_2027.supplier_payments.id;


--
-- Name: suppliers; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.suppliers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    contact_person character varying(120) DEFAULT NULL::character varying,
    phone character varying(20) DEFAULT NULL::character varying,
    email character varying(100) DEFAULT NULL::character varying,
    address text,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: suppliers_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.suppliers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: suppliers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.suppliers_id_seq OWNED BY fy_t16_2027.suppliers.id;


--
-- Name: system_backups; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.system_backups (
    id bigint NOT NULL,
    tenant_id integer,
    backup_name character varying(255) NOT NULL,
    backup_type character varying(16) DEFAULT 'manual'::character varying NOT NULL,
    file_path character varying(255) NOT NULL,
    file_size bigint DEFAULT 0 NOT NULL,
    checksum_sha1 character(40) DEFAULT NULL::bpchar,
    includes_uploads smallint DEFAULT 1 NOT NULL,
    status character varying(30) DEFAULT 'ready'::character varying NOT NULL,
    notes character varying(255) DEFAULT NULL::character varying,
    created_by integer,
    restored_by integer,
    restored_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: system_backups_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.system_backups_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: system_backups_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.system_backups_id_seq OWNED BY fy_t16_2027.system_backups.id;


--
-- Name: tenant_fiscal_schemas; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.tenant_fiscal_schemas (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    fiscal_year integer NOT NULL,
    schema_name character varying(80) NOT NULL,
    source_schema character varying(80) DEFAULT 'public'::character varying NOT NULL,
    status character varying(20) DEFAULT 'ready'::character varying NOT NULL,
    is_active boolean DEFAULT false NOT NULL,
    closing_batch_id bigint,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    activated_at timestamp without time zone,
    CONSTRAINT chk_tenant_fiscal_schemas_status CHECK (((status)::text = ANY ((ARRAY['ready'::character varying, 'archived'::character varying, 'failed'::character varying])::text[])))
);


--
-- Name: tenant_fiscal_schemas_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.tenant_fiscal_schemas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenant_fiscal_schemas_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.tenant_fiscal_schemas_id_seq OWNED BY fy_t16_2027.tenant_fiscal_schemas.id;


--
-- Name: tenants; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.tenants (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    slug character varying(120) NOT NULL,
    status character varying(50) DEFAULT 'active'::character varying NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: tenants_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.tenants_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenants_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.tenants_id_seq OWNED BY fy_t16_2027.tenants.id;


--
-- Name: user_account_audit; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.user_account_audit (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    target_user_id integer NOT NULL,
    changed_by_user_id integer NOT NULL,
    action_type character varying(50) NOT NULL,
    old_value text,
    new_value text,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: user_account_audit_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.user_account_audit_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_account_audit_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.user_account_audit_id_seq OWNED BY fy_t16_2027.user_account_audit.id;


--
-- Name: user_permission_audit; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.user_permission_audit (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    target_user_id integer NOT NULL,
    changed_by_user_id integer NOT NULL,
    changed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    allowed_modules_json text,
    notes text
);


--
-- Name: user_permission_audit_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.user_permission_audit_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_permission_audit_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.user_permission_audit_id_seq OWNED BY fy_t16_2027.user_permission_audit.id;


--
-- Name: user_permissions; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.user_permissions (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id integer NOT NULL,
    module_key character varying(50) NOT NULL,
    is_allowed smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: user_permissions_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.user_permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.user_permissions_id_seq OWNED BY fy_t16_2027.user_permissions.id;


--
-- Name: users; Type: TABLE; Schema: fy_t16_2027; Owner: -
--

CREATE TABLE fy_t16_2027.users (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    username character varying(50) NOT NULL,
    password character varying(255) NOT NULL,
    full_name character varying(100) NOT NULL,
    email character varying(100) DEFAULT NULL::character varying,
    employee_id integer,
    role character varying(50) DEFAULT 'employee'::character varying NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    permissions jsonb
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: fy_t16_2027; Owner: -
--

CREATE SEQUENCE fy_t16_2027.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t16_2027; Owner: -
--

ALTER SEQUENCE fy_t16_2027.users_id_seq OWNED BY fy_t16_2027.users.id;


--
-- Name: accounting_periods; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.accounting_periods (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    fiscal_year integer NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    period_value integer DEFAULT 1 NOT NULL,
    period_name character varying(100) NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    status character varying(20) DEFAULT 'open'::character varying NOT NULL,
    closed_at timestamp without time zone,
    closed_by integer,
    lock_reason text,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: accounting_periods_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.accounting_periods_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounting_periods_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.accounting_periods_id_seq OWNED BY fy_t17_2027.accounting_periods.id;


--
-- Name: accounts; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.accounts (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    account_code character varying(20) NOT NULL,
    account_name character varying(120) NOT NULL,
    account_type character varying(50) NOT NULL,
    is_system smallint DEFAULT 1 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: accounts_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.accounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounts_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.accounts_id_seq OWNED BY fy_t17_2027.accounts.id;


--
-- Name: activity_log; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.activity_log (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id integer NOT NULL,
    action character varying(100) NOT NULL,
    description text,
    ip_address character varying(45) DEFAULT NULL::character varying,
    user_agent text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    request_id character varying(64),
    module character varying(120),
    entity_type character varying(120),
    entity_id bigint,
    reason text,
    before_data jsonb,
    after_data jsonb,
    related_entity_type character varying(120),
    related_entity_id bigint,
    reversal_reason text
);


--
-- Name: activity_log_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.activity_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: activity_log_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.activity_log_id_seq OWNED BY fy_t17_2027.activity_log.id;


--
-- Name: annual_closing_approvals; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.annual_closing_approvals (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    approver_type character varying(20) DEFAULT 'super_admin'::character varying NOT NULL,
    approved_by integer,
    super_admin_id integer,
    approved_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    approval_notes text,
    signature_hash character varying(64),
    ip_address character varying(45),
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_approvals_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.annual_closing_approvals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_approvals_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.annual_closing_approvals_id_seq OWNED BY fy_t17_2027.annual_closing_approvals.id;


--
-- Name: annual_closing_batches; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.annual_closing_batches (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    batch_uuid uuid DEFAULT gen_random_uuid() NOT NULL,
    fiscal_year integer NOT NULL,
    status character varying(20) DEFAULT 'draft'::character varying NOT NULL,
    executed_by integer,
    executed_at timestamp without time zone,
    dry_run_result jsonb,
    final_result jsonb,
    rollback_reason text,
    rollback_requested_by integer,
    rollback_approved_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone
);


--
-- Name: annual_closing_batches_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.annual_closing_batches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_batches_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.annual_closing_batches_id_seq OWNED BY fy_t17_2027.annual_closing_batches.id;


--
-- Name: annual_closing_entries; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.annual_closing_entries (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    journal_entry_id integer,
    account_id integer NOT NULL,
    account_code character varying(20) NOT NULL,
    debit_amount numeric(15,2) DEFAULT 0.00 NOT NULL,
    credit_amount numeric(15,2) DEFAULT 0.00 NOT NULL,
    description text,
    is_reversed boolean DEFAULT false NOT NULL,
    reversed_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_entries_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.annual_closing_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.annual_closing_entries_id_seq OWNED BY fy_t17_2027.annual_closing_entries.id;


--
-- Name: annual_closing_sample_reviews; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.annual_closing_sample_reviews (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    entry_line_id integer NOT NULL,
    account_code character varying(20),
    account_name character varying(200),
    debit numeric(15,2),
    credit numeric(15,2),
    entry_date date,
    review_status character varying(20) DEFAULT 'pending'::character varying,
    reviewed_by integer,
    reviewed_at timestamp without time zone,
    is_passed boolean,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_sample_reviews_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.annual_closing_sample_reviews_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_sample_reviews_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.annual_closing_sample_reviews_id_seq OWNED BY fy_t17_2027.annual_closing_sample_reviews.id;


--
-- Name: annual_closing_steps; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.annual_closing_steps (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    step_name character varying(100) NOT NULL,
    step_order integer NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    error_message text,
    execution_time_ms integer,
    executed_at timestamp without time zone,
    details jsonb,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_steps_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.annual_closing_steps_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_steps_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.annual_closing_steps_id_seq OWNED BY fy_t17_2027.annual_closing_steps.id;


--
-- Name: cash_network_transfers; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.cash_network_transfers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    transfer_number character varying(30) NOT NULL,
    transfer_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    received_by_name character varying(120) NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: cash_network_transfers_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.cash_network_transfers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cash_network_transfers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.cash_network_transfers_id_seq OWNED BY fy_t17_2027.cash_network_transfers.id;


--
-- Name: customer_cars; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.customer_cars (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    customer_id integer NOT NULL,
    plate_number character varying(20) NOT NULL,
    car_name character varying(80) DEFAULT NULL::character varying,
    car_type character varying(80) NOT NULL,
    car_model character varying(80) DEFAULT NULL::character varying,
    car_color character varying(30) DEFAULT NULL::character varying,
    year character varying(10) DEFAULT NULL::character varying,
    vin character varying(50) DEFAULT NULL::character varying,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customer_cars_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.customer_cars_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_cars_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.customer_cars_id_seq OWNED BY fy_t17_2027.customer_cars.id;


--
-- Name: customer_payments; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.customer_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_id integer NOT NULL,
    customer_id integer NOT NULL,
    general_receipt_voucher_id integer,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customer_payments_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.customer_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.customer_payments_id_seq OWNED BY fy_t17_2027.customer_payments.id;


--
-- Name: customers; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.customers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    phone character varying(20) NOT NULL,
    alt_phone character varying(20) DEFAULT NULL::character varying,
    customer_type character varying(50) DEFAULT 'regular'::character varying NOT NULL,
    address text,
    notes text,
    total_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customers_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.customers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.customers_id_seq OWNED BY fy_t17_2027.customers.id;


--
-- Name: departments; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.departments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: departments_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.departments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: departments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.departments_id_seq OWNED BY fy_t17_2027.departments.id;


--
-- Name: depreciation_entries; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.depreciation_entries (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_id integer NOT NULL,
    entry_month character(7) NOT NULL,
    depreciation_amount numeric(14,2) DEFAULT 0.00 NOT NULL,
    accumulated_depreciation numeric(14,2) DEFAULT 0.00 NOT NULL,
    net_book_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    journal_entry_id integer,
    is_posted smallint DEFAULT 0 NOT NULL,
    posted_at timestamp without time zone,
    posted_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: depreciation_entries_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.depreciation_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: depreciation_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.depreciation_entries_id_seq OWNED BY fy_t17_2027.depreciation_entries.id;


--
-- Name: employee_advances; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.employee_advances (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    advance_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    advance_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    settled_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_advances_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.employee_advances_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_advances_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.employee_advances_id_seq OWNED BY fy_t17_2027.employee_advances.id;


--
-- Name: employee_commissions; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.employee_commissions (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    employee_id integer NOT NULL,
    invoice_id integer NOT NULL,
    commission_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    status character varying(50) DEFAULT 'pending'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_commissions_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.employee_commissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_commissions_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.employee_commissions_id_seq OWNED BY fy_t17_2027.employee_commissions.id;


--
-- Name: employee_penalties; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.employee_penalties (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    penalty_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    penalty_date date NOT NULL,
    penalty_type character varying(50) DEFAULT 'other'::character varying NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    settled_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    reason text NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_penalties_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.employee_penalties_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_penalties_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.employee_penalties_id_seq OWNED BY fy_t17_2027.employee_penalties.id;


--
-- Name: employee_salary_advance_settlements; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.employee_salary_advance_settlements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    salary_payment_id integer NOT NULL,
    advance_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_advance_settlements_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.employee_salary_advance_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_advance_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.employee_salary_advance_settlements_id_seq OWNED BY fy_t17_2027.employee_salary_advance_settlements.id;


--
-- Name: employee_salary_payments; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.employee_salary_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    payroll_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    payroll_month character(7) NOT NULL,
    period_start date NOT NULL,
    period_end date NOT NULL,
    base_salary_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    commission_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    gross_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    manual_adjustment_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    advances_deducted numeric(12,2) DEFAULT 0.00 NOT NULL,
    net_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    actual_paid_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    expense_id integer,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_payments_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.employee_salary_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.employee_salary_payments_id_seq OWNED BY fy_t17_2027.employee_salary_payments.id;


--
-- Name: employee_salary_penalty_settlements; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.employee_salary_penalty_settlements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    salary_payment_id integer NOT NULL,
    penalty_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_penalty_settlements_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.employee_salary_penalty_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_penalty_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.employee_salary_penalty_settlements_id_seq OWNED BY fy_t17_2027.employee_salary_penalty_settlements.id;


--
-- Name: employees; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.employees (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    national_id character varying(30) DEFAULT NULL::character varying,
    phone character varying(20) NOT NULL,
    email character varying(100) DEFAULT NULL::character varying,
    salary_type character varying(50) DEFAULT 'fixed'::character varying NOT NULL,
    base_salary numeric(12,2) DEFAULT 0.00 NOT NULL,
    commission_percentage numeric(5,2) DEFAULT 0.00 NOT NULL,
    hire_date date,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employees_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.employees_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employees_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.employees_id_seq OWNED BY fy_t17_2027.employees.id;


--
-- Name: expense_categories; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.expense_categories (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: expense_categories_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.expense_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: expense_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.expense_categories_id_seq OWNED BY fy_t17_2027.expense_categories.id;


--
-- Name: expenses; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.expenses (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    category_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    expense_date date NOT NULL,
    description text,
    reference_number character varying(50) DEFAULT NULL::character varying,
    paid_by integer NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: expenses_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.expenses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: expenses_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.expenses_id_seq OWNED BY fy_t17_2027.expenses.id;


--
-- Name: fixed_asset_categories; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.fixed_asset_categories (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(100) NOT NULL,
    name_en character varying(100),
    useful_life_months integer DEFAULT 60 NOT NULL,
    depreciation_method character varying(20) DEFAULT 'straight_line'::character varying NOT NULL,
    depreciation_rate numeric(5,2) DEFAULT NULL::numeric,
    account_code character varying(20) NOT NULL,
    accumulated_depreciation_account_code character varying(20) CONSTRAINT fixed_asset_categories_accumulated_depreciation_accoun_not_null NOT NULL,
    depreciation_expense_account_code character varying(20) CONSTRAINT fixed_asset_categories_depreciation_expense_account_co_not_null NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_asset_categories_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.fixed_asset_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_asset_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.fixed_asset_categories_id_seq OWNED BY fy_t17_2027.fixed_asset_categories.id;


--
-- Name: fixed_asset_movements; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.fixed_asset_movements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_id integer NOT NULL,
    movement_type character varying(50) NOT NULL,
    movement_date date NOT NULL,
    amount numeric(14,2) DEFAULT 0.00 NOT NULL,
    accumulated_depreciation_change numeric(14,2) DEFAULT 0.00,
    reason text,
    reference_number character varying(50),
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_asset_movements_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.fixed_asset_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_asset_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.fixed_asset_movements_id_seq OWNED BY fy_t17_2027.fixed_asset_movements.id;


--
-- Name: fixed_assets; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.fixed_assets (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_code character varying(50) NOT NULL,
    asset_name character varying(150) NOT NULL,
    asset_type character varying(50) NOT NULL,
    category_id integer,
    serial_number character varying(100),
    manufacturer character varying(100),
    model character varying(100),
    purchase_date date NOT NULL,
    purchase_cost numeric(14,2) DEFAULT 0.00 NOT NULL,
    salvage_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    useful_life_months integer DEFAULT 60 NOT NULL,
    depreciation_method character varying(20) DEFAULT 'straight_line'::character varying NOT NULL,
    depreciation_rate numeric(5,2) DEFAULT NULL::numeric,
    accumulated_depreciation numeric(14,2) DEFAULT 0.00 NOT NULL,
    net_book_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    location character varying(100),
    custodian_id integer,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    disposed smallint DEFAULT 0 NOT NULL,
    disposed_date date,
    disposal_reason text,
    disposal_proceeds numeric(14,2) DEFAULT 0.00,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_assets_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.fixed_assets_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_assets_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.fixed_assets_id_seq OWNED BY fy_t17_2027.fixed_assets.id;


--
-- Name: general_payment_vouchers; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.general_payment_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    voucher_number character varying(30) NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    account_id integer NOT NULL,
    paid_to_name character varying(120) NOT NULL,
    reference_number character varying(80) DEFAULT NULL::character varying,
    notes text,
    journal_entry_id integer,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: general_payment_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.general_payment_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: general_payment_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.general_payment_vouchers_id_seq OWNED BY fy_t17_2027.general_payment_vouchers.id;


--
-- Name: general_receipt_vouchers; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.general_receipt_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    receipt_number character varying(30) NOT NULL,
    receipt_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    account_id integer NOT NULL,
    received_from_name character varying(120) NOT NULL,
    reference_number character varying(80) DEFAULT NULL::character varying,
    notes text,
    journal_entry_id integer,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: general_receipt_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.general_receipt_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: general_receipt_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.general_receipt_vouchers_id_seq OWNED BY fy_t17_2027.general_receipt_vouchers.id;


--
-- Name: institution_settings; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.institution_settings (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    shop_name_ar character varying(150) DEFAULT ''::character varying NOT NULL,
    shop_name_en character varying(150) DEFAULT ''::character varying NOT NULL,
    address_ar text,
    address_en text,
    logo_path character varying(255) DEFAULT NULL::character varying,
    phone character varying(30) DEFAULT NULL::character varying,
    email character varying(150) DEFAULT NULL::character varying,
    commercial_register character varying(80) DEFAULT NULL::character varying,
    tax_number character varying(80) DEFAULT NULL::character varying,
    backup_schedule_enabled smallint DEFAULT 0 NOT NULL,
    backup_frequency character varying(16) DEFAULT 'daily'::character varying NOT NULL,
    backup_time character(5) DEFAULT '02:00'::bpchar NOT NULL,
    backup_day_of_week smallint DEFAULT 6 NOT NULL,
    backup_day_of_month smallint DEFAULT 1 NOT NULL,
    backup_include_uploads smallint DEFAULT 1 NOT NULL,
    backup_retention_count integer DEFAULT 10 NOT NULL,
    backup_alert_enabled smallint DEFAULT 1 NOT NULL,
    backup_alert_hours integer DEFAULT 30 NOT NULL,
    last_backup_at timestamp without time zone,
    last_backup_status character varying(30) DEFAULT NULL::character varying,
    last_backup_message character varying(255) DEFAULT NULL::character varying,
    updated_by integer,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    fiscal_year_start_month integer DEFAULT 1 NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    accounting_period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    allow_open_periods smallint DEFAULT 0 NOT NULL,
    require_period_closure smallint DEFAULT 1 NOT NULL,
    currency_code character varying(3) DEFAULT 'SAR'::character varying NOT NULL,
    currency_symbol character varying(10) DEFAULT 'ر.س'::character varying NOT NULL,
    CONSTRAINT chk_accounting_period_type CHECK (((accounting_period_type)::text = ANY ((ARRAY['monthly'::character varying, 'quarterly'::character varying, 'semi_annually'::character varying, 'annually'::character varying])::text[]))),
    CONSTRAINT chk_fiscal_year_start_month CHECK (((fiscal_year_start_month >= 1) AND (fiscal_year_start_month <= 12))),
    CONSTRAINT chk_institution_settings_backup_frequency CHECK (((backup_frequency)::text = ANY ((ARRAY['daily'::character varying, 'weekly'::character varying, 'monthly'::character varying])::text[])))
);


--
-- Name: institution_settings_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.institution_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: institution_settings_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.institution_settings_id_seq OWNED BY fy_t17_2027.institution_settings.id;


--
-- Name: inventory_issue_items; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.inventory_issue_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    issue_id integer NOT NULL,
    product_id integer NOT NULL,
    quantity numeric(12,3) DEFAULT 0.000 NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    notes text
);


--
-- Name: inventory_issue_items_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.inventory_issue_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_issue_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.inventory_issue_items_id_seq OWNED BY fy_t17_2027.inventory_issue_items.id;


--
-- Name: inventory_issues; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.inventory_issues (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    issue_number character varying(30) NOT NULL,
    issue_date date NOT NULL,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: inventory_issues_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.inventory_issues_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_issues_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.inventory_issues_id_seq OWNED BY fy_t17_2027.inventory_issues.id;


--
-- Name: invoice_items; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.invoice_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_id integer NOT NULL,
    item_type character varying(50) NOT NULL,
    item_id integer,
    item_name character varying(120) NOT NULL,
    car_plate character varying(20) DEFAULT NULL::character varying,
    quantity numeric(12,3) DEFAULT 1.000 NOT NULL,
    unit_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    service_price numeric(12,2) DEFAULT NULL::numeric,
    total_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    product_used numeric(12,3) DEFAULT 0.000 NOT NULL,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: invoice_items_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.invoice_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoice_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.invoice_items_id_seq OWNED BY fy_t17_2027.invoice_items.id;


--
-- Name: invoices; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.invoices (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_number character varying(30) NOT NULL,
    customer_id integer NOT NULL,
    customer_car_id integer,
    employee_id integer,
    invoice_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    subtotal numeric(12,2) DEFAULT 0.00 NOT NULL,
    discount numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    cash_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    network_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    credit_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    status character varying(50) DEFAULT 'unpaid'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: invoices_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.invoices_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoices_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.invoices_id_seq OWNED BY fy_t17_2027.invoices.id;


--
-- Name: journal_entries; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.journal_entries (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    entry_date timestamp without time zone NOT NULL,
    reference_type character varying(50) DEFAULT NULL::character varying,
    reference_id integer,
    description text,
    total_debit numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_by integer,
    reversal_of_entry_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    period_id integer
);


--
-- Name: journal_entries_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.journal_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.journal_entries_id_seq OWNED BY fy_t17_2027.journal_entries.id;


--
-- Name: journal_entry_lines; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.journal_entry_lines (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    journal_entry_id integer NOT NULL,
    account_id integer NOT NULL,
    line_description character varying(255) DEFAULT NULL::character varying,
    debit numeric(12,2) DEFAULT 0.00 NOT NULL,
    credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    cost_center_id integer,
    branch_id integer
);


--
-- Name: journal_entry_lines_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.journal_entry_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_entry_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.journal_entry_lines_id_seq OWNED BY fy_t17_2027.journal_entry_lines.id;


--
-- Name: migrations; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.migrations (
    id bigint NOT NULL,
    migration_name character varying(255) NOT NULL,
    executed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    batch_number integer NOT NULL,
    checksum character varying(64) NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.migrations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.migrations_id_seq OWNED BY fy_t17_2027.migrations.id;


--
-- Name: payment_vouchers; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.payment_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    voucher_number character varying(30) NOT NULL,
    supplier_id integer NOT NULL,
    purchase_id integer NOT NULL,
    supplier_payment_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    voucher_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: payment_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.payment_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payment_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.payment_vouchers_id_seq OWNED BY fy_t17_2027.payment_vouchers.id;


--
-- Name: period_locks; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.period_locks (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    period_value integer NOT NULL,
    fiscal_year integer NOT NULL,
    is_locked boolean DEFAULT false NOT NULL,
    locked_by integer,
    locked_at timestamp without time zone,
    unlock_requested_by integer,
    unlock_requested_at timestamp without time zone,
    unlock_approved_by integer,
    unlock_approved_at timestamp without time zone,
    unlock_reason text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: period_locks_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.period_locks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: period_locks_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.period_locks_id_seq OWNED BY fy_t17_2027.period_locks.id;


--
-- Name: period_unlock_requests; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.period_unlock_requests (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    period_lock_id integer NOT NULL,
    requested_by integer NOT NULL,
    reason text NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone,
    approval_notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: period_unlock_requests_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.period_unlock_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: period_unlock_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.period_unlock_requests_id_seq OWNED BY fy_t17_2027.period_unlock_requests.id;


--
-- Name: platform_logs; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.platform_logs (
    id bigint NOT NULL,
    super_admin_id integer NOT NULL,
    action character varying(100) NOT NULL,
    target_type character varying(50),
    target_id integer,
    target_name character varying(150),
    description text,
    ip_address character varying(45),
    user_agent text,
    old_values jsonb,
    new_values jsonb,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_logs_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.platform_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.platform_logs_id_seq OWNED BY fy_t17_2027.platform_logs.id;


--
-- Name: platform_notifications; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.platform_notifications (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    type character varying(50) NOT NULL,
    title character varying(200) NOT NULL,
    message text,
    is_read smallint DEFAULT 0 NOT NULL,
    sent_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_notifications_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.platform_notifications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_notifications_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.platform_notifications_id_seq OWNED BY fy_t17_2027.platform_notifications.id;


--
-- Name: platform_tenants; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.platform_tenants (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    slug character varying(80) NOT NULL,
    email character varying(150),
    phone character varying(30),
    address text,
    package character varying(50) DEFAULT 'basic'::character varying NOT NULL,
    subscription_start date,
    subscription_end date,
    status character varying(30) DEFAULT 'active'::character varying NOT NULL,
    max_users integer DEFAULT 5 NOT NULL,
    max_storage_mb integer DEFAULT 1024 NOT NULL,
    allow_api_access smallint DEFAULT 0 NOT NULL,
    settings jsonb,
    created_by_super_admin integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_tenants_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.platform_tenants_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_tenants_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.platform_tenants_id_seq OWNED BY fy_t17_2027.platform_tenants.id;


--
-- Name: post_closing_tasks; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.post_closing_tasks (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    task_key character varying(50) NOT NULL,
    task_label character varying(200) NOT NULL,
    is_required boolean DEFAULT true,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    completed_by integer,
    completed_at timestamp without time zone,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: post_closing_tasks_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.post_closing_tasks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: post_closing_tasks_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.post_closing_tasks_id_seq OWNED BY fy_t17_2027.post_closing_tasks.id;


--
-- Name: products; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.products (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    unit character varying(20) DEFAULT 'piece'::character varying NOT NULL,
    current_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    consumption_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    min_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    avg_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    selling_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    supplier_id integer,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: products_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.products_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: products_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.products_id_seq OWNED BY fy_t17_2027.products.id;


--
-- Name: purchase_items; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.purchase_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    purchase_id integer NOT NULL,
    product_id integer,
    item_name character varying(120) NOT NULL,
    quantity numeric(12,3) DEFAULT 1.000 NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    last_purchase_price numeric(12,2) DEFAULT NULL::numeric,
    notes text
);


--
-- Name: purchase_items_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.purchase_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchase_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.purchase_items_id_seq OWNED BY fy_t17_2027.purchase_items.id;


--
-- Name: purchases; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.purchases (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    purchase_number character varying(30) NOT NULL,
    paper_invoice_number character varying(80) DEFAULT NULL::character varying,
    paper_invoice_pdf character varying(255) DEFAULT NULL::character varying,
    supplier_id integer,
    purchase_date date NOT NULL,
    received_date date,
    total_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    cash_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    network_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: purchases_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.purchases_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchases_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.purchases_id_seq OWNED BY fy_t17_2027.purchases.id;


--
-- Name: receipt_vouchers; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.receipt_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    receipt_number character varying(30) NOT NULL,
    customer_id integer NOT NULL,
    invoice_id integer,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    receipt_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: receipt_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.receipt_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: receipt_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.receipt_vouchers_id_seq OWNED BY fy_t17_2027.receipt_vouchers.id;


--
-- Name: remember_me_tokens; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.remember_me_tokens (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id bigint NOT NULL,
    selector character varying(32) NOT NULL,
    token_hash character varying(255) NOT NULL,
    expires_at timestamp without time zone NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    last_used_at timestamp without time zone,
    user_agent text,
    ip_address character varying(45)
);


--
-- Name: remember_me_tokens_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.remember_me_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: remember_me_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.remember_me_tokens_id_seq OWNED BY fy_t17_2027.remember_me_tokens.id;


--
-- Name: services; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.services (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    department_id integer,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    price numeric(12,2) DEFAULT 0.00 NOT NULL,
    is_fixed_price smallint DEFAULT 1 NOT NULL,
    duration_minutes integer DEFAULT 60 NOT NULL,
    commission_percentage numeric(5,2) DEFAULT 0.00 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: services_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.services_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: services_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.services_id_seq OWNED BY fy_t17_2027.services.id;


--
-- Name: stock_movements; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.stock_movements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    product_id integer NOT NULL,
    movement_type character varying(50) NOT NULL,
    quantity numeric(12,3) NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    reference_type character varying(50) DEFAULT NULL::character varying,
    reference_id integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: stock_movements_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.stock_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.stock_movements_id_seq OWNED BY fy_t17_2027.stock_movements.id;


--
-- Name: super_admins; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.super_admins (
    id bigint NOT NULL,
    username character varying(50) NOT NULL,
    email character varying(150) NOT NULL,
    password_hash character varying(255) NOT NULL,
    full_name character varying(150) NOT NULL,
    role character varying(50) DEFAULT 'super_admin'::character varying NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    last_login_at timestamp without time zone,
    last_login_ip character varying(45),
    password_changed_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: super_admins_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.super_admins_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: super_admins_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.super_admins_id_seq OWNED BY fy_t17_2027.super_admins.id;


--
-- Name: supplier_payments; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.supplier_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    payment_number character varying(30) NOT NULL,
    supplier_id integer NOT NULL,
    purchase_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: supplier_payments_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.supplier_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: supplier_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.supplier_payments_id_seq OWNED BY fy_t17_2027.supplier_payments.id;


--
-- Name: suppliers; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.suppliers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    contact_person character varying(120) DEFAULT NULL::character varying,
    phone character varying(20) DEFAULT NULL::character varying,
    email character varying(100) DEFAULT NULL::character varying,
    address text,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: suppliers_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.suppliers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: suppliers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.suppliers_id_seq OWNED BY fy_t17_2027.suppliers.id;


--
-- Name: system_backups; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.system_backups (
    id bigint NOT NULL,
    tenant_id integer,
    backup_name character varying(255) NOT NULL,
    backup_type character varying(16) DEFAULT 'manual'::character varying NOT NULL,
    file_path character varying(255) NOT NULL,
    file_size bigint DEFAULT 0 NOT NULL,
    checksum_sha1 character(40) DEFAULT NULL::bpchar,
    includes_uploads smallint DEFAULT 1 NOT NULL,
    status character varying(30) DEFAULT 'ready'::character varying NOT NULL,
    notes character varying(255) DEFAULT NULL::character varying,
    created_by integer,
    restored_by integer,
    restored_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: system_backups_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.system_backups_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: system_backups_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.system_backups_id_seq OWNED BY fy_t17_2027.system_backups.id;


--
-- Name: tenant_fiscal_schemas; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.tenant_fiscal_schemas (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    fiscal_year integer NOT NULL,
    schema_name character varying(80) NOT NULL,
    source_schema character varying(80) DEFAULT 'public'::character varying NOT NULL,
    status character varying(20) DEFAULT 'ready'::character varying NOT NULL,
    is_active boolean DEFAULT false NOT NULL,
    closing_batch_id bigint,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    activated_at timestamp without time zone,
    CONSTRAINT chk_tenant_fiscal_schemas_status CHECK (((status)::text = ANY ((ARRAY['ready'::character varying, 'archived'::character varying, 'failed'::character varying])::text[])))
);


--
-- Name: tenant_fiscal_schemas_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.tenant_fiscal_schemas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenant_fiscal_schemas_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.tenant_fiscal_schemas_id_seq OWNED BY fy_t17_2027.tenant_fiscal_schemas.id;


--
-- Name: tenants; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.tenants (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    slug character varying(120) NOT NULL,
    status character varying(50) DEFAULT 'active'::character varying NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: tenants_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.tenants_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenants_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.tenants_id_seq OWNED BY fy_t17_2027.tenants.id;


--
-- Name: user_account_audit; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.user_account_audit (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    target_user_id integer NOT NULL,
    changed_by_user_id integer NOT NULL,
    action_type character varying(50) NOT NULL,
    old_value text,
    new_value text,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: user_account_audit_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.user_account_audit_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_account_audit_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.user_account_audit_id_seq OWNED BY fy_t17_2027.user_account_audit.id;


--
-- Name: user_permission_audit; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.user_permission_audit (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    target_user_id integer NOT NULL,
    changed_by_user_id integer NOT NULL,
    changed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    allowed_modules_json text,
    notes text
);


--
-- Name: user_permission_audit_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.user_permission_audit_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_permission_audit_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.user_permission_audit_id_seq OWNED BY fy_t17_2027.user_permission_audit.id;


--
-- Name: user_permissions; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.user_permissions (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id integer NOT NULL,
    module_key character varying(50) NOT NULL,
    is_allowed smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: user_permissions_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.user_permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.user_permissions_id_seq OWNED BY fy_t17_2027.user_permissions.id;


--
-- Name: users; Type: TABLE; Schema: fy_t17_2027; Owner: -
--

CREATE TABLE fy_t17_2027.users (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    username character varying(50) NOT NULL,
    password character varying(255) NOT NULL,
    full_name character varying(100) NOT NULL,
    email character varying(100) DEFAULT NULL::character varying,
    employee_id integer,
    role character varying(50) DEFAULT 'employee'::character varying NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    permissions jsonb
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: fy_t17_2027; Owner: -
--

CREATE SEQUENCE fy_t17_2027.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t17_2027; Owner: -
--

ALTER SEQUENCE fy_t17_2027.users_id_seq OWNED BY fy_t17_2027.users.id;


--
-- Name: accounting_periods; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.accounting_periods (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    fiscal_year integer NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    period_value integer DEFAULT 1 NOT NULL,
    period_name character varying(100) NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    status character varying(20) DEFAULT 'open'::character varying NOT NULL,
    closed_at timestamp without time zone,
    closed_by integer,
    lock_reason text,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: accounting_periods_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.accounting_periods_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounting_periods_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.accounting_periods_id_seq OWNED BY fy_t18_2027.accounting_periods.id;


--
-- Name: accounts; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.accounts (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    account_code character varying(20) NOT NULL,
    account_name character varying(120) NOT NULL,
    account_type character varying(50) NOT NULL,
    is_system smallint DEFAULT 1 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: accounts_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.accounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounts_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.accounts_id_seq OWNED BY fy_t18_2027.accounts.id;


--
-- Name: activity_log; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.activity_log (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id integer NOT NULL,
    action character varying(100) NOT NULL,
    description text,
    ip_address character varying(45) DEFAULT NULL::character varying,
    user_agent text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    request_id character varying(64),
    module character varying(120),
    entity_type character varying(120),
    entity_id bigint,
    reason text,
    before_data jsonb,
    after_data jsonb,
    related_entity_type character varying(120),
    related_entity_id bigint,
    reversal_reason text
);


--
-- Name: activity_log_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.activity_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: activity_log_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.activity_log_id_seq OWNED BY fy_t18_2027.activity_log.id;


--
-- Name: annual_closing_approvals; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.annual_closing_approvals (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    approver_type character varying(20) DEFAULT 'super_admin'::character varying NOT NULL,
    approved_by integer,
    super_admin_id integer,
    approved_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    approval_notes text,
    signature_hash character varying(64),
    ip_address character varying(45),
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_approvals_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.annual_closing_approvals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_approvals_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.annual_closing_approvals_id_seq OWNED BY fy_t18_2027.annual_closing_approvals.id;


--
-- Name: annual_closing_batches; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.annual_closing_batches (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    batch_uuid uuid DEFAULT gen_random_uuid() NOT NULL,
    fiscal_year integer NOT NULL,
    status character varying(20) DEFAULT 'draft'::character varying NOT NULL,
    executed_by integer,
    executed_at timestamp without time zone,
    dry_run_result jsonb,
    final_result jsonb,
    rollback_reason text,
    rollback_requested_by integer,
    rollback_approved_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone
);


--
-- Name: annual_closing_batches_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.annual_closing_batches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_batches_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.annual_closing_batches_id_seq OWNED BY fy_t18_2027.annual_closing_batches.id;


--
-- Name: annual_closing_entries; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.annual_closing_entries (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    journal_entry_id integer,
    account_id integer NOT NULL,
    account_code character varying(20) NOT NULL,
    debit_amount numeric(15,2) DEFAULT 0.00 NOT NULL,
    credit_amount numeric(15,2) DEFAULT 0.00 NOT NULL,
    description text,
    is_reversed boolean DEFAULT false NOT NULL,
    reversed_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_entries_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.annual_closing_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.annual_closing_entries_id_seq OWNED BY fy_t18_2027.annual_closing_entries.id;


--
-- Name: annual_closing_sample_reviews; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.annual_closing_sample_reviews (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    entry_line_id integer NOT NULL,
    account_code character varying(20),
    account_name character varying(200),
    debit numeric(15,2),
    credit numeric(15,2),
    entry_date date,
    review_status character varying(20) DEFAULT 'pending'::character varying,
    reviewed_by integer,
    reviewed_at timestamp without time zone,
    is_passed boolean,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_sample_reviews_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.annual_closing_sample_reviews_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_sample_reviews_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.annual_closing_sample_reviews_id_seq OWNED BY fy_t18_2027.annual_closing_sample_reviews.id;


--
-- Name: annual_closing_steps; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.annual_closing_steps (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    step_name character varying(100) NOT NULL,
    step_order integer NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    error_message text,
    execution_time_ms integer,
    executed_at timestamp without time zone,
    details jsonb,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_steps_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.annual_closing_steps_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_steps_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.annual_closing_steps_id_seq OWNED BY fy_t18_2027.annual_closing_steps.id;


--
-- Name: cash_network_transfers; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.cash_network_transfers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    transfer_number character varying(30) NOT NULL,
    transfer_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    received_by_name character varying(120) NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: cash_network_transfers_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.cash_network_transfers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cash_network_transfers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.cash_network_transfers_id_seq OWNED BY fy_t18_2027.cash_network_transfers.id;


--
-- Name: customer_cars; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.customer_cars (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    customer_id integer NOT NULL,
    plate_number character varying(20) NOT NULL,
    car_name character varying(80) DEFAULT NULL::character varying,
    car_type character varying(80) NOT NULL,
    car_model character varying(80) DEFAULT NULL::character varying,
    car_color character varying(30) DEFAULT NULL::character varying,
    year character varying(10) DEFAULT NULL::character varying,
    vin character varying(50) DEFAULT NULL::character varying,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customer_cars_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.customer_cars_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_cars_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.customer_cars_id_seq OWNED BY fy_t18_2027.customer_cars.id;


--
-- Name: customer_payments; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.customer_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_id integer NOT NULL,
    customer_id integer NOT NULL,
    general_receipt_voucher_id integer,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customer_payments_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.customer_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.customer_payments_id_seq OWNED BY fy_t18_2027.customer_payments.id;


--
-- Name: customers; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.customers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    phone character varying(20) NOT NULL,
    alt_phone character varying(20) DEFAULT NULL::character varying,
    customer_type character varying(50) DEFAULT 'regular'::character varying NOT NULL,
    address text,
    notes text,
    total_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customers_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.customers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.customers_id_seq OWNED BY fy_t18_2027.customers.id;


--
-- Name: departments; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.departments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: departments_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.departments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: departments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.departments_id_seq OWNED BY fy_t18_2027.departments.id;


--
-- Name: depreciation_entries; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.depreciation_entries (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_id integer NOT NULL,
    entry_month character(7) NOT NULL,
    depreciation_amount numeric(14,2) DEFAULT 0.00 NOT NULL,
    accumulated_depreciation numeric(14,2) DEFAULT 0.00 NOT NULL,
    net_book_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    journal_entry_id integer,
    is_posted smallint DEFAULT 0 NOT NULL,
    posted_at timestamp without time zone,
    posted_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: depreciation_entries_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.depreciation_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: depreciation_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.depreciation_entries_id_seq OWNED BY fy_t18_2027.depreciation_entries.id;


--
-- Name: employee_advances; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.employee_advances (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    advance_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    advance_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    settled_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_advances_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.employee_advances_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_advances_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.employee_advances_id_seq OWNED BY fy_t18_2027.employee_advances.id;


--
-- Name: employee_commissions; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.employee_commissions (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    employee_id integer NOT NULL,
    invoice_id integer NOT NULL,
    commission_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    status character varying(50) DEFAULT 'pending'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_commissions_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.employee_commissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_commissions_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.employee_commissions_id_seq OWNED BY fy_t18_2027.employee_commissions.id;


--
-- Name: employee_penalties; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.employee_penalties (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    penalty_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    penalty_date date NOT NULL,
    penalty_type character varying(50) DEFAULT 'other'::character varying NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    settled_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    reason text NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_penalties_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.employee_penalties_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_penalties_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.employee_penalties_id_seq OWNED BY fy_t18_2027.employee_penalties.id;


--
-- Name: employee_salary_advance_settlements; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.employee_salary_advance_settlements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    salary_payment_id integer NOT NULL,
    advance_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_advance_settlements_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.employee_salary_advance_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_advance_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.employee_salary_advance_settlements_id_seq OWNED BY fy_t18_2027.employee_salary_advance_settlements.id;


--
-- Name: employee_salary_payments; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.employee_salary_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    payroll_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    payroll_month character(7) NOT NULL,
    period_start date NOT NULL,
    period_end date NOT NULL,
    base_salary_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    commission_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    gross_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    manual_adjustment_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    advances_deducted numeric(12,2) DEFAULT 0.00 NOT NULL,
    net_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    actual_paid_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    expense_id integer,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_payments_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.employee_salary_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.employee_salary_payments_id_seq OWNED BY fy_t18_2027.employee_salary_payments.id;


--
-- Name: employee_salary_penalty_settlements; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.employee_salary_penalty_settlements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    salary_payment_id integer NOT NULL,
    penalty_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_penalty_settlements_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.employee_salary_penalty_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_penalty_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.employee_salary_penalty_settlements_id_seq OWNED BY fy_t18_2027.employee_salary_penalty_settlements.id;


--
-- Name: employees; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.employees (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    national_id character varying(30) DEFAULT NULL::character varying,
    phone character varying(20) NOT NULL,
    email character varying(100) DEFAULT NULL::character varying,
    salary_type character varying(50) DEFAULT 'fixed'::character varying NOT NULL,
    base_salary numeric(12,2) DEFAULT 0.00 NOT NULL,
    commission_percentage numeric(5,2) DEFAULT 0.00 NOT NULL,
    hire_date date,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employees_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.employees_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employees_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.employees_id_seq OWNED BY fy_t18_2027.employees.id;


--
-- Name: expense_categories; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.expense_categories (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: expense_categories_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.expense_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: expense_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.expense_categories_id_seq OWNED BY fy_t18_2027.expense_categories.id;


--
-- Name: expenses; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.expenses (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    category_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    expense_date date NOT NULL,
    description text,
    reference_number character varying(50) DEFAULT NULL::character varying,
    paid_by integer NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: expenses_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.expenses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: expenses_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.expenses_id_seq OWNED BY fy_t18_2027.expenses.id;


--
-- Name: fixed_asset_categories; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.fixed_asset_categories (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(100) NOT NULL,
    name_en character varying(100),
    useful_life_months integer DEFAULT 60 NOT NULL,
    depreciation_method character varying(20) DEFAULT 'straight_line'::character varying NOT NULL,
    depreciation_rate numeric(5,2) DEFAULT NULL::numeric,
    account_code character varying(20) NOT NULL,
    accumulated_depreciation_account_code character varying(20) CONSTRAINT fixed_asset_categories_accumulated_depreciation_accoun_not_null NOT NULL,
    depreciation_expense_account_code character varying(20) CONSTRAINT fixed_asset_categories_depreciation_expense_account_co_not_null NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_asset_categories_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.fixed_asset_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_asset_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.fixed_asset_categories_id_seq OWNED BY fy_t18_2027.fixed_asset_categories.id;


--
-- Name: fixed_asset_movements; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.fixed_asset_movements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_id integer NOT NULL,
    movement_type character varying(50) NOT NULL,
    movement_date date NOT NULL,
    amount numeric(14,2) DEFAULT 0.00 NOT NULL,
    accumulated_depreciation_change numeric(14,2) DEFAULT 0.00,
    reason text,
    reference_number character varying(50),
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_asset_movements_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.fixed_asset_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_asset_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.fixed_asset_movements_id_seq OWNED BY fy_t18_2027.fixed_asset_movements.id;


--
-- Name: fixed_assets; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.fixed_assets (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_code character varying(50) NOT NULL,
    asset_name character varying(150) NOT NULL,
    asset_type character varying(50) NOT NULL,
    category_id integer,
    serial_number character varying(100),
    manufacturer character varying(100),
    model character varying(100),
    purchase_date date NOT NULL,
    purchase_cost numeric(14,2) DEFAULT 0.00 NOT NULL,
    salvage_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    useful_life_months integer DEFAULT 60 NOT NULL,
    depreciation_method character varying(20) DEFAULT 'straight_line'::character varying NOT NULL,
    depreciation_rate numeric(5,2) DEFAULT NULL::numeric,
    accumulated_depreciation numeric(14,2) DEFAULT 0.00 NOT NULL,
    net_book_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    location character varying(100),
    custodian_id integer,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    disposed smallint DEFAULT 0 NOT NULL,
    disposed_date date,
    disposal_reason text,
    disposal_proceeds numeric(14,2) DEFAULT 0.00,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_assets_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.fixed_assets_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_assets_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.fixed_assets_id_seq OWNED BY fy_t18_2027.fixed_assets.id;


--
-- Name: general_payment_vouchers; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.general_payment_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    voucher_number character varying(30) NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    account_id integer NOT NULL,
    paid_to_name character varying(120) NOT NULL,
    reference_number character varying(80) DEFAULT NULL::character varying,
    notes text,
    journal_entry_id integer,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: general_payment_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.general_payment_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: general_payment_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.general_payment_vouchers_id_seq OWNED BY fy_t18_2027.general_payment_vouchers.id;


--
-- Name: general_receipt_vouchers; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.general_receipt_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    receipt_number character varying(30) NOT NULL,
    receipt_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    account_id integer NOT NULL,
    received_from_name character varying(120) NOT NULL,
    reference_number character varying(80) DEFAULT NULL::character varying,
    notes text,
    journal_entry_id integer,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: general_receipt_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.general_receipt_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: general_receipt_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.general_receipt_vouchers_id_seq OWNED BY fy_t18_2027.general_receipt_vouchers.id;


--
-- Name: institution_settings; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.institution_settings (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    shop_name_ar character varying(150) DEFAULT ''::character varying NOT NULL,
    shop_name_en character varying(150) DEFAULT ''::character varying NOT NULL,
    address_ar text,
    address_en text,
    logo_path character varying(255) DEFAULT NULL::character varying,
    phone character varying(30) DEFAULT NULL::character varying,
    email character varying(150) DEFAULT NULL::character varying,
    commercial_register character varying(80) DEFAULT NULL::character varying,
    tax_number character varying(80) DEFAULT NULL::character varying,
    backup_schedule_enabled smallint DEFAULT 0 NOT NULL,
    backup_frequency character varying(16) DEFAULT 'daily'::character varying NOT NULL,
    backup_time character(5) DEFAULT '02:00'::bpchar NOT NULL,
    backup_day_of_week smallint DEFAULT 6 NOT NULL,
    backup_day_of_month smallint DEFAULT 1 NOT NULL,
    backup_include_uploads smallint DEFAULT 1 NOT NULL,
    backup_retention_count integer DEFAULT 10 NOT NULL,
    backup_alert_enabled smallint DEFAULT 1 NOT NULL,
    backup_alert_hours integer DEFAULT 30 NOT NULL,
    last_backup_at timestamp without time zone,
    last_backup_status character varying(30) DEFAULT NULL::character varying,
    last_backup_message character varying(255) DEFAULT NULL::character varying,
    updated_by integer,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    fiscal_year_start_month integer DEFAULT 1 NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    accounting_period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    allow_open_periods smallint DEFAULT 0 NOT NULL,
    require_period_closure smallint DEFAULT 1 NOT NULL,
    currency_code character varying(3) DEFAULT 'SAR'::character varying NOT NULL,
    currency_symbol character varying(10) DEFAULT 'ر.س'::character varying NOT NULL,
    CONSTRAINT chk_accounting_period_type CHECK (((accounting_period_type)::text = ANY ((ARRAY['monthly'::character varying, 'quarterly'::character varying, 'semi_annually'::character varying, 'annually'::character varying])::text[]))),
    CONSTRAINT chk_fiscal_year_start_month CHECK (((fiscal_year_start_month >= 1) AND (fiscal_year_start_month <= 12))),
    CONSTRAINT chk_institution_settings_backup_frequency CHECK (((backup_frequency)::text = ANY ((ARRAY['daily'::character varying, 'weekly'::character varying, 'monthly'::character varying])::text[])))
);


--
-- Name: institution_settings_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.institution_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: institution_settings_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.institution_settings_id_seq OWNED BY fy_t18_2027.institution_settings.id;


--
-- Name: inventory_issue_items; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.inventory_issue_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    issue_id integer NOT NULL,
    product_id integer NOT NULL,
    quantity numeric(12,3) DEFAULT 0.000 NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    notes text
);


--
-- Name: inventory_issue_items_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.inventory_issue_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_issue_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.inventory_issue_items_id_seq OWNED BY fy_t18_2027.inventory_issue_items.id;


--
-- Name: inventory_issues; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.inventory_issues (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    issue_number character varying(30) NOT NULL,
    issue_date date NOT NULL,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: inventory_issues_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.inventory_issues_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_issues_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.inventory_issues_id_seq OWNED BY fy_t18_2027.inventory_issues.id;


--
-- Name: invoice_items; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.invoice_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_id integer NOT NULL,
    item_type character varying(50) NOT NULL,
    item_id integer,
    item_name character varying(120) NOT NULL,
    car_plate character varying(20) DEFAULT NULL::character varying,
    quantity numeric(12,3) DEFAULT 1.000 NOT NULL,
    unit_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    service_price numeric(12,2) DEFAULT NULL::numeric,
    total_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    product_used numeric(12,3) DEFAULT 0.000 NOT NULL,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: invoice_items_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.invoice_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoice_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.invoice_items_id_seq OWNED BY fy_t18_2027.invoice_items.id;


--
-- Name: invoices; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.invoices (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_number character varying(30) NOT NULL,
    customer_id integer NOT NULL,
    customer_car_id integer,
    employee_id integer,
    invoice_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    subtotal numeric(12,2) DEFAULT 0.00 NOT NULL,
    discount numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    cash_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    network_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    credit_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    status character varying(50) DEFAULT 'unpaid'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: invoices_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.invoices_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoices_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.invoices_id_seq OWNED BY fy_t18_2027.invoices.id;


--
-- Name: journal_entries; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.journal_entries (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    entry_date timestamp without time zone NOT NULL,
    reference_type character varying(50) DEFAULT NULL::character varying,
    reference_id integer,
    description text,
    total_debit numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_by integer,
    reversal_of_entry_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    period_id integer
);


--
-- Name: journal_entries_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.journal_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.journal_entries_id_seq OWNED BY fy_t18_2027.journal_entries.id;


--
-- Name: journal_entry_lines; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.journal_entry_lines (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    journal_entry_id integer NOT NULL,
    account_id integer NOT NULL,
    line_description character varying(255) DEFAULT NULL::character varying,
    debit numeric(12,2) DEFAULT 0.00 NOT NULL,
    credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    cost_center_id integer,
    branch_id integer
);


--
-- Name: journal_entry_lines_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.journal_entry_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_entry_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.journal_entry_lines_id_seq OWNED BY fy_t18_2027.journal_entry_lines.id;


--
-- Name: migrations; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.migrations (
    id bigint NOT NULL,
    migration_name character varying(255) NOT NULL,
    executed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    batch_number integer NOT NULL,
    checksum character varying(64) NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.migrations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.migrations_id_seq OWNED BY fy_t18_2027.migrations.id;


--
-- Name: payment_vouchers; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.payment_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    voucher_number character varying(30) NOT NULL,
    supplier_id integer NOT NULL,
    purchase_id integer NOT NULL,
    supplier_payment_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    voucher_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: payment_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.payment_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payment_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.payment_vouchers_id_seq OWNED BY fy_t18_2027.payment_vouchers.id;


--
-- Name: period_locks; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.period_locks (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    period_value integer NOT NULL,
    fiscal_year integer NOT NULL,
    is_locked boolean DEFAULT false NOT NULL,
    locked_by integer,
    locked_at timestamp without time zone,
    unlock_requested_by integer,
    unlock_requested_at timestamp without time zone,
    unlock_approved_by integer,
    unlock_approved_at timestamp without time zone,
    unlock_reason text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: period_locks_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.period_locks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: period_locks_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.period_locks_id_seq OWNED BY fy_t18_2027.period_locks.id;


--
-- Name: period_unlock_requests; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.period_unlock_requests (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    period_lock_id integer NOT NULL,
    requested_by integer NOT NULL,
    reason text NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone,
    approval_notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: period_unlock_requests_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.period_unlock_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: period_unlock_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.period_unlock_requests_id_seq OWNED BY fy_t18_2027.period_unlock_requests.id;


--
-- Name: platform_logs; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.platform_logs (
    id bigint NOT NULL,
    super_admin_id integer NOT NULL,
    action character varying(100) NOT NULL,
    target_type character varying(50),
    target_id integer,
    target_name character varying(150),
    description text,
    ip_address character varying(45),
    user_agent text,
    old_values jsonb,
    new_values jsonb,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_logs_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.platform_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.platform_logs_id_seq OWNED BY fy_t18_2027.platform_logs.id;


--
-- Name: platform_notifications; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.platform_notifications (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    type character varying(50) NOT NULL,
    title character varying(200) NOT NULL,
    message text,
    is_read smallint DEFAULT 0 NOT NULL,
    sent_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_notifications_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.platform_notifications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_notifications_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.platform_notifications_id_seq OWNED BY fy_t18_2027.platform_notifications.id;


--
-- Name: platform_tenants; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.platform_tenants (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    slug character varying(80) NOT NULL,
    email character varying(150),
    phone character varying(30),
    address text,
    package character varying(50) DEFAULT 'basic'::character varying NOT NULL,
    subscription_start date,
    subscription_end date,
    status character varying(30) DEFAULT 'active'::character varying NOT NULL,
    max_users integer DEFAULT 5 NOT NULL,
    max_storage_mb integer DEFAULT 1024 NOT NULL,
    allow_api_access smallint DEFAULT 0 NOT NULL,
    settings jsonb,
    created_by_super_admin integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_tenants_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.platform_tenants_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_tenants_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.platform_tenants_id_seq OWNED BY fy_t18_2027.platform_tenants.id;


--
-- Name: post_closing_tasks; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.post_closing_tasks (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    task_key character varying(50) NOT NULL,
    task_label character varying(200) NOT NULL,
    is_required boolean DEFAULT true,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    completed_by integer,
    completed_at timestamp without time zone,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: post_closing_tasks_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.post_closing_tasks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: post_closing_tasks_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.post_closing_tasks_id_seq OWNED BY fy_t18_2027.post_closing_tasks.id;


--
-- Name: products; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.products (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    unit character varying(20) DEFAULT 'piece'::character varying NOT NULL,
    current_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    consumption_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    min_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    avg_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    selling_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    supplier_id integer,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: products_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.products_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: products_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.products_id_seq OWNED BY fy_t18_2027.products.id;


--
-- Name: purchase_items; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.purchase_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    purchase_id integer NOT NULL,
    product_id integer,
    item_name character varying(120) NOT NULL,
    quantity numeric(12,3) DEFAULT 1.000 NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    last_purchase_price numeric(12,2) DEFAULT NULL::numeric,
    notes text
);


--
-- Name: purchase_items_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.purchase_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchase_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.purchase_items_id_seq OWNED BY fy_t18_2027.purchase_items.id;


--
-- Name: purchases; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.purchases (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    purchase_number character varying(30) NOT NULL,
    paper_invoice_number character varying(80) DEFAULT NULL::character varying,
    paper_invoice_pdf character varying(255) DEFAULT NULL::character varying,
    supplier_id integer,
    purchase_date date NOT NULL,
    received_date date,
    total_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    cash_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    network_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: purchases_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.purchases_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchases_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.purchases_id_seq OWNED BY fy_t18_2027.purchases.id;


--
-- Name: receipt_vouchers; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.receipt_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    receipt_number character varying(30) NOT NULL,
    customer_id integer NOT NULL,
    invoice_id integer,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    receipt_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: receipt_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.receipt_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: receipt_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.receipt_vouchers_id_seq OWNED BY fy_t18_2027.receipt_vouchers.id;


--
-- Name: remember_me_tokens; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.remember_me_tokens (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id bigint NOT NULL,
    selector character varying(32) NOT NULL,
    token_hash character varying(255) NOT NULL,
    expires_at timestamp without time zone NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    last_used_at timestamp without time zone,
    user_agent text,
    ip_address character varying(45)
);


--
-- Name: remember_me_tokens_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.remember_me_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: remember_me_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.remember_me_tokens_id_seq OWNED BY fy_t18_2027.remember_me_tokens.id;


--
-- Name: services; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.services (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    department_id integer,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    price numeric(12,2) DEFAULT 0.00 NOT NULL,
    is_fixed_price smallint DEFAULT 1 NOT NULL,
    duration_minutes integer DEFAULT 60 NOT NULL,
    commission_percentage numeric(5,2) DEFAULT 0.00 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: services_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.services_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: services_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.services_id_seq OWNED BY fy_t18_2027.services.id;


--
-- Name: stock_movements; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.stock_movements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    product_id integer NOT NULL,
    movement_type character varying(50) NOT NULL,
    quantity numeric(12,3) NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    reference_type character varying(50) DEFAULT NULL::character varying,
    reference_id integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: stock_movements_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.stock_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.stock_movements_id_seq OWNED BY fy_t18_2027.stock_movements.id;


--
-- Name: super_admins; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.super_admins (
    id bigint NOT NULL,
    username character varying(50) NOT NULL,
    email character varying(150) NOT NULL,
    password_hash character varying(255) NOT NULL,
    full_name character varying(150) NOT NULL,
    role character varying(50) DEFAULT 'super_admin'::character varying NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    last_login_at timestamp without time zone,
    last_login_ip character varying(45),
    password_changed_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: super_admins_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.super_admins_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: super_admins_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.super_admins_id_seq OWNED BY fy_t18_2027.super_admins.id;


--
-- Name: supplier_payments; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.supplier_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    payment_number character varying(30) NOT NULL,
    supplier_id integer NOT NULL,
    purchase_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: supplier_payments_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.supplier_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: supplier_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.supplier_payments_id_seq OWNED BY fy_t18_2027.supplier_payments.id;


--
-- Name: suppliers; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.suppliers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    contact_person character varying(120) DEFAULT NULL::character varying,
    phone character varying(20) DEFAULT NULL::character varying,
    email character varying(100) DEFAULT NULL::character varying,
    address text,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: suppliers_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.suppliers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: suppliers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.suppliers_id_seq OWNED BY fy_t18_2027.suppliers.id;


--
-- Name: system_backups; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.system_backups (
    id bigint NOT NULL,
    tenant_id integer,
    backup_name character varying(255) NOT NULL,
    backup_type character varying(16) DEFAULT 'manual'::character varying NOT NULL,
    file_path character varying(255) NOT NULL,
    file_size bigint DEFAULT 0 NOT NULL,
    checksum_sha1 character(40) DEFAULT NULL::bpchar,
    includes_uploads smallint DEFAULT 1 NOT NULL,
    status character varying(30) DEFAULT 'ready'::character varying NOT NULL,
    notes character varying(255) DEFAULT NULL::character varying,
    created_by integer,
    restored_by integer,
    restored_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: system_backups_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.system_backups_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: system_backups_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.system_backups_id_seq OWNED BY fy_t18_2027.system_backups.id;


--
-- Name: tenant_fiscal_schemas; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.tenant_fiscal_schemas (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    fiscal_year integer NOT NULL,
    schema_name character varying(80) NOT NULL,
    source_schema character varying(80) DEFAULT 'public'::character varying NOT NULL,
    status character varying(20) DEFAULT 'ready'::character varying NOT NULL,
    is_active boolean DEFAULT false NOT NULL,
    closing_batch_id bigint,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    activated_at timestamp without time zone,
    CONSTRAINT chk_tenant_fiscal_schemas_status CHECK (((status)::text = ANY ((ARRAY['ready'::character varying, 'archived'::character varying, 'failed'::character varying])::text[])))
);


--
-- Name: tenant_fiscal_schemas_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.tenant_fiscal_schemas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenant_fiscal_schemas_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.tenant_fiscal_schemas_id_seq OWNED BY fy_t18_2027.tenant_fiscal_schemas.id;


--
-- Name: tenants; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.tenants (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    slug character varying(120) NOT NULL,
    status character varying(50) DEFAULT 'active'::character varying NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: tenants_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.tenants_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenants_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.tenants_id_seq OWNED BY fy_t18_2027.tenants.id;


--
-- Name: user_account_audit; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.user_account_audit (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    target_user_id integer NOT NULL,
    changed_by_user_id integer NOT NULL,
    action_type character varying(50) NOT NULL,
    old_value text,
    new_value text,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: user_account_audit_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.user_account_audit_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_account_audit_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.user_account_audit_id_seq OWNED BY fy_t18_2027.user_account_audit.id;


--
-- Name: user_permission_audit; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.user_permission_audit (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    target_user_id integer NOT NULL,
    changed_by_user_id integer NOT NULL,
    changed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    allowed_modules_json text,
    notes text
);


--
-- Name: user_permission_audit_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.user_permission_audit_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_permission_audit_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.user_permission_audit_id_seq OWNED BY fy_t18_2027.user_permission_audit.id;


--
-- Name: user_permissions; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.user_permissions (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id integer NOT NULL,
    module_key character varying(50) NOT NULL,
    is_allowed smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: user_permissions_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.user_permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.user_permissions_id_seq OWNED BY fy_t18_2027.user_permissions.id;


--
-- Name: users; Type: TABLE; Schema: fy_t18_2027; Owner: -
--

CREATE TABLE fy_t18_2027.users (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    username character varying(50) NOT NULL,
    password character varying(255) NOT NULL,
    full_name character varying(100) NOT NULL,
    email character varying(100) DEFAULT NULL::character varying,
    employee_id integer,
    role character varying(50) DEFAULT 'employee'::character varying NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    permissions jsonb
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: fy_t18_2027; Owner: -
--

CREATE SEQUENCE fy_t18_2027.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t18_2027; Owner: -
--

ALTER SEQUENCE fy_t18_2027.users_id_seq OWNED BY fy_t18_2027.users.id;


--
-- Name: accounting_periods; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.accounting_periods (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    fiscal_year integer NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    period_value integer DEFAULT 1 NOT NULL,
    period_name character varying(100) NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    status character varying(20) DEFAULT 'open'::character varying NOT NULL,
    closed_at timestamp without time zone,
    closed_by integer,
    lock_reason text,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: accounting_periods_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.accounting_periods_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounting_periods_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.accounting_periods_id_seq OWNED BY fy_t4_2027.accounting_periods.id;


--
-- Name: accounts; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.accounts (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    account_code character varying(20) NOT NULL,
    account_name character varying(120) NOT NULL,
    account_type character varying(50) NOT NULL,
    is_system smallint DEFAULT 1 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: accounts_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.accounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounts_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.accounts_id_seq OWNED BY fy_t4_2027.accounts.id;


--
-- Name: activity_log; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.activity_log (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id integer NOT NULL,
    action character varying(100) NOT NULL,
    description text,
    ip_address character varying(45) DEFAULT NULL::character varying,
    user_agent text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    request_id character varying(64),
    module character varying(120),
    entity_type character varying(120),
    entity_id bigint,
    reason text,
    before_data jsonb,
    after_data jsonb,
    related_entity_type character varying(120),
    related_entity_id bigint,
    reversal_reason text
);


--
-- Name: activity_log_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.activity_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: activity_log_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.activity_log_id_seq OWNED BY fy_t4_2027.activity_log.id;


--
-- Name: annual_closing_approvals; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.annual_closing_approvals (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    approver_type character varying(20) DEFAULT 'super_admin'::character varying NOT NULL,
    approved_by integer,
    super_admin_id integer,
    approved_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    approval_notes text,
    signature_hash character varying(64),
    ip_address character varying(45),
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_approvals_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.annual_closing_approvals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_approvals_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.annual_closing_approvals_id_seq OWNED BY fy_t4_2027.annual_closing_approvals.id;


--
-- Name: annual_closing_batches; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.annual_closing_batches (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    batch_uuid uuid DEFAULT gen_random_uuid() NOT NULL,
    fiscal_year integer NOT NULL,
    status character varying(20) DEFAULT 'draft'::character varying NOT NULL,
    executed_by integer,
    executed_at timestamp without time zone,
    dry_run_result jsonb,
    final_result jsonb,
    rollback_reason text,
    rollback_requested_by integer,
    rollback_approved_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone
);


--
-- Name: annual_closing_batches_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.annual_closing_batches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_batches_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.annual_closing_batches_id_seq OWNED BY fy_t4_2027.annual_closing_batches.id;


--
-- Name: annual_closing_entries; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.annual_closing_entries (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    journal_entry_id integer,
    account_id integer NOT NULL,
    account_code character varying(20) NOT NULL,
    debit_amount numeric(15,2) DEFAULT 0.00 NOT NULL,
    credit_amount numeric(15,2) DEFAULT 0.00 NOT NULL,
    description text,
    is_reversed boolean DEFAULT false NOT NULL,
    reversed_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_entries_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.annual_closing_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.annual_closing_entries_id_seq OWNED BY fy_t4_2027.annual_closing_entries.id;


--
-- Name: annual_closing_sample_reviews; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.annual_closing_sample_reviews (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    entry_line_id integer NOT NULL,
    account_code character varying(20),
    account_name character varying(200),
    debit numeric(15,2),
    credit numeric(15,2),
    entry_date date,
    review_status character varying(20) DEFAULT 'pending'::character varying,
    reviewed_by integer,
    reviewed_at timestamp without time zone,
    is_passed boolean,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_sample_reviews_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.annual_closing_sample_reviews_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_sample_reviews_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.annual_closing_sample_reviews_id_seq OWNED BY fy_t4_2027.annual_closing_sample_reviews.id;


--
-- Name: annual_closing_steps; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.annual_closing_steps (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    step_name character varying(100) NOT NULL,
    step_order integer NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    error_message text,
    execution_time_ms integer,
    executed_at timestamp without time zone,
    details jsonb,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_steps_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.annual_closing_steps_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_steps_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.annual_closing_steps_id_seq OWNED BY fy_t4_2027.annual_closing_steps.id;


--
-- Name: cash_network_transfers; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.cash_network_transfers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    transfer_number character varying(30) NOT NULL,
    transfer_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    received_by_name character varying(120) NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: cash_network_transfers_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.cash_network_transfers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cash_network_transfers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.cash_network_transfers_id_seq OWNED BY fy_t4_2027.cash_network_transfers.id;


--
-- Name: customer_cars; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.customer_cars (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    customer_id integer NOT NULL,
    plate_number character varying(20) NOT NULL,
    car_name character varying(80) DEFAULT NULL::character varying,
    car_type character varying(80) NOT NULL,
    car_model character varying(80) DEFAULT NULL::character varying,
    car_color character varying(30) DEFAULT NULL::character varying,
    year character varying(10) DEFAULT NULL::character varying,
    vin character varying(50) DEFAULT NULL::character varying,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customer_cars_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.customer_cars_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_cars_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.customer_cars_id_seq OWNED BY fy_t4_2027.customer_cars.id;


--
-- Name: customer_payments; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.customer_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_id integer NOT NULL,
    customer_id integer NOT NULL,
    general_receipt_voucher_id integer,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customer_payments_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.customer_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.customer_payments_id_seq OWNED BY fy_t4_2027.customer_payments.id;


--
-- Name: customers; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.customers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    phone character varying(20) NOT NULL,
    alt_phone character varying(20) DEFAULT NULL::character varying,
    customer_type character varying(50) DEFAULT 'regular'::character varying NOT NULL,
    address text,
    notes text,
    total_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customers_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.customers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.customers_id_seq OWNED BY fy_t4_2027.customers.id;


--
-- Name: departments; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.departments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: departments_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.departments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: departments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.departments_id_seq OWNED BY fy_t4_2027.departments.id;


--
-- Name: depreciation_entries; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.depreciation_entries (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_id integer NOT NULL,
    entry_month character(7) NOT NULL,
    depreciation_amount numeric(14,2) DEFAULT 0.00 NOT NULL,
    accumulated_depreciation numeric(14,2) DEFAULT 0.00 NOT NULL,
    net_book_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    journal_entry_id integer,
    is_posted smallint DEFAULT 0 NOT NULL,
    posted_at timestamp without time zone,
    posted_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: depreciation_entries_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.depreciation_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: depreciation_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.depreciation_entries_id_seq OWNED BY fy_t4_2027.depreciation_entries.id;


--
-- Name: employee_advances; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.employee_advances (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    advance_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    advance_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    settled_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_advances_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.employee_advances_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_advances_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.employee_advances_id_seq OWNED BY fy_t4_2027.employee_advances.id;


--
-- Name: employee_commissions; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.employee_commissions (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    employee_id integer NOT NULL,
    invoice_id integer NOT NULL,
    commission_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    status character varying(50) DEFAULT 'pending'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_commissions_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.employee_commissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_commissions_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.employee_commissions_id_seq OWNED BY fy_t4_2027.employee_commissions.id;


--
-- Name: employee_penalties; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.employee_penalties (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    penalty_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    penalty_date date NOT NULL,
    penalty_type character varying(50) DEFAULT 'other'::character varying NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    settled_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    reason text NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_penalties_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.employee_penalties_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_penalties_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.employee_penalties_id_seq OWNED BY fy_t4_2027.employee_penalties.id;


--
-- Name: employee_salary_advance_settlements; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.employee_salary_advance_settlements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    salary_payment_id integer NOT NULL,
    advance_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_advance_settlements_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.employee_salary_advance_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_advance_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.employee_salary_advance_settlements_id_seq OWNED BY fy_t4_2027.employee_salary_advance_settlements.id;


--
-- Name: employee_salary_payments; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.employee_salary_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    payroll_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    payroll_month character(7) NOT NULL,
    period_start date NOT NULL,
    period_end date NOT NULL,
    base_salary_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    commission_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    gross_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    manual_adjustment_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    advances_deducted numeric(12,2) DEFAULT 0.00 NOT NULL,
    net_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    actual_paid_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    expense_id integer,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_payments_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.employee_salary_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.employee_salary_payments_id_seq OWNED BY fy_t4_2027.employee_salary_payments.id;


--
-- Name: employee_salary_penalty_settlements; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.employee_salary_penalty_settlements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    salary_payment_id integer NOT NULL,
    penalty_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_penalty_settlements_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.employee_salary_penalty_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_penalty_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.employee_salary_penalty_settlements_id_seq OWNED BY fy_t4_2027.employee_salary_penalty_settlements.id;


--
-- Name: employees; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.employees (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    national_id character varying(30) DEFAULT NULL::character varying,
    phone character varying(20) NOT NULL,
    email character varying(100) DEFAULT NULL::character varying,
    salary_type character varying(50) DEFAULT 'fixed'::character varying NOT NULL,
    base_salary numeric(12,2) DEFAULT 0.00 NOT NULL,
    commission_percentage numeric(5,2) DEFAULT 0.00 NOT NULL,
    hire_date date,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employees_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.employees_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employees_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.employees_id_seq OWNED BY fy_t4_2027.employees.id;


--
-- Name: expense_categories; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.expense_categories (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: expense_categories_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.expense_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: expense_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.expense_categories_id_seq OWNED BY fy_t4_2027.expense_categories.id;


--
-- Name: expenses; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.expenses (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    category_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    expense_date date NOT NULL,
    description text,
    reference_number character varying(50) DEFAULT NULL::character varying,
    paid_by integer NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: expenses_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.expenses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: expenses_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.expenses_id_seq OWNED BY fy_t4_2027.expenses.id;


--
-- Name: fixed_asset_categories; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.fixed_asset_categories (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(100) NOT NULL,
    name_en character varying(100),
    useful_life_months integer DEFAULT 60 NOT NULL,
    depreciation_method character varying(20) DEFAULT 'straight_line'::character varying NOT NULL,
    depreciation_rate numeric(5,2) DEFAULT NULL::numeric,
    account_code character varying(20) NOT NULL,
    accumulated_depreciation_account_code character varying(20) CONSTRAINT fixed_asset_categories_accumulated_depreciation_accoun_not_null NOT NULL,
    depreciation_expense_account_code character varying(20) CONSTRAINT fixed_asset_categories_depreciation_expense_account_co_not_null NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_asset_categories_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.fixed_asset_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_asset_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.fixed_asset_categories_id_seq OWNED BY fy_t4_2027.fixed_asset_categories.id;


--
-- Name: fixed_asset_movements; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.fixed_asset_movements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_id integer NOT NULL,
    movement_type character varying(50) NOT NULL,
    movement_date date NOT NULL,
    amount numeric(14,2) DEFAULT 0.00 NOT NULL,
    accumulated_depreciation_change numeric(14,2) DEFAULT 0.00,
    reason text,
    reference_number character varying(50),
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_asset_movements_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.fixed_asset_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_asset_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.fixed_asset_movements_id_seq OWNED BY fy_t4_2027.fixed_asset_movements.id;


--
-- Name: fixed_assets; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.fixed_assets (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_code character varying(50) NOT NULL,
    asset_name character varying(150) NOT NULL,
    asset_type character varying(50) NOT NULL,
    category_id integer,
    serial_number character varying(100),
    manufacturer character varying(100),
    model character varying(100),
    purchase_date date NOT NULL,
    purchase_cost numeric(14,2) DEFAULT 0.00 NOT NULL,
    salvage_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    useful_life_months integer DEFAULT 60 NOT NULL,
    depreciation_method character varying(20) DEFAULT 'straight_line'::character varying NOT NULL,
    depreciation_rate numeric(5,2) DEFAULT NULL::numeric,
    accumulated_depreciation numeric(14,2) DEFAULT 0.00 NOT NULL,
    net_book_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    location character varying(100),
    custodian_id integer,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    disposed smallint DEFAULT 0 NOT NULL,
    disposed_date date,
    disposal_reason text,
    disposal_proceeds numeric(14,2) DEFAULT 0.00,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_assets_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.fixed_assets_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_assets_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.fixed_assets_id_seq OWNED BY fy_t4_2027.fixed_assets.id;


--
-- Name: general_payment_vouchers; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.general_payment_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    voucher_number character varying(30) NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    account_id integer NOT NULL,
    paid_to_name character varying(120) NOT NULL,
    reference_number character varying(80) DEFAULT NULL::character varying,
    notes text,
    journal_entry_id integer,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: general_payment_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.general_payment_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: general_payment_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.general_payment_vouchers_id_seq OWNED BY fy_t4_2027.general_payment_vouchers.id;


--
-- Name: general_receipt_vouchers; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.general_receipt_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    receipt_number character varying(30) NOT NULL,
    receipt_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    account_id integer NOT NULL,
    received_from_name character varying(120) NOT NULL,
    reference_number character varying(80) DEFAULT NULL::character varying,
    notes text,
    journal_entry_id integer,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: general_receipt_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.general_receipt_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: general_receipt_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.general_receipt_vouchers_id_seq OWNED BY fy_t4_2027.general_receipt_vouchers.id;


--
-- Name: institution_settings; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.institution_settings (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    shop_name_ar character varying(150) DEFAULT ''::character varying NOT NULL,
    shop_name_en character varying(150) DEFAULT ''::character varying NOT NULL,
    address_ar text,
    address_en text,
    logo_path character varying(255) DEFAULT NULL::character varying,
    phone character varying(30) DEFAULT NULL::character varying,
    email character varying(150) DEFAULT NULL::character varying,
    commercial_register character varying(80) DEFAULT NULL::character varying,
    tax_number character varying(80) DEFAULT NULL::character varying,
    backup_schedule_enabled smallint DEFAULT 0 NOT NULL,
    backup_frequency character varying(16) DEFAULT 'daily'::character varying NOT NULL,
    backup_time character(5) DEFAULT '02:00'::bpchar NOT NULL,
    backup_day_of_week smallint DEFAULT 6 NOT NULL,
    backup_day_of_month smallint DEFAULT 1 NOT NULL,
    backup_include_uploads smallint DEFAULT 1 NOT NULL,
    backup_retention_count integer DEFAULT 10 NOT NULL,
    backup_alert_enabled smallint DEFAULT 1 NOT NULL,
    backup_alert_hours integer DEFAULT 30 NOT NULL,
    last_backup_at timestamp without time zone,
    last_backup_status character varying(30) DEFAULT NULL::character varying,
    last_backup_message character varying(255) DEFAULT NULL::character varying,
    updated_by integer,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    fiscal_year_start_month integer DEFAULT 1 NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    accounting_period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    allow_open_periods smallint DEFAULT 0 NOT NULL,
    require_period_closure smallint DEFAULT 1 NOT NULL,
    currency_code character varying(3) DEFAULT 'SAR'::character varying NOT NULL,
    currency_symbol character varying(10) DEFAULT 'ر.س'::character varying NOT NULL,
    CONSTRAINT chk_accounting_period_type CHECK (((accounting_period_type)::text = ANY ((ARRAY['monthly'::character varying, 'quarterly'::character varying, 'semi_annually'::character varying, 'annually'::character varying])::text[]))),
    CONSTRAINT chk_fiscal_year_start_month CHECK (((fiscal_year_start_month >= 1) AND (fiscal_year_start_month <= 12))),
    CONSTRAINT chk_institution_settings_backup_frequency CHECK (((backup_frequency)::text = ANY ((ARRAY['daily'::character varying, 'weekly'::character varying, 'monthly'::character varying])::text[])))
);


--
-- Name: institution_settings_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.institution_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: institution_settings_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.institution_settings_id_seq OWNED BY fy_t4_2027.institution_settings.id;


--
-- Name: inventory_issue_items; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.inventory_issue_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    issue_id integer NOT NULL,
    product_id integer NOT NULL,
    quantity numeric(12,3) DEFAULT 0.000 NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    notes text
);


--
-- Name: inventory_issue_items_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.inventory_issue_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_issue_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.inventory_issue_items_id_seq OWNED BY fy_t4_2027.inventory_issue_items.id;


--
-- Name: inventory_issues; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.inventory_issues (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    issue_number character varying(30) NOT NULL,
    issue_date date NOT NULL,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: inventory_issues_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.inventory_issues_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_issues_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.inventory_issues_id_seq OWNED BY fy_t4_2027.inventory_issues.id;


--
-- Name: invoice_items; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.invoice_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_id integer NOT NULL,
    item_type character varying(50) NOT NULL,
    item_id integer,
    item_name character varying(120) NOT NULL,
    car_plate character varying(20) DEFAULT NULL::character varying,
    quantity numeric(12,3) DEFAULT 1.000 NOT NULL,
    unit_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    service_price numeric(12,2) DEFAULT NULL::numeric,
    total_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    product_used numeric(12,3) DEFAULT 0.000 NOT NULL,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: invoice_items_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.invoice_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoice_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.invoice_items_id_seq OWNED BY fy_t4_2027.invoice_items.id;


--
-- Name: invoices; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.invoices (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_number character varying(30) NOT NULL,
    customer_id integer NOT NULL,
    customer_car_id integer,
    employee_id integer,
    invoice_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    subtotal numeric(12,2) DEFAULT 0.00 NOT NULL,
    discount numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    cash_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    network_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    credit_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    status character varying(50) DEFAULT 'unpaid'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: invoices_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.invoices_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoices_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.invoices_id_seq OWNED BY fy_t4_2027.invoices.id;


--
-- Name: journal_entries; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.journal_entries (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    entry_date timestamp without time zone NOT NULL,
    reference_type character varying(50) DEFAULT NULL::character varying,
    reference_id integer,
    description text,
    total_debit numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_by integer,
    reversal_of_entry_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    period_id integer
);


--
-- Name: journal_entries_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.journal_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.journal_entries_id_seq OWNED BY fy_t4_2027.journal_entries.id;


--
-- Name: journal_entry_lines; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.journal_entry_lines (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    journal_entry_id integer NOT NULL,
    account_id integer NOT NULL,
    line_description character varying(255) DEFAULT NULL::character varying,
    debit numeric(12,2) DEFAULT 0.00 NOT NULL,
    credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    cost_center_id integer,
    branch_id integer
);


--
-- Name: journal_entry_lines_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.journal_entry_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_entry_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.journal_entry_lines_id_seq OWNED BY fy_t4_2027.journal_entry_lines.id;


--
-- Name: migrations; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.migrations (
    id bigint NOT NULL,
    migration_name character varying(255) NOT NULL,
    executed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    batch_number integer NOT NULL,
    checksum character varying(64) NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.migrations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.migrations_id_seq OWNED BY fy_t4_2027.migrations.id;


--
-- Name: payment_vouchers; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.payment_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    voucher_number character varying(30) NOT NULL,
    supplier_id integer NOT NULL,
    purchase_id integer NOT NULL,
    supplier_payment_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    voucher_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: payment_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.payment_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payment_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.payment_vouchers_id_seq OWNED BY fy_t4_2027.payment_vouchers.id;


--
-- Name: period_locks; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.period_locks (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    period_value integer NOT NULL,
    fiscal_year integer NOT NULL,
    is_locked boolean DEFAULT false NOT NULL,
    locked_by integer,
    locked_at timestamp without time zone,
    unlock_requested_by integer,
    unlock_requested_at timestamp without time zone,
    unlock_approved_by integer,
    unlock_approved_at timestamp without time zone,
    unlock_reason text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: period_locks_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.period_locks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: period_locks_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.period_locks_id_seq OWNED BY fy_t4_2027.period_locks.id;


--
-- Name: period_unlock_requests; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.period_unlock_requests (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    period_lock_id integer NOT NULL,
    requested_by integer NOT NULL,
    reason text NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone,
    approval_notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: period_unlock_requests_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.period_unlock_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: period_unlock_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.period_unlock_requests_id_seq OWNED BY fy_t4_2027.period_unlock_requests.id;


--
-- Name: platform_logs; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.platform_logs (
    id bigint NOT NULL,
    super_admin_id integer NOT NULL,
    action character varying(100) NOT NULL,
    target_type character varying(50),
    target_id integer,
    target_name character varying(150),
    description text,
    ip_address character varying(45),
    user_agent text,
    old_values jsonb,
    new_values jsonb,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_logs_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.platform_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.platform_logs_id_seq OWNED BY fy_t4_2027.platform_logs.id;


--
-- Name: platform_notifications; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.platform_notifications (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    type character varying(50) NOT NULL,
    title character varying(200) NOT NULL,
    message text,
    is_read smallint DEFAULT 0 NOT NULL,
    sent_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_notifications_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.platform_notifications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_notifications_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.platform_notifications_id_seq OWNED BY fy_t4_2027.platform_notifications.id;


--
-- Name: platform_tenants; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.platform_tenants (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    slug character varying(80) NOT NULL,
    email character varying(150),
    phone character varying(30),
    address text,
    package character varying(50) DEFAULT 'basic'::character varying NOT NULL,
    subscription_start date,
    subscription_end date,
    status character varying(30) DEFAULT 'active'::character varying NOT NULL,
    max_users integer DEFAULT 5 NOT NULL,
    max_storage_mb integer DEFAULT 1024 NOT NULL,
    allow_api_access smallint DEFAULT 0 NOT NULL,
    settings jsonb,
    created_by_super_admin integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: platform_tenants_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.platform_tenants_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_tenants_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.platform_tenants_id_seq OWNED BY fy_t4_2027.platform_tenants.id;


--
-- Name: post_closing_tasks; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.post_closing_tasks (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    task_key character varying(50) NOT NULL,
    task_label character varying(200) NOT NULL,
    is_required boolean DEFAULT true,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    completed_by integer,
    completed_at timestamp without time zone,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: post_closing_tasks_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.post_closing_tasks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: post_closing_tasks_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.post_closing_tasks_id_seq OWNED BY fy_t4_2027.post_closing_tasks.id;


--
-- Name: products; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.products (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    unit character varying(20) DEFAULT 'piece'::character varying NOT NULL,
    current_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    consumption_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    min_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    avg_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    selling_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    supplier_id integer,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: products_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.products_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: products_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.products_id_seq OWNED BY fy_t4_2027.products.id;


--
-- Name: purchase_items; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.purchase_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    purchase_id integer NOT NULL,
    product_id integer,
    item_name character varying(120) NOT NULL,
    quantity numeric(12,3) DEFAULT 1.000 NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    last_purchase_price numeric(12,2) DEFAULT NULL::numeric,
    notes text
);


--
-- Name: purchase_items_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.purchase_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchase_items_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.purchase_items_id_seq OWNED BY fy_t4_2027.purchase_items.id;


--
-- Name: purchases; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.purchases (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    purchase_number character varying(30) NOT NULL,
    paper_invoice_number character varying(80) DEFAULT NULL::character varying,
    paper_invoice_pdf character varying(255) DEFAULT NULL::character varying,
    supplier_id integer,
    purchase_date date NOT NULL,
    received_date date,
    total_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    cash_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    network_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: purchases_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.purchases_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchases_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.purchases_id_seq OWNED BY fy_t4_2027.purchases.id;


--
-- Name: receipt_vouchers; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.receipt_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    receipt_number character varying(30) NOT NULL,
    customer_id integer NOT NULL,
    invoice_id integer,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    receipt_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: receipt_vouchers_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.receipt_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: receipt_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.receipt_vouchers_id_seq OWNED BY fy_t4_2027.receipt_vouchers.id;


--
-- Name: remember_me_tokens; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.remember_me_tokens (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id bigint NOT NULL,
    selector character varying(32) NOT NULL,
    token_hash character varying(255) NOT NULL,
    expires_at timestamp without time zone NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    last_used_at timestamp without time zone,
    user_agent text,
    ip_address character varying(45)
);


--
-- Name: remember_me_tokens_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.remember_me_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: remember_me_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.remember_me_tokens_id_seq OWNED BY fy_t4_2027.remember_me_tokens.id;


--
-- Name: services; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.services (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    department_id integer,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    price numeric(12,2) DEFAULT 0.00 NOT NULL,
    is_fixed_price smallint DEFAULT 1 NOT NULL,
    duration_minutes integer DEFAULT 60 NOT NULL,
    commission_percentage numeric(5,2) DEFAULT 0.00 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: services_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.services_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: services_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.services_id_seq OWNED BY fy_t4_2027.services.id;


--
-- Name: stock_movements; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.stock_movements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    product_id integer NOT NULL,
    movement_type character varying(50) NOT NULL,
    quantity numeric(12,3) NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    reference_type character varying(50) DEFAULT NULL::character varying,
    reference_id integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: stock_movements_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.stock_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.stock_movements_id_seq OWNED BY fy_t4_2027.stock_movements.id;


--
-- Name: super_admins; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.super_admins (
    id bigint NOT NULL,
    username character varying(50) NOT NULL,
    email character varying(150) NOT NULL,
    password_hash character varying(255) NOT NULL,
    full_name character varying(150) NOT NULL,
    role character varying(50) DEFAULT 'super_admin'::character varying NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    last_login_at timestamp without time zone,
    last_login_ip character varying(45),
    password_changed_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: super_admins_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.super_admins_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: super_admins_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.super_admins_id_seq OWNED BY fy_t4_2027.super_admins.id;


--
-- Name: supplier_payments; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.supplier_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    payment_number character varying(30) NOT NULL,
    supplier_id integer NOT NULL,
    purchase_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: supplier_payments_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.supplier_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: supplier_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.supplier_payments_id_seq OWNED BY fy_t4_2027.supplier_payments.id;


--
-- Name: suppliers; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.suppliers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    contact_person character varying(120) DEFAULT NULL::character varying,
    phone character varying(20) DEFAULT NULL::character varying,
    email character varying(100) DEFAULT NULL::character varying,
    address text,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: suppliers_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.suppliers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: suppliers_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.suppliers_id_seq OWNED BY fy_t4_2027.suppliers.id;


--
-- Name: system_backups; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.system_backups (
    id bigint NOT NULL,
    tenant_id integer,
    backup_name character varying(255) NOT NULL,
    backup_type character varying(16) DEFAULT 'manual'::character varying NOT NULL,
    file_path character varying(255) NOT NULL,
    file_size bigint DEFAULT 0 NOT NULL,
    checksum_sha1 character(40) DEFAULT NULL::bpchar,
    includes_uploads smallint DEFAULT 1 NOT NULL,
    status character varying(30) DEFAULT 'ready'::character varying NOT NULL,
    notes character varying(255) DEFAULT NULL::character varying,
    created_by integer,
    restored_by integer,
    restored_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: system_backups_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.system_backups_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: system_backups_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.system_backups_id_seq OWNED BY fy_t4_2027.system_backups.id;


--
-- Name: tenant_fiscal_schemas; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.tenant_fiscal_schemas (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    fiscal_year integer NOT NULL,
    schema_name character varying(80) NOT NULL,
    source_schema character varying(80) DEFAULT 'public'::character varying NOT NULL,
    status character varying(20) DEFAULT 'ready'::character varying NOT NULL,
    is_active boolean DEFAULT false NOT NULL,
    closing_batch_id bigint,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    activated_at timestamp without time zone,
    CONSTRAINT chk_tenant_fiscal_schemas_status CHECK (((status)::text = ANY ((ARRAY['ready'::character varying, 'archived'::character varying, 'failed'::character varying])::text[])))
);


--
-- Name: tenant_fiscal_schemas_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.tenant_fiscal_schemas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenant_fiscal_schemas_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.tenant_fiscal_schemas_id_seq OWNED BY fy_t4_2027.tenant_fiscal_schemas.id;


--
-- Name: tenants; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.tenants (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    slug character varying(120) NOT NULL,
    status character varying(50) DEFAULT 'active'::character varying NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: tenants_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.tenants_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenants_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.tenants_id_seq OWNED BY fy_t4_2027.tenants.id;


--
-- Name: user_account_audit; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.user_account_audit (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    target_user_id integer NOT NULL,
    changed_by_user_id integer NOT NULL,
    action_type character varying(50) NOT NULL,
    old_value text,
    new_value text,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: user_account_audit_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.user_account_audit_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_account_audit_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.user_account_audit_id_seq OWNED BY fy_t4_2027.user_account_audit.id;


--
-- Name: user_permission_audit; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.user_permission_audit (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    target_user_id integer NOT NULL,
    changed_by_user_id integer NOT NULL,
    changed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    allowed_modules_json text,
    notes text
);


--
-- Name: user_permission_audit_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.user_permission_audit_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_permission_audit_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.user_permission_audit_id_seq OWNED BY fy_t4_2027.user_permission_audit.id;


--
-- Name: user_permissions; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.user_permissions (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id integer NOT NULL,
    module_key character varying(50) NOT NULL,
    is_allowed smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: user_permissions_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.user_permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.user_permissions_id_seq OWNED BY fy_t4_2027.user_permissions.id;


--
-- Name: users; Type: TABLE; Schema: fy_t4_2027; Owner: -
--

CREATE TABLE fy_t4_2027.users (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    username character varying(50) NOT NULL,
    password character varying(255) NOT NULL,
    full_name character varying(100) NOT NULL,
    email character varying(100) DEFAULT NULL::character varying,
    employee_id integer,
    role character varying(50) DEFAULT 'employee'::character varying NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    permissions jsonb
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: fy_t4_2027; Owner: -
--

CREATE SEQUENCE fy_t4_2027.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: fy_t4_2027; Owner: -
--

ALTER SEQUENCE fy_t4_2027.users_id_seq OWNED BY fy_t4_2027.users.id;


--
-- Name: accounting_periods; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.accounting_periods (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    fiscal_year integer NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    period_value integer DEFAULT 1 NOT NULL,
    period_name character varying(100) NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    status character varying(20) DEFAULT 'open'::character varying NOT NULL,
    closed_at timestamp without time zone,
    closed_by integer,
    lock_reason text,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: accounting_periods_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.accounting_periods_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounting_periods_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.accounting_periods_id_seq OWNED BY public.accounting_periods.id;


--
-- Name: accounts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.accounts (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    account_code character varying(20) NOT NULL,
    account_name character varying(120) NOT NULL,
    account_type character varying(50) NOT NULL,
    is_system smallint DEFAULT 1 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: accounts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.accounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.accounts_id_seq OWNED BY public.accounts.id;


--
-- Name: activity_log; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.activity_log (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id integer NOT NULL,
    action character varying(100) NOT NULL,
    description text,
    ip_address character varying(45) DEFAULT NULL::character varying,
    user_agent text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    request_id character varying(64),
    module character varying(120),
    entity_type character varying(120),
    entity_id bigint,
    reason text,
    before_data jsonb,
    after_data jsonb,
    related_entity_type character varying(120),
    related_entity_id bigint,
    reversal_reason text
);


--
-- Name: activity_log_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.activity_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: activity_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.activity_log_id_seq OWNED BY public.activity_log.id;


--
-- Name: annual_closing_approvals; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.annual_closing_approvals (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    approver_type character varying(20) DEFAULT 'super_admin'::character varying NOT NULL,
    approved_by integer,
    super_admin_id integer,
    approved_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    approval_notes text,
    signature_hash character varying(64),
    ip_address character varying(45),
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_approvals_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.annual_closing_approvals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_approvals_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.annual_closing_approvals_id_seq OWNED BY public.annual_closing_approvals.id;


--
-- Name: annual_closing_batches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.annual_closing_batches (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    batch_uuid uuid DEFAULT gen_random_uuid() NOT NULL,
    fiscal_year integer NOT NULL,
    status character varying(20) DEFAULT 'draft'::character varying NOT NULL,
    executed_by integer,
    executed_at timestamp without time zone,
    dry_run_result jsonb,
    final_result jsonb,
    rollback_reason text,
    rollback_requested_by integer,
    rollback_approved_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone
);


--
-- Name: annual_closing_batches_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.annual_closing_batches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_batches_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.annual_closing_batches_id_seq OWNED BY public.annual_closing_batches.id;


--
-- Name: annual_closing_entries; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.annual_closing_entries (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    journal_entry_id integer,
    account_id integer NOT NULL,
    account_code character varying(20) NOT NULL,
    debit_amount numeric(15,2) DEFAULT 0.00 NOT NULL,
    credit_amount numeric(15,2) DEFAULT 0.00 NOT NULL,
    description text,
    is_reversed boolean DEFAULT false NOT NULL,
    reversed_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_entries_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.annual_closing_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.annual_closing_entries_id_seq OWNED BY public.annual_closing_entries.id;


--
-- Name: annual_closing_sample_reviews; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.annual_closing_sample_reviews (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    entry_line_id integer NOT NULL,
    account_code character varying(20),
    account_name character varying(200),
    debit numeric(15,2),
    credit numeric(15,2),
    entry_date date,
    review_status character varying(20) DEFAULT 'pending'::character varying,
    reviewed_by integer,
    reviewed_at timestamp without time zone,
    is_passed boolean,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_sample_reviews_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.annual_closing_sample_reviews_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_sample_reviews_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.annual_closing_sample_reviews_id_seq OWNED BY public.annual_closing_sample_reviews.id;


--
-- Name: annual_closing_steps; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.annual_closing_steps (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    step_name character varying(100) NOT NULL,
    step_order integer NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    error_message text,
    execution_time_ms integer,
    executed_at timestamp without time zone,
    details jsonb,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: annual_closing_steps_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.annual_closing_steps_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: annual_closing_steps_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.annual_closing_steps_id_seq OWNED BY public.annual_closing_steps.id;


--
-- Name: cash_network_transfers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cash_network_transfers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    transfer_number character varying(30) NOT NULL,
    transfer_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    received_by_name character varying(120) NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: cash_network_transfers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cash_network_transfers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cash_network_transfers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cash_network_transfers_id_seq OWNED BY public.cash_network_transfers.id;


--
-- Name: customer_cars; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.customer_cars (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    customer_id integer NOT NULL,
    plate_number character varying(20) NOT NULL,
    car_name character varying(80) DEFAULT NULL::character varying,
    car_type character varying(80) NOT NULL,
    car_model character varying(80) DEFAULT NULL::character varying,
    car_color character varying(30) DEFAULT NULL::character varying,
    year character varying(10) DEFAULT NULL::character varying,
    vin character varying(50) DEFAULT NULL::character varying,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customer_cars_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.customer_cars_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_cars_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.customer_cars_id_seq OWNED BY public.customer_cars.id;


--
-- Name: customer_payments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.customer_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_id integer NOT NULL,
    customer_id integer NOT NULL,
    general_receipt_voucher_id integer,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.customers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    phone character varying(20) NOT NULL,
    alt_phone character varying(20) DEFAULT NULL::character varying,
    customer_type character varying(50) DEFAULT 'regular'::character varying NOT NULL,
    address text,
    notes text,
    total_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: invoices; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.invoices (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_number character varying(30) NOT NULL,
    customer_id integer NOT NULL,
    customer_car_id integer,
    employee_id integer,
    invoice_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    subtotal numeric(12,2) DEFAULT 0.00 NOT NULL,
    discount numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    cash_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    network_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    credit_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    status character varying(50) DEFAULT 'unpaid'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: customer_payment_tracking; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.customer_payment_tracking AS
 SELECT c.tenant_id,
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
    COALESCE(sum(cp.amount), (0)::numeric) AS total_payments,
    (i.total_amount - COALESCE(sum(cp.amount), (0)::numeric)) AS actual_remaining
   FROM (((public.customers c
     LEFT JOIN public.customer_cars cc ON (((cc.customer_id = c.id) AND (cc.tenant_id = c.tenant_id) AND (cc.is_active = 1))))
     LEFT JOIN public.invoices i ON (((i.customer_id = c.id) AND (i.tenant_id = c.tenant_id))))
     LEFT JOIN public.customer_payments cp ON (((cp.invoice_id = i.id) AND (cp.tenant_id = c.tenant_id))))
  WHERE ((c.is_active = 1) AND (i.id IS NOT NULL))
  GROUP BY c.tenant_id, c.id, c.name, c.phone, cc.plate_number, cc.car_name, cc.car_type, i.id, i.invoice_number, i.invoice_date, i.total_amount, i.cash_paid, i.network_paid, i.credit_amount, i.remaining_credit, i.status;


--
-- Name: customer_payments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.customer_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.customer_payments_id_seq OWNED BY public.customer_payments.id;


--
-- Name: customer_reports; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.customer_reports AS
 SELECT c.tenant_id,
    c.id AS customer_id,
    c.name AS customer_name,
    c.phone AS customer_phone,
    c.customer_type,
    cc.id AS car_id,
    cc.plate_number,
    cc.car_name,
    cc.car_type,
    cc.car_model,
    COALESCE(sum(i.total_amount), (0)::numeric) AS total_spent,
    COALESCE(sum(i.remaining_credit), (0)::numeric) AS total_credit,
    count(DISTINCT i.id) AS total_invoices,
    max(i.invoice_date) AS last_visit
   FROM ((public.customers c
     LEFT JOIN public.customer_cars cc ON (((cc.customer_id = c.id) AND (cc.tenant_id = c.tenant_id) AND (cc.is_active = 1))))
     LEFT JOIN public.invoices i ON (((i.customer_id = c.id) AND (i.tenant_id = c.tenant_id))))
  WHERE (c.is_active = 1)
  GROUP BY c.tenant_id, c.id, c.name, c.phone, c.customer_type, cc.id, cc.plate_number, cc.car_name, cc.car_type, cc.car_model;


--
-- Name: customers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.customers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.customers_id_seq OWNED BY public.customers.id;


--
-- Name: departments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.departments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: departments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.departments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: departments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.departments_id_seq OWNED BY public.departments.id;


--
-- Name: depreciation_entries; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.depreciation_entries (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_id integer NOT NULL,
    entry_month character(7) NOT NULL,
    depreciation_amount numeric(14,2) DEFAULT 0.00 NOT NULL,
    accumulated_depreciation numeric(14,2) DEFAULT 0.00 NOT NULL,
    net_book_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    journal_entry_id integer,
    is_posted smallint DEFAULT 0 NOT NULL,
    posted_at timestamp without time zone,
    posted_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: depreciation_entries_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.depreciation_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: depreciation_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.depreciation_entries_id_seq OWNED BY public.depreciation_entries.id;


--
-- Name: employee_advances; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_advances (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    advance_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    advance_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    settled_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_advances_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_advances_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_advances_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_advances_id_seq OWNED BY public.employee_advances.id;


--
-- Name: employee_commissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_commissions (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    employee_id integer NOT NULL,
    invoice_id integer NOT NULL,
    commission_date date NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    status character varying(50) DEFAULT 'pending'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_commissions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_commissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_commissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_commissions_id_seq OWNED BY public.employee_commissions.id;


--
-- Name: employee_penalties; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_penalties (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    penalty_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    penalty_date date NOT NULL,
    penalty_type character varying(50) DEFAULT 'other'::character varying NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    settled_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    reason text NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_penalties_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_penalties_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_penalties_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_penalties_id_seq OWNED BY public.employee_penalties.id;


--
-- Name: employee_salary_advance_settlements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_salary_advance_settlements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    salary_payment_id integer NOT NULL,
    advance_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_advance_settlements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_salary_advance_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_advance_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_salary_advance_settlements_id_seq OWNED BY public.employee_salary_advance_settlements.id;


--
-- Name: employee_salary_payments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_salary_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    payroll_number character varying(30) NOT NULL,
    employee_id integer NOT NULL,
    payroll_month character(7) NOT NULL,
    period_start date NOT NULL,
    period_end date NOT NULL,
    base_salary_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    commission_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    gross_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    manual_adjustment_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    advances_deducted numeric(12,2) DEFAULT 0.00 NOT NULL,
    net_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    actual_paid_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    expense_id integer,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_payments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_salary_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_salary_payments_id_seq OWNED BY public.employee_salary_payments.id;


--
-- Name: employee_salary_penalty_settlements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_salary_penalty_settlements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    salary_payment_id integer NOT NULL,
    penalty_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employee_salary_penalty_settlements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_salary_penalty_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_salary_penalty_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_salary_penalty_settlements_id_seq OWNED BY public.employee_salary_penalty_settlements.id;


--
-- Name: employees; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employees (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    national_id character varying(30) DEFAULT NULL::character varying,
    phone character varying(20) NOT NULL,
    email character varying(100) DEFAULT NULL::character varying,
    salary_type character varying(50) DEFAULT 'fixed'::character varying NOT NULL,
    base_salary numeric(12,2) DEFAULT 0.00 NOT NULL,
    commission_percentage numeric(5,2) DEFAULT 0.00 NOT NULL,
    hire_date date,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: employees_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employees_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employees_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employees_id_seq OWNED BY public.employees.id;


--
-- Name: expense_categories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.expense_categories (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: expense_categories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.expense_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: expense_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.expense_categories_id_seq OWNED BY public.expense_categories.id;


--
-- Name: expenses; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.expenses (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    category_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    expense_date date NOT NULL,
    description text,
    reference_number character varying(50) DEFAULT NULL::character varying,
    paid_by integer NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: expenses_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.expenses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: expenses_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.expenses_id_seq OWNED BY public.expenses.id;


--
-- Name: fiscal_year_summary; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fiscal_year_summary (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    fiscal_year integer NOT NULL,
    batch_id bigint,
    status character varying(20) DEFAULT 'completed'::character varying NOT NULL,
    total_revenue numeric(15,2) DEFAULT 0.00 NOT NULL,
    total_expenses numeric(15,2) DEFAULT 0.00 NOT NULL,
    net_profit numeric(15,2) DEFAULT 0.00 NOT NULL,
    total_assets numeric(15,2) DEFAULT 0.00 NOT NULL,
    total_liabilities numeric(15,2) DEFAULT 0.00 NOT NULL,
    total_equity numeric(15,2) DEFAULT 0.00 NOT NULL,
    opening_total_debit numeric(15,2) DEFAULT 0.00 NOT NULL,
    opening_total_credit numeric(15,2) DEFAULT 0.00 NOT NULL,
    journal_total_debit numeric(15,2) DEFAULT 0.00 NOT NULL,
    journal_total_credit numeric(15,2) DEFAULT 0.00 NOT NULL,
    revenue_accounts_count integer DEFAULT 0 NOT NULL,
    expense_accounts_count integer DEFAULT 0 NOT NULL,
    balance_sheet_accounts_count integer DEFAULT 0 NOT NULL,
    journal_entries_count integer DEFAULT 0 NOT NULL,
    cash_balance numeric(15,2) DEFAULT 0.00 NOT NULL,
    customers_receivable numeric(15,2) DEFAULT 0.00 NOT NULL,
    suppliers_payable numeric(15,2) DEFAULT 0.00 NOT NULL,
    schema_name character varying(80),
    pdf_report_path character varying(500),
    closed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    closed_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fiscal_year_summary_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.fiscal_year_summary_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fiscal_year_summary_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.fiscal_year_summary_id_seq OWNED BY public.fiscal_year_summary.id;


--
-- Name: fixed_asset_categories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fixed_asset_categories (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(100) NOT NULL,
    name_en character varying(100),
    useful_life_months integer DEFAULT 60 NOT NULL,
    depreciation_method character varying(20) DEFAULT 'straight_line'::character varying NOT NULL,
    depreciation_rate numeric(5,2) DEFAULT NULL::numeric,
    account_code character varying(20) NOT NULL,
    accumulated_depreciation_account_code character varying(20) CONSTRAINT fixed_asset_categories_accumulated_depreciation_accoun_not_null NOT NULL,
    depreciation_expense_account_code character varying(20) CONSTRAINT fixed_asset_categories_depreciation_expense_account_co_not_null NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_asset_categories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.fixed_asset_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_asset_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.fixed_asset_categories_id_seq OWNED BY public.fixed_asset_categories.id;


--
-- Name: fixed_asset_movements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fixed_asset_movements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_id integer NOT NULL,
    movement_type character varying(50) NOT NULL,
    movement_date date NOT NULL,
    amount numeric(14,2) DEFAULT 0.00 NOT NULL,
    accumulated_depreciation_change numeric(14,2) DEFAULT 0.00,
    reason text,
    reference_number character varying(50),
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_asset_movements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.fixed_asset_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_asset_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.fixed_asset_movements_id_seq OWNED BY public.fixed_asset_movements.id;


--
-- Name: fixed_assets; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fixed_assets (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    asset_code character varying(50) NOT NULL,
    asset_name character varying(150) NOT NULL,
    asset_type character varying(50) NOT NULL,
    category_id integer,
    serial_number character varying(100),
    manufacturer character varying(100),
    model character varying(100),
    purchase_date date NOT NULL,
    purchase_cost numeric(14,2) DEFAULT 0.00 NOT NULL,
    salvage_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    useful_life_months integer DEFAULT 60 NOT NULL,
    depreciation_method character varying(20) DEFAULT 'straight_line'::character varying NOT NULL,
    depreciation_rate numeric(5,2) DEFAULT NULL::numeric,
    accumulated_depreciation numeric(14,2) DEFAULT 0.00 NOT NULL,
    net_book_value numeric(14,2) DEFAULT 0.00 NOT NULL,
    location character varying(100),
    custodian_id integer,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    disposed smallint DEFAULT 0 NOT NULL,
    disposed_date date,
    disposal_reason text,
    disposal_proceeds numeric(14,2) DEFAULT 0.00,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fixed_assets_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.fixed_assets_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fixed_assets_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.fixed_assets_id_seq OWNED BY public.fixed_assets.id;


--
-- Name: general_payment_vouchers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.general_payment_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    voucher_number character varying(30) NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    account_id integer NOT NULL,
    paid_to_name character varying(120) NOT NULL,
    reference_number character varying(80) DEFAULT NULL::character varying,
    notes text,
    journal_entry_id integer,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: general_payment_vouchers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.general_payment_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: general_payment_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.general_payment_vouchers_id_seq OWNED BY public.general_payment_vouchers.id;


--
-- Name: general_receipt_vouchers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.general_receipt_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    receipt_number character varying(30) NOT NULL,
    receipt_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    account_id integer NOT NULL,
    received_from_name character varying(120) NOT NULL,
    reference_number character varying(80) DEFAULT NULL::character varying,
    notes text,
    journal_entry_id integer,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: general_receipt_vouchers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.general_receipt_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: general_receipt_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.general_receipt_vouchers_id_seq OWNED BY public.general_receipt_vouchers.id;


--
-- Name: impersonation_log; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.impersonation_log (
    id bigint NOT NULL,
    super_admin_id integer NOT NULL,
    tenant_id integer,
    user_id integer,
    action character varying(50) NOT NULL,
    ip_address character varying(45),
    user_agent text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: impersonation_log_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.impersonation_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: impersonation_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.impersonation_log_id_seq OWNED BY public.impersonation_log.id;


--
-- Name: institution_settings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.institution_settings (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    shop_name_ar character varying(150) DEFAULT ''::character varying NOT NULL,
    shop_name_en character varying(150) DEFAULT ''::character varying NOT NULL,
    address_ar text,
    address_en text,
    logo_path character varying(255) DEFAULT NULL::character varying,
    phone character varying(30) DEFAULT NULL::character varying,
    email character varying(150) DEFAULT NULL::character varying,
    commercial_register character varying(80) DEFAULT NULL::character varying,
    tax_number character varying(80) DEFAULT NULL::character varying,
    backup_schedule_enabled smallint DEFAULT 0 NOT NULL,
    backup_frequency character varying(16) DEFAULT 'daily'::character varying NOT NULL,
    backup_time character(5) DEFAULT '02:00'::bpchar NOT NULL,
    backup_day_of_week smallint DEFAULT 6 NOT NULL,
    backup_day_of_month smallint DEFAULT 1 NOT NULL,
    backup_include_uploads smallint DEFAULT 1 NOT NULL,
    backup_retention_count integer DEFAULT 10 NOT NULL,
    backup_alert_enabled smallint DEFAULT 1 NOT NULL,
    backup_alert_hours integer DEFAULT 30 NOT NULL,
    last_backup_at timestamp without time zone,
    last_backup_status character varying(30) DEFAULT NULL::character varying,
    last_backup_message character varying(255) DEFAULT NULL::character varying,
    updated_by integer,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    fiscal_year_start_month integer DEFAULT 1 NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    accounting_period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    allow_open_periods smallint DEFAULT 0 NOT NULL,
    require_period_closure smallint DEFAULT 1 NOT NULL,
    require_employee_for_invoice smallint DEFAULT 0 NOT NULL,
    currency_code character varying(3) DEFAULT 'SAR'::character varying NOT NULL,
    currency_symbol character varying(10) DEFAULT 'ر.س'::character varying NOT NULL,
    developer_phone character varying(30),
    developer_email character varying(150),
    CONSTRAINT chk_accounting_period_type CHECK (((accounting_period_type)::text = ANY ((ARRAY['monthly'::character varying, 'quarterly'::character varying, 'semi_annually'::character varying, 'annually'::character varying])::text[]))),
    CONSTRAINT chk_fiscal_year_start_month CHECK (((fiscal_year_start_month >= 1) AND (fiscal_year_start_month <= 12))),
    CONSTRAINT chk_institution_settings_backup_frequency CHECK (((backup_frequency)::text = ANY ((ARRAY['daily'::character varying, 'weekly'::character varying, 'monthly'::character varying])::text[])))
);


--
-- Name: institution_settings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.institution_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: institution_settings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.institution_settings_id_seq OWNED BY public.institution_settings.id;


--
-- Name: inventory_issue_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inventory_issue_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    issue_id integer NOT NULL,
    product_id integer NOT NULL,
    quantity numeric(12,3) DEFAULT 0.000 NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    notes text
);


--
-- Name: inventory_issue_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inventory_issue_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_issue_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inventory_issue_items_id_seq OWNED BY public.inventory_issue_items.id;


--
-- Name: inventory_issues; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inventory_issues (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    issue_number character varying(30) NOT NULL,
    issue_date date NOT NULL,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: inventory_issues_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inventory_issues_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_issues_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inventory_issues_id_seq OWNED BY public.inventory_issues.id;


--
-- Name: invoice_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.invoice_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    invoice_id integer NOT NULL,
    item_type character varying(50) NOT NULL,
    item_id integer,
    item_name character varying(120) NOT NULL,
    car_plate character varying(20) DEFAULT NULL::character varying,
    quantity numeric(12,3) DEFAULT 1.000 NOT NULL,
    unit_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    service_price numeric(12,2) DEFAULT NULL::numeric,
    total_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    product_used numeric(12,3) DEFAULT 0.000 NOT NULL,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: invoice_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.invoice_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoice_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.invoice_items_id_seq OWNED BY public.invoice_items.id;


--
-- Name: invoices_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.invoices_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoices_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.invoices_id_seq OWNED BY public.invoices.id;


--
-- Name: journal_entries; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.journal_entries (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    entry_date timestamp without time zone NOT NULL,
    reference_type character varying(50) DEFAULT NULL::character varying,
    reference_id integer,
    description text,
    total_debit numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    created_by integer,
    reversal_of_entry_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    period_id integer
);


--
-- Name: journal_entries_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.journal_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.journal_entries_id_seq OWNED BY public.journal_entries.id;


--
-- Name: journal_entry_lines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.journal_entry_lines (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    journal_entry_id integer NOT NULL,
    account_id integer NOT NULL,
    line_description character varying(255) DEFAULT NULL::character varying,
    debit numeric(12,2) DEFAULT 0.00 NOT NULL,
    credit numeric(12,2) DEFAULT 0.00 NOT NULL,
    cost_center_id integer,
    branch_id integer
);


--
-- Name: journal_entry_lines_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.journal_entry_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_entry_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.journal_entry_lines_id_seq OWNED BY public.journal_entry_lines.id;


--
-- Name: migration_tracker; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migration_tracker (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    migration_name character varying(200) NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    executed_by integer,
    error_message text,
    executed_at timestamp without time zone,
    rollback_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: migration_tracker_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migration_tracker_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migration_tracker_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migration_tracker_id_seq OWNED BY public.migration_tracker.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id bigint NOT NULL,
    migration_name character varying(255) NOT NULL,
    executed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    batch_number integer NOT NULL,
    checksum character varying(64) NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: payment_vouchers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payment_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    voucher_number character varying(30) NOT NULL,
    supplier_id integer NOT NULL,
    purchase_id integer NOT NULL,
    supplier_payment_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    voucher_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: payment_vouchers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payment_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payment_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payment_vouchers_id_seq OWNED BY public.payment_vouchers.id;


--
-- Name: period_locks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.period_locks (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    period_type character varying(20) DEFAULT 'monthly'::character varying NOT NULL,
    period_value integer NOT NULL,
    fiscal_year integer NOT NULL,
    is_locked boolean DEFAULT false NOT NULL,
    locked_by integer,
    locked_at timestamp without time zone,
    unlock_requested_by integer,
    unlock_requested_at timestamp without time zone,
    unlock_approved_by integer,
    unlock_approved_at timestamp without time zone,
    unlock_reason text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: period_locks_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.period_locks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: period_locks_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.period_locks_id_seq OWNED BY public.period_locks.id;


--
-- Name: period_unlock_requests; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.period_unlock_requests (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    period_lock_id integer NOT NULL,
    requested_by integer NOT NULL,
    reason text NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone,
    approval_notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: period_unlock_requests_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.period_unlock_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: period_unlock_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.period_unlock_requests_id_seq OWNED BY public.period_unlock_requests.id;


--
-- Name: platform_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.platform_logs (
    id bigint NOT NULL,
    super_admin_id integer NOT NULL,
    action character varying(100) NOT NULL,
    target_type character varying(50),
    target_id integer,
    target_name character varying(150),
    description text,
    ip_address character varying(45),
    user_agent text,
    old_values jsonb,
    new_values jsonb,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    severity character varying(20) DEFAULT 'info'::character varying NOT NULL,
    module character varying(100)
);


--
-- Name: platform_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.platform_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.platform_logs_id_seq OWNED BY public.platform_logs.id;


--
-- Name: platform_notifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.platform_notifications (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    type character varying(50) NOT NULL,
    title character varying(200) NOT NULL,
    message text,
    is_read smallint DEFAULT 0 NOT NULL,
    sent_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    created_by integer,
    notification_type character varying(50) DEFAULT 'info'::character varying NOT NULL,
    action_url character varying(255),
    expires_at timestamp without time zone
);


--
-- Name: platform_notifications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.platform_notifications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_notifications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.platform_notifications_id_seq OWNED BY public.platform_notifications.id;


--
-- Name: platform_tenants; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.platform_tenants (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    slug character varying(80) NOT NULL,
    email character varying(150),
    phone character varying(30),
    address text,
    package character varying(50) DEFAULT 'basic'::character varying NOT NULL,
    subscription_start date,
    subscription_end date,
    status character varying(30) DEFAULT 'active'::character varying NOT NULL,
    max_users integer DEFAULT 5 NOT NULL,
    max_storage_mb integer DEFAULT 1024 NOT NULL,
    allow_api_access smallint DEFAULT 0 NOT NULL,
    settings jsonb,
    created_by_super_admin integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    domain character varying(255),
    schema_name character varying(100),
    notes text,
    api_key character varying(255),
    last_active_at timestamp without time zone,
    data_size_bytes bigint DEFAULT 0 NOT NULL
);


--
-- Name: platform_tenants_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.platform_tenants_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: platform_tenants_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.platform_tenants_id_seq OWNED BY public.platform_tenants.id;


--
-- Name: post_closing_tasks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.post_closing_tasks (
    id bigint NOT NULL,
    batch_id integer NOT NULL,
    task_key character varying(50) NOT NULL,
    task_label character varying(200) NOT NULL,
    is_required boolean DEFAULT true,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    completed_by integer,
    completed_at timestamp without time zone,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: post_closing_tasks_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.post_closing_tasks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: post_closing_tasks_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.post_closing_tasks_id_seq OWNED BY public.post_closing_tasks.id;


--
-- Name: products; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.products (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    unit character varying(20) DEFAULT 'piece'::character varying NOT NULL,
    current_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    consumption_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    min_stock numeric(12,3) DEFAULT 0.000 NOT NULL,
    avg_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    selling_price numeric(12,2) DEFAULT 0.00 NOT NULL,
    supplier_id integer,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: products_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.products_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: products_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.products_id_seq OWNED BY public.products.id;


--
-- Name: purchase_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.purchase_items (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    purchase_id integer NOT NULL,
    product_id integer,
    item_name character varying(120) NOT NULL,
    quantity numeric(12,3) DEFAULT 1.000 NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    total_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    last_purchase_price numeric(12,2) DEFAULT NULL::numeric,
    notes text
);


--
-- Name: purchase_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.purchase_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchase_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.purchase_items_id_seq OWNED BY public.purchase_items.id;


--
-- Name: purchases; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.purchases (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    purchase_number character varying(30) NOT NULL,
    paper_invoice_number character varying(80) DEFAULT NULL::character varying,
    paper_invoice_pdf character varying(255) DEFAULT NULL::character varying,
    supplier_id integer,
    purchase_date date NOT NULL,
    received_date date,
    total_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    cash_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    network_paid numeric(12,2) DEFAULT 0.00 NOT NULL,
    remaining_amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: purchases_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.purchases_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchases_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.purchases_id_seq OWNED BY public.purchases.id;


--
-- Name: receipt_vouchers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.receipt_vouchers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    receipt_number character varying(30) NOT NULL,
    customer_id integer NOT NULL,
    invoice_id integer,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    receipt_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    received_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: receipt_vouchers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.receipt_vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: receipt_vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.receipt_vouchers_id_seq OWNED BY public.receipt_vouchers.id;


--
-- Name: remember_me_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.remember_me_tokens (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id bigint NOT NULL,
    selector character varying(32) NOT NULL,
    token_hash character varying(255) NOT NULL,
    expires_at timestamp without time zone NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    last_used_at timestamp without time zone,
    user_agent text,
    ip_address character varying(45)
);


--
-- Name: remember_me_tokens_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.remember_me_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: remember_me_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.remember_me_tokens_id_seq OWNED BY public.remember_me_tokens.id;


--
-- Name: schema_snapshots; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.schema_snapshots (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    schema_name character varying(100) NOT NULL,
    table_count integer DEFAULT 0 NOT NULL,
    record_count bigint DEFAULT 0 NOT NULL,
    size_bytes bigint DEFAULT 0 NOT NULL,
    snapshot_date date DEFAULT CURRENT_DATE NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: schema_snapshots_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.schema_snapshots_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: schema_snapshots_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.schema_snapshots_id_seq OWNED BY public.schema_snapshots.id;


--
-- Name: security_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.security_events (
    id bigint NOT NULL,
    event_type character varying(50) NOT NULL,
    tenant_id integer,
    ip_address character varying(45) NOT NULL,
    username character varying(100),
    user_agent text,
    severity character varying(20) DEFAULT 'info'::character varying NOT NULL,
    description text,
    geo_location character varying(100),
    is_resolved smallint DEFAULT 0 NOT NULL,
    resolved_by integer,
    resolved_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: security_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.security_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: security_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.security_events_id_seq OWNED BY public.security_events.id;


--
-- Name: services; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.services (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    department_id integer,
    name character varying(120) NOT NULL,
    name_en character varying(120) DEFAULT NULL::character varying,
    description text,
    price numeric(12,2) DEFAULT 0.00 NOT NULL,
    is_fixed_price smallint DEFAULT 1 NOT NULL,
    duration_minutes integer DEFAULT 60 NOT NULL,
    commission_percentage numeric(5,2) DEFAULT 0.00 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: services_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.services_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: services_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.services_id_seq OWNED BY public.services.id;


--
-- Name: stock_movements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stock_movements (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    product_id integer NOT NULL,
    movement_type character varying(50) NOT NULL,
    quantity numeric(12,3) NOT NULL,
    unit_cost numeric(12,2) DEFAULT 0.00 NOT NULL,
    reference_type character varying(50) DEFAULT NULL::character varying,
    reference_id integer,
    notes text,
    created_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: stock_movements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.stock_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.stock_movements_id_seq OWNED BY public.stock_movements.id;


--
-- Name: super_admin_sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.super_admin_sessions (
    id bigint NOT NULL,
    tenant_id integer,
    user_id integer NOT NULL,
    username character varying(100) NOT NULL,
    session_token character varying(255) NOT NULL,
    ip_address character varying(45),
    user_agent text,
    login_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    last_activity_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    is_forced_logout smallint DEFAULT 0 NOT NULL,
    forced_logout_at timestamp without time zone,
    forced_by integer
);


--
-- Name: super_admin_sessions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.super_admin_sessions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: super_admin_sessions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.super_admin_sessions_id_seq OWNED BY public.super_admin_sessions.id;


--
-- Name: super_admins; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.super_admins (
    id bigint NOT NULL,
    username character varying(50) NOT NULL,
    email character varying(150) NOT NULL,
    password_hash character varying(255) NOT NULL,
    full_name character varying(150) NOT NULL,
    role character varying(50) DEFAULT 'super_admin'::character varying NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    last_login_at timestamp without time zone,
    last_login_ip character varying(45),
    password_changed_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: super_admins_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.super_admins_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: super_admins_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.super_admins_id_seq OWNED BY public.super_admins.id;


--
-- Name: supplier_payments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.supplier_payments (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    payment_number character varying(30) NOT NULL,
    supplier_id integer NOT NULL,
    purchase_id integer NOT NULL,
    amount numeric(12,2) DEFAULT 0.00 NOT NULL,
    payment_method character varying(50) DEFAULT 'cash'::character varying NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    notes text,
    is_void smallint DEFAULT 0 NOT NULL,
    void_reason text,
    voided_at timestamp without time zone,
    voided_by integer,
    paid_by integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: supplier_payments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.supplier_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: supplier_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.supplier_payments_id_seq OWNED BY public.supplier_payments.id;


--
-- Name: suppliers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.suppliers (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    name character varying(120) NOT NULL,
    contact_person character varying(120) DEFAULT NULL::character varying,
    phone character varying(20) DEFAULT NULL::character varying,
    email character varying(100) DEFAULT NULL::character varying,
    address text,
    notes text,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: suppliers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.suppliers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: suppliers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.suppliers_id_seq OWNED BY public.suppliers.id;


--
-- Name: system_backups; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.system_backups (
    id bigint NOT NULL,
    tenant_id integer,
    backup_name character varying(255) NOT NULL,
    backup_type character varying(16) DEFAULT 'manual'::character varying NOT NULL,
    file_path character varying(255) NOT NULL,
    file_size bigint DEFAULT 0 NOT NULL,
    checksum_sha1 character(40) DEFAULT NULL::bpchar,
    includes_uploads smallint DEFAULT 1 NOT NULL,
    status character varying(30) DEFAULT 'ready'::character varying NOT NULL,
    notes character varying(255) DEFAULT NULL::character varying,
    created_by integer,
    restored_by integer,
    restored_at timestamp without time zone,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: system_backups_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.system_backups_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: system_backups_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.system_backups_id_seq OWNED BY public.system_backups.id;


--
-- Name: tenant_fiscal_schemas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tenant_fiscal_schemas (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    fiscal_year integer NOT NULL,
    schema_name character varying(80) NOT NULL,
    source_schema character varying(80) DEFAULT 'public'::character varying NOT NULL,
    status character varying(20) DEFAULT 'ready'::character varying NOT NULL,
    is_active boolean DEFAULT false NOT NULL,
    closing_batch_id bigint,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    activated_at timestamp without time zone,
    CONSTRAINT chk_tenant_fiscal_schemas_status CHECK (((status)::text = ANY ((ARRAY['ready'::character varying, 'archived'::character varying, 'failed'::character varying])::text[])))
);


--
-- Name: tenant_fiscal_schemas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tenant_fiscal_schemas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenant_fiscal_schemas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tenant_fiscal_schemas_id_seq OWNED BY public.tenant_fiscal_schemas.id;


--
-- Name: tenant_storage_usage; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tenant_storage_usage (
    id bigint NOT NULL,
    tenant_id integer NOT NULL,
    storage_type character varying(50) DEFAULT 'database'::character varying NOT NULL,
    total_bytes bigint DEFAULT 0 NOT NULL,
    used_bytes bigint DEFAULT 0 NOT NULL,
    file_count integer DEFAULT 0 NOT NULL,
    largest_file_name character varying(255),
    largest_file_size bigint DEFAULT 0,
    snapshot_date date DEFAULT CURRENT_DATE NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: tenant_storage_usage_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tenant_storage_usage_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenant_storage_usage_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tenant_storage_usage_id_seq OWNED BY public.tenant_storage_usage.id;


--
-- Name: tenants; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tenants (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    slug character varying(120) NOT NULL,
    status character varying(50) DEFAULT 'active'::character varying NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: tenants_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tenants_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tenants_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tenants_id_seq OWNED BY public.tenants.id;


--
-- Name: user_account_audit; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.user_account_audit (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    target_user_id integer NOT NULL,
    changed_by_user_id integer NOT NULL,
    action_type character varying(50) NOT NULL,
    old_value text,
    new_value text,
    notes text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: user_account_audit_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.user_account_audit_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_account_audit_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.user_account_audit_id_seq OWNED BY public.user_account_audit.id;


--
-- Name: user_permission_audit; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.user_permission_audit (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    target_user_id integer NOT NULL,
    changed_by_user_id integer NOT NULL,
    changed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    allowed_modules_json text,
    notes text
);


--
-- Name: user_permission_audit_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.user_permission_audit_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_permission_audit_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.user_permission_audit_id_seq OWNED BY public.user_permission_audit.id;


--
-- Name: user_permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.user_permissions (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    user_id integer NOT NULL,
    module_key character varying(50) NOT NULL,
    is_allowed smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: user_permissions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.user_permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.user_permissions_id_seq OWNED BY public.user_permissions.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    tenant_id integer DEFAULT 1 NOT NULL,
    username character varying(50) NOT NULL,
    password character varying(255) NOT NULL,
    full_name character varying(100) NOT NULL,
    email character varying(100) DEFAULT NULL::character varying,
    employee_id integer,
    role character varying(50) DEFAULT 'employee'::character varying NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    permissions jsonb
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: accounting_periods id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.accounting_periods ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.accounting_periods_id_seq'::regclass);


--
-- Name: accounts id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.accounts ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.accounts_id_seq'::regclass);


--
-- Name: activity_log id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.activity_log ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.activity_log_id_seq'::regclass);


--
-- Name: annual_closing_approvals id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_approvals ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.annual_closing_approvals_id_seq'::regclass);


--
-- Name: annual_closing_batches id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_batches ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.annual_closing_batches_id_seq'::regclass);


--
-- Name: annual_closing_entries id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_entries ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.annual_closing_entries_id_seq'::regclass);


--
-- Name: annual_closing_sample_reviews id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_sample_reviews ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.annual_closing_sample_reviews_id_seq'::regclass);


--
-- Name: annual_closing_steps id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_steps ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.annual_closing_steps_id_seq'::regclass);


--
-- Name: cash_network_transfers id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.cash_network_transfers ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.cash_network_transfers_id_seq'::regclass);


--
-- Name: customer_cars id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.customer_cars ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.customer_cars_id_seq'::regclass);


--
-- Name: customer_payments id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.customer_payments ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.customer_payments_id_seq'::regclass);


--
-- Name: customers id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.customers ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.customers_id_seq'::regclass);


--
-- Name: departments id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.departments ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.departments_id_seq'::regclass);


--
-- Name: depreciation_entries id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.depreciation_entries ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.depreciation_entries_id_seq'::regclass);


--
-- Name: employee_advances id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_advances ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.employee_advances_id_seq'::regclass);


--
-- Name: employee_commissions id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_commissions ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.employee_commissions_id_seq'::regclass);


--
-- Name: employee_penalties id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_penalties ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.employee_penalties_id_seq'::regclass);


--
-- Name: employee_salary_advance_settlements id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_salary_advance_settlements ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.employee_salary_advance_settlements_id_seq'::regclass);


--
-- Name: employee_salary_payments id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_salary_payments ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.employee_salary_payments_id_seq'::regclass);


--
-- Name: employee_salary_penalty_settlements id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_salary_penalty_settlements ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.employee_salary_penalty_settlements_id_seq'::regclass);


--
-- Name: employees id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employees ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.employees_id_seq'::regclass);


--
-- Name: expense_categories id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.expense_categories ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.expense_categories_id_seq'::regclass);


--
-- Name: expenses id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.expenses ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.expenses_id_seq'::regclass);


--
-- Name: fixed_asset_categories id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.fixed_asset_categories ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.fixed_asset_categories_id_seq'::regclass);


--
-- Name: fixed_asset_movements id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.fixed_asset_movements ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.fixed_asset_movements_id_seq'::regclass);


--
-- Name: fixed_assets id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.fixed_assets ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.fixed_assets_id_seq'::regclass);


--
-- Name: general_payment_vouchers id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.general_payment_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.general_payment_vouchers_id_seq'::regclass);


--
-- Name: general_receipt_vouchers id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.general_receipt_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.general_receipt_vouchers_id_seq'::regclass);


--
-- Name: institution_settings id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.institution_settings ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.institution_settings_id_seq'::regclass);


--
-- Name: inventory_issue_items id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.inventory_issue_items ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.inventory_issue_items_id_seq'::regclass);


--
-- Name: inventory_issues id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.inventory_issues ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.inventory_issues_id_seq'::regclass);


--
-- Name: invoice_items id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.invoice_items ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.invoice_items_id_seq'::regclass);


--
-- Name: invoices id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.invoices ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.invoices_id_seq'::regclass);


--
-- Name: journal_entries id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.journal_entries ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.journal_entries_id_seq'::regclass);


--
-- Name: journal_entry_lines id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.journal_entry_lines ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.journal_entry_lines_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.migrations ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.migrations_id_seq'::regclass);


--
-- Name: payment_vouchers id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.payment_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.payment_vouchers_id_seq'::regclass);


--
-- Name: period_locks id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.period_locks ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.period_locks_id_seq'::regclass);


--
-- Name: period_unlock_requests id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.period_unlock_requests ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.period_unlock_requests_id_seq'::regclass);


--
-- Name: platform_logs id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.platform_logs ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.platform_logs_id_seq'::regclass);


--
-- Name: platform_notifications id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.platform_notifications ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.platform_notifications_id_seq'::regclass);


--
-- Name: platform_tenants id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.platform_tenants ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.platform_tenants_id_seq'::regclass);


--
-- Name: post_closing_tasks id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.post_closing_tasks ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.post_closing_tasks_id_seq'::regclass);


--
-- Name: products id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.products ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.products_id_seq'::regclass);


--
-- Name: purchase_items id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.purchase_items ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.purchase_items_id_seq'::regclass);


--
-- Name: purchases id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.purchases ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.purchases_id_seq'::regclass);


--
-- Name: receipt_vouchers id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.receipt_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.receipt_vouchers_id_seq'::regclass);


--
-- Name: remember_me_tokens id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.remember_me_tokens ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.remember_me_tokens_id_seq'::regclass);


--
-- Name: services id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.services ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.services_id_seq'::regclass);


--
-- Name: stock_movements id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.stock_movements ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.stock_movements_id_seq'::regclass);


--
-- Name: super_admins id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.super_admins ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.super_admins_id_seq'::regclass);


--
-- Name: supplier_payments id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.supplier_payments ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.supplier_payments_id_seq'::regclass);


--
-- Name: suppliers id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.suppliers ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.suppliers_id_seq'::regclass);


--
-- Name: system_backups id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.system_backups ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.system_backups_id_seq'::regclass);


--
-- Name: tenant_fiscal_schemas id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.tenant_fiscal_schemas ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.tenant_fiscal_schemas_id_seq'::regclass);


--
-- Name: tenants id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.tenants ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.tenants_id_seq'::regclass);


--
-- Name: user_account_audit id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.user_account_audit ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.user_account_audit_id_seq'::regclass);


--
-- Name: user_permission_audit id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.user_permission_audit ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.user_permission_audit_id_seq'::regclass);


--
-- Name: user_permissions id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.user_permissions ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.user_permissions_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.users ALTER COLUMN id SET DEFAULT nextval('fy_t16_2027.users_id_seq'::regclass);


--
-- Name: accounting_periods id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.accounting_periods ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.accounting_periods_id_seq'::regclass);


--
-- Name: accounts id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.accounts ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.accounts_id_seq'::regclass);


--
-- Name: activity_log id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.activity_log ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.activity_log_id_seq'::regclass);


--
-- Name: annual_closing_approvals id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_approvals ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.annual_closing_approvals_id_seq'::regclass);


--
-- Name: annual_closing_batches id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_batches ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.annual_closing_batches_id_seq'::regclass);


--
-- Name: annual_closing_entries id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_entries ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.annual_closing_entries_id_seq'::regclass);


--
-- Name: annual_closing_sample_reviews id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_sample_reviews ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.annual_closing_sample_reviews_id_seq'::regclass);


--
-- Name: annual_closing_steps id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_steps ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.annual_closing_steps_id_seq'::regclass);


--
-- Name: cash_network_transfers id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.cash_network_transfers ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.cash_network_transfers_id_seq'::regclass);


--
-- Name: customer_cars id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.customer_cars ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.customer_cars_id_seq'::regclass);


--
-- Name: customer_payments id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.customer_payments ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.customer_payments_id_seq'::regclass);


--
-- Name: customers id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.customers ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.customers_id_seq'::regclass);


--
-- Name: departments id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.departments ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.departments_id_seq'::regclass);


--
-- Name: depreciation_entries id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.depreciation_entries ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.depreciation_entries_id_seq'::regclass);


--
-- Name: employee_advances id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_advances ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.employee_advances_id_seq'::regclass);


--
-- Name: employee_commissions id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_commissions ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.employee_commissions_id_seq'::regclass);


--
-- Name: employee_penalties id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_penalties ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.employee_penalties_id_seq'::regclass);


--
-- Name: employee_salary_advance_settlements id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_salary_advance_settlements ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.employee_salary_advance_settlements_id_seq'::regclass);


--
-- Name: employee_salary_payments id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_salary_payments ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.employee_salary_payments_id_seq'::regclass);


--
-- Name: employee_salary_penalty_settlements id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_salary_penalty_settlements ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.employee_salary_penalty_settlements_id_seq'::regclass);


--
-- Name: employees id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employees ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.employees_id_seq'::regclass);


--
-- Name: expense_categories id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.expense_categories ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.expense_categories_id_seq'::regclass);


--
-- Name: expenses id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.expenses ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.expenses_id_seq'::regclass);


--
-- Name: fixed_asset_categories id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.fixed_asset_categories ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.fixed_asset_categories_id_seq'::regclass);


--
-- Name: fixed_asset_movements id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.fixed_asset_movements ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.fixed_asset_movements_id_seq'::regclass);


--
-- Name: fixed_assets id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.fixed_assets ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.fixed_assets_id_seq'::regclass);


--
-- Name: general_payment_vouchers id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.general_payment_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.general_payment_vouchers_id_seq'::regclass);


--
-- Name: general_receipt_vouchers id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.general_receipt_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.general_receipt_vouchers_id_seq'::regclass);


--
-- Name: institution_settings id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.institution_settings ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.institution_settings_id_seq'::regclass);


--
-- Name: inventory_issue_items id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.inventory_issue_items ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.inventory_issue_items_id_seq'::regclass);


--
-- Name: inventory_issues id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.inventory_issues ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.inventory_issues_id_seq'::regclass);


--
-- Name: invoice_items id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.invoice_items ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.invoice_items_id_seq'::regclass);


--
-- Name: invoices id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.invoices ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.invoices_id_seq'::regclass);


--
-- Name: journal_entries id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.journal_entries ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.journal_entries_id_seq'::regclass);


--
-- Name: journal_entry_lines id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.journal_entry_lines ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.journal_entry_lines_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.migrations ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.migrations_id_seq'::regclass);


--
-- Name: payment_vouchers id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.payment_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.payment_vouchers_id_seq'::regclass);


--
-- Name: period_locks id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.period_locks ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.period_locks_id_seq'::regclass);


--
-- Name: period_unlock_requests id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.period_unlock_requests ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.period_unlock_requests_id_seq'::regclass);


--
-- Name: platform_logs id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.platform_logs ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.platform_logs_id_seq'::regclass);


--
-- Name: platform_notifications id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.platform_notifications ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.platform_notifications_id_seq'::regclass);


--
-- Name: platform_tenants id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.platform_tenants ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.platform_tenants_id_seq'::regclass);


--
-- Name: post_closing_tasks id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.post_closing_tasks ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.post_closing_tasks_id_seq'::regclass);


--
-- Name: products id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.products ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.products_id_seq'::regclass);


--
-- Name: purchase_items id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.purchase_items ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.purchase_items_id_seq'::regclass);


--
-- Name: purchases id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.purchases ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.purchases_id_seq'::regclass);


--
-- Name: receipt_vouchers id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.receipt_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.receipt_vouchers_id_seq'::regclass);


--
-- Name: remember_me_tokens id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.remember_me_tokens ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.remember_me_tokens_id_seq'::regclass);


--
-- Name: services id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.services ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.services_id_seq'::regclass);


--
-- Name: stock_movements id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.stock_movements ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.stock_movements_id_seq'::regclass);


--
-- Name: super_admins id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.super_admins ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.super_admins_id_seq'::regclass);


--
-- Name: supplier_payments id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.supplier_payments ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.supplier_payments_id_seq'::regclass);


--
-- Name: suppliers id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.suppliers ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.suppliers_id_seq'::regclass);


--
-- Name: system_backups id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.system_backups ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.system_backups_id_seq'::regclass);


--
-- Name: tenant_fiscal_schemas id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.tenant_fiscal_schemas ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.tenant_fiscal_schemas_id_seq'::regclass);


--
-- Name: tenants id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.tenants ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.tenants_id_seq'::regclass);


--
-- Name: user_account_audit id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.user_account_audit ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.user_account_audit_id_seq'::regclass);


--
-- Name: user_permission_audit id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.user_permission_audit ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.user_permission_audit_id_seq'::regclass);


--
-- Name: user_permissions id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.user_permissions ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.user_permissions_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.users ALTER COLUMN id SET DEFAULT nextval('fy_t17_2027.users_id_seq'::regclass);


--
-- Name: accounting_periods id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.accounting_periods ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.accounting_periods_id_seq'::regclass);


--
-- Name: accounts id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.accounts ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.accounts_id_seq'::regclass);


--
-- Name: activity_log id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.activity_log ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.activity_log_id_seq'::regclass);


--
-- Name: annual_closing_approvals id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_approvals ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.annual_closing_approvals_id_seq'::regclass);


--
-- Name: annual_closing_batches id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_batches ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.annual_closing_batches_id_seq'::regclass);


--
-- Name: annual_closing_entries id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_entries ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.annual_closing_entries_id_seq'::regclass);


--
-- Name: annual_closing_sample_reviews id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_sample_reviews ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.annual_closing_sample_reviews_id_seq'::regclass);


--
-- Name: annual_closing_steps id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_steps ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.annual_closing_steps_id_seq'::regclass);


--
-- Name: cash_network_transfers id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.cash_network_transfers ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.cash_network_transfers_id_seq'::regclass);


--
-- Name: customer_cars id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.customer_cars ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.customer_cars_id_seq'::regclass);


--
-- Name: customer_payments id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.customer_payments ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.customer_payments_id_seq'::regclass);


--
-- Name: customers id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.customers ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.customers_id_seq'::regclass);


--
-- Name: departments id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.departments ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.departments_id_seq'::regclass);


--
-- Name: depreciation_entries id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.depreciation_entries ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.depreciation_entries_id_seq'::regclass);


--
-- Name: employee_advances id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_advances ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.employee_advances_id_seq'::regclass);


--
-- Name: employee_commissions id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_commissions ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.employee_commissions_id_seq'::regclass);


--
-- Name: employee_penalties id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_penalties ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.employee_penalties_id_seq'::regclass);


--
-- Name: employee_salary_advance_settlements id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_salary_advance_settlements ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.employee_salary_advance_settlements_id_seq'::regclass);


--
-- Name: employee_salary_payments id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_salary_payments ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.employee_salary_payments_id_seq'::regclass);


--
-- Name: employee_salary_penalty_settlements id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_salary_penalty_settlements ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.employee_salary_penalty_settlements_id_seq'::regclass);


--
-- Name: employees id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employees ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.employees_id_seq'::regclass);


--
-- Name: expense_categories id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.expense_categories ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.expense_categories_id_seq'::regclass);


--
-- Name: expenses id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.expenses ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.expenses_id_seq'::regclass);


--
-- Name: fixed_asset_categories id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.fixed_asset_categories ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.fixed_asset_categories_id_seq'::regclass);


--
-- Name: fixed_asset_movements id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.fixed_asset_movements ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.fixed_asset_movements_id_seq'::regclass);


--
-- Name: fixed_assets id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.fixed_assets ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.fixed_assets_id_seq'::regclass);


--
-- Name: general_payment_vouchers id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.general_payment_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.general_payment_vouchers_id_seq'::regclass);


--
-- Name: general_receipt_vouchers id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.general_receipt_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.general_receipt_vouchers_id_seq'::regclass);


--
-- Name: institution_settings id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.institution_settings ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.institution_settings_id_seq'::regclass);


--
-- Name: inventory_issue_items id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.inventory_issue_items ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.inventory_issue_items_id_seq'::regclass);


--
-- Name: inventory_issues id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.inventory_issues ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.inventory_issues_id_seq'::regclass);


--
-- Name: invoice_items id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.invoice_items ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.invoice_items_id_seq'::regclass);


--
-- Name: invoices id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.invoices ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.invoices_id_seq'::regclass);


--
-- Name: journal_entries id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.journal_entries ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.journal_entries_id_seq'::regclass);


--
-- Name: journal_entry_lines id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.journal_entry_lines ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.journal_entry_lines_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.migrations ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.migrations_id_seq'::regclass);


--
-- Name: payment_vouchers id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.payment_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.payment_vouchers_id_seq'::regclass);


--
-- Name: period_locks id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.period_locks ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.period_locks_id_seq'::regclass);


--
-- Name: period_unlock_requests id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.period_unlock_requests ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.period_unlock_requests_id_seq'::regclass);


--
-- Name: platform_logs id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.platform_logs ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.platform_logs_id_seq'::regclass);


--
-- Name: platform_notifications id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.platform_notifications ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.platform_notifications_id_seq'::regclass);


--
-- Name: platform_tenants id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.platform_tenants ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.platform_tenants_id_seq'::regclass);


--
-- Name: post_closing_tasks id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.post_closing_tasks ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.post_closing_tasks_id_seq'::regclass);


--
-- Name: products id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.products ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.products_id_seq'::regclass);


--
-- Name: purchase_items id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.purchase_items ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.purchase_items_id_seq'::regclass);


--
-- Name: purchases id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.purchases ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.purchases_id_seq'::regclass);


--
-- Name: receipt_vouchers id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.receipt_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.receipt_vouchers_id_seq'::regclass);


--
-- Name: remember_me_tokens id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.remember_me_tokens ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.remember_me_tokens_id_seq'::regclass);


--
-- Name: services id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.services ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.services_id_seq'::regclass);


--
-- Name: stock_movements id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.stock_movements ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.stock_movements_id_seq'::regclass);


--
-- Name: super_admins id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.super_admins ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.super_admins_id_seq'::regclass);


--
-- Name: supplier_payments id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.supplier_payments ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.supplier_payments_id_seq'::regclass);


--
-- Name: suppliers id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.suppliers ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.suppliers_id_seq'::regclass);


--
-- Name: system_backups id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.system_backups ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.system_backups_id_seq'::regclass);


--
-- Name: tenant_fiscal_schemas id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.tenant_fiscal_schemas ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.tenant_fiscal_schemas_id_seq'::regclass);


--
-- Name: tenants id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.tenants ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.tenants_id_seq'::regclass);


--
-- Name: user_account_audit id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.user_account_audit ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.user_account_audit_id_seq'::regclass);


--
-- Name: user_permission_audit id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.user_permission_audit ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.user_permission_audit_id_seq'::regclass);


--
-- Name: user_permissions id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.user_permissions ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.user_permissions_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.users ALTER COLUMN id SET DEFAULT nextval('fy_t18_2027.users_id_seq'::regclass);


--
-- Name: accounting_periods id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.accounting_periods ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.accounting_periods_id_seq'::regclass);


--
-- Name: accounts id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.accounts ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.accounts_id_seq'::regclass);


--
-- Name: activity_log id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.activity_log ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.activity_log_id_seq'::regclass);


--
-- Name: annual_closing_approvals id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_approvals ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.annual_closing_approvals_id_seq'::regclass);


--
-- Name: annual_closing_batches id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_batches ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.annual_closing_batches_id_seq'::regclass);


--
-- Name: annual_closing_entries id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_entries ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.annual_closing_entries_id_seq'::regclass);


--
-- Name: annual_closing_sample_reviews id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_sample_reviews ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.annual_closing_sample_reviews_id_seq'::regclass);


--
-- Name: annual_closing_steps id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_steps ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.annual_closing_steps_id_seq'::regclass);


--
-- Name: cash_network_transfers id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.cash_network_transfers ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.cash_network_transfers_id_seq'::regclass);


--
-- Name: customer_cars id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.customer_cars ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.customer_cars_id_seq'::regclass);


--
-- Name: customer_payments id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.customer_payments ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.customer_payments_id_seq'::regclass);


--
-- Name: customers id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.customers ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.customers_id_seq'::regclass);


--
-- Name: departments id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.departments ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.departments_id_seq'::regclass);


--
-- Name: depreciation_entries id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.depreciation_entries ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.depreciation_entries_id_seq'::regclass);


--
-- Name: employee_advances id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_advances ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.employee_advances_id_seq'::regclass);


--
-- Name: employee_commissions id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_commissions ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.employee_commissions_id_seq'::regclass);


--
-- Name: employee_penalties id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_penalties ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.employee_penalties_id_seq'::regclass);


--
-- Name: employee_salary_advance_settlements id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_salary_advance_settlements ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.employee_salary_advance_settlements_id_seq'::regclass);


--
-- Name: employee_salary_payments id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_salary_payments ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.employee_salary_payments_id_seq'::regclass);


--
-- Name: employee_salary_penalty_settlements id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_salary_penalty_settlements ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.employee_salary_penalty_settlements_id_seq'::regclass);


--
-- Name: employees id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employees ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.employees_id_seq'::regclass);


--
-- Name: expense_categories id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.expense_categories ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.expense_categories_id_seq'::regclass);


--
-- Name: expenses id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.expenses ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.expenses_id_seq'::regclass);


--
-- Name: fixed_asset_categories id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.fixed_asset_categories ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.fixed_asset_categories_id_seq'::regclass);


--
-- Name: fixed_asset_movements id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.fixed_asset_movements ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.fixed_asset_movements_id_seq'::regclass);


--
-- Name: fixed_assets id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.fixed_assets ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.fixed_assets_id_seq'::regclass);


--
-- Name: general_payment_vouchers id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.general_payment_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.general_payment_vouchers_id_seq'::regclass);


--
-- Name: general_receipt_vouchers id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.general_receipt_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.general_receipt_vouchers_id_seq'::regclass);


--
-- Name: institution_settings id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.institution_settings ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.institution_settings_id_seq'::regclass);


--
-- Name: inventory_issue_items id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.inventory_issue_items ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.inventory_issue_items_id_seq'::regclass);


--
-- Name: inventory_issues id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.inventory_issues ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.inventory_issues_id_seq'::regclass);


--
-- Name: invoice_items id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.invoice_items ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.invoice_items_id_seq'::regclass);


--
-- Name: invoices id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.invoices ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.invoices_id_seq'::regclass);


--
-- Name: journal_entries id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.journal_entries ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.journal_entries_id_seq'::regclass);


--
-- Name: journal_entry_lines id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.journal_entry_lines ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.journal_entry_lines_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.migrations ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.migrations_id_seq'::regclass);


--
-- Name: payment_vouchers id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.payment_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.payment_vouchers_id_seq'::regclass);


--
-- Name: period_locks id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.period_locks ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.period_locks_id_seq'::regclass);


--
-- Name: period_unlock_requests id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.period_unlock_requests ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.period_unlock_requests_id_seq'::regclass);


--
-- Name: platform_logs id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.platform_logs ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.platform_logs_id_seq'::regclass);


--
-- Name: platform_notifications id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.platform_notifications ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.platform_notifications_id_seq'::regclass);


--
-- Name: platform_tenants id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.platform_tenants ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.platform_tenants_id_seq'::regclass);


--
-- Name: post_closing_tasks id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.post_closing_tasks ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.post_closing_tasks_id_seq'::regclass);


--
-- Name: products id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.products ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.products_id_seq'::regclass);


--
-- Name: purchase_items id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.purchase_items ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.purchase_items_id_seq'::regclass);


--
-- Name: purchases id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.purchases ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.purchases_id_seq'::regclass);


--
-- Name: receipt_vouchers id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.receipt_vouchers ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.receipt_vouchers_id_seq'::regclass);


--
-- Name: remember_me_tokens id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.remember_me_tokens ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.remember_me_tokens_id_seq'::regclass);


--
-- Name: services id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.services ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.services_id_seq'::regclass);


--
-- Name: stock_movements id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.stock_movements ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.stock_movements_id_seq'::regclass);


--
-- Name: super_admins id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.super_admins ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.super_admins_id_seq'::regclass);


--
-- Name: supplier_payments id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.supplier_payments ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.supplier_payments_id_seq'::regclass);


--
-- Name: suppliers id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.suppliers ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.suppliers_id_seq'::regclass);


--
-- Name: system_backups id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.system_backups ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.system_backups_id_seq'::regclass);


--
-- Name: tenant_fiscal_schemas id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.tenant_fiscal_schemas ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.tenant_fiscal_schemas_id_seq'::regclass);


--
-- Name: tenants id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.tenants ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.tenants_id_seq'::regclass);


--
-- Name: user_account_audit id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.user_account_audit ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.user_account_audit_id_seq'::regclass);


--
-- Name: user_permission_audit id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.user_permission_audit ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.user_permission_audit_id_seq'::regclass);


--
-- Name: user_permissions id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.user_permissions ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.user_permissions_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.users ALTER COLUMN id SET DEFAULT nextval('fy_t4_2027.users_id_seq'::regclass);


--
-- Name: accounting_periods id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounting_periods ALTER COLUMN id SET DEFAULT nextval('public.accounting_periods_id_seq'::regclass);


--
-- Name: accounts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounts ALTER COLUMN id SET DEFAULT nextval('public.accounts_id_seq'::regclass);


--
-- Name: activity_log id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.activity_log ALTER COLUMN id SET DEFAULT nextval('public.activity_log_id_seq'::regclass);


--
-- Name: annual_closing_approvals id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_approvals ALTER COLUMN id SET DEFAULT nextval('public.annual_closing_approvals_id_seq'::regclass);


--
-- Name: annual_closing_batches id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_batches ALTER COLUMN id SET DEFAULT nextval('public.annual_closing_batches_id_seq'::regclass);


--
-- Name: annual_closing_entries id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_entries ALTER COLUMN id SET DEFAULT nextval('public.annual_closing_entries_id_seq'::regclass);


--
-- Name: annual_closing_sample_reviews id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_sample_reviews ALTER COLUMN id SET DEFAULT nextval('public.annual_closing_sample_reviews_id_seq'::regclass);


--
-- Name: annual_closing_steps id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_steps ALTER COLUMN id SET DEFAULT nextval('public.annual_closing_steps_id_seq'::regclass);


--
-- Name: cash_network_transfers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cash_network_transfers ALTER COLUMN id SET DEFAULT nextval('public.cash_network_transfers_id_seq'::regclass);


--
-- Name: customer_cars id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_cars ALTER COLUMN id SET DEFAULT nextval('public.customer_cars_id_seq'::regclass);


--
-- Name: customer_payments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_payments ALTER COLUMN id SET DEFAULT nextval('public.customer_payments_id_seq'::regclass);


--
-- Name: customers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers ALTER COLUMN id SET DEFAULT nextval('public.customers_id_seq'::regclass);


--
-- Name: departments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.departments ALTER COLUMN id SET DEFAULT nextval('public.departments_id_seq'::regclass);


--
-- Name: depreciation_entries id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.depreciation_entries ALTER COLUMN id SET DEFAULT nextval('public.depreciation_entries_id_seq'::regclass);


--
-- Name: employee_advances id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_advances ALTER COLUMN id SET DEFAULT nextval('public.employee_advances_id_seq'::regclass);


--
-- Name: employee_commissions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_commissions ALTER COLUMN id SET DEFAULT nextval('public.employee_commissions_id_seq'::regclass);


--
-- Name: employee_penalties id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_penalties ALTER COLUMN id SET DEFAULT nextval('public.employee_penalties_id_seq'::regclass);


--
-- Name: employee_salary_advance_settlements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_advance_settlements ALTER COLUMN id SET DEFAULT nextval('public.employee_salary_advance_settlements_id_seq'::regclass);


--
-- Name: employee_salary_payments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_payments ALTER COLUMN id SET DEFAULT nextval('public.employee_salary_payments_id_seq'::regclass);


--
-- Name: employee_salary_penalty_settlements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_penalty_settlements ALTER COLUMN id SET DEFAULT nextval('public.employee_salary_penalty_settlements_id_seq'::regclass);


--
-- Name: employees id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees ALTER COLUMN id SET DEFAULT nextval('public.employees_id_seq'::regclass);


--
-- Name: expense_categories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.expense_categories ALTER COLUMN id SET DEFAULT nextval('public.expense_categories_id_seq'::regclass);


--
-- Name: expenses id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.expenses ALTER COLUMN id SET DEFAULT nextval('public.expenses_id_seq'::regclass);


--
-- Name: fiscal_year_summary id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_year_summary ALTER COLUMN id SET DEFAULT nextval('public.fiscal_year_summary_id_seq'::regclass);


--
-- Name: fixed_asset_categories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_asset_categories ALTER COLUMN id SET DEFAULT nextval('public.fixed_asset_categories_id_seq'::regclass);


--
-- Name: fixed_asset_movements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_asset_movements ALTER COLUMN id SET DEFAULT nextval('public.fixed_asset_movements_id_seq'::regclass);


--
-- Name: fixed_assets id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_assets ALTER COLUMN id SET DEFAULT nextval('public.fixed_assets_id_seq'::regclass);


--
-- Name: general_payment_vouchers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_payment_vouchers ALTER COLUMN id SET DEFAULT nextval('public.general_payment_vouchers_id_seq'::regclass);


--
-- Name: general_receipt_vouchers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_receipt_vouchers ALTER COLUMN id SET DEFAULT nextval('public.general_receipt_vouchers_id_seq'::regclass);


--
-- Name: impersonation_log id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.impersonation_log ALTER COLUMN id SET DEFAULT nextval('public.impersonation_log_id_seq'::regclass);


--
-- Name: institution_settings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.institution_settings ALTER COLUMN id SET DEFAULT nextval('public.institution_settings_id_seq'::regclass);


--
-- Name: inventory_issue_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_issue_items ALTER COLUMN id SET DEFAULT nextval('public.inventory_issue_items_id_seq'::regclass);


--
-- Name: inventory_issues id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_issues ALTER COLUMN id SET DEFAULT nextval('public.inventory_issues_id_seq'::regclass);


--
-- Name: invoice_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoice_items ALTER COLUMN id SET DEFAULT nextval('public.invoice_items_id_seq'::regclass);


--
-- Name: invoices id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices ALTER COLUMN id SET DEFAULT nextval('public.invoices_id_seq'::regclass);


--
-- Name: journal_entries id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_entries ALTER COLUMN id SET DEFAULT nextval('public.journal_entries_id_seq'::regclass);


--
-- Name: journal_entry_lines id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_entry_lines ALTER COLUMN id SET DEFAULT nextval('public.journal_entry_lines_id_seq'::regclass);


--
-- Name: migration_tracker id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migration_tracker ALTER COLUMN id SET DEFAULT nextval('public.migration_tracker_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: payment_vouchers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_vouchers ALTER COLUMN id SET DEFAULT nextval('public.payment_vouchers_id_seq'::regclass);


--
-- Name: period_locks id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.period_locks ALTER COLUMN id SET DEFAULT nextval('public.period_locks_id_seq'::regclass);


--
-- Name: period_unlock_requests id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.period_unlock_requests ALTER COLUMN id SET DEFAULT nextval('public.period_unlock_requests_id_seq'::regclass);


--
-- Name: platform_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.platform_logs ALTER COLUMN id SET DEFAULT nextval('public.platform_logs_id_seq'::regclass);


--
-- Name: platform_notifications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.platform_notifications ALTER COLUMN id SET DEFAULT nextval('public.platform_notifications_id_seq'::regclass);


--
-- Name: platform_tenants id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.platform_tenants ALTER COLUMN id SET DEFAULT nextval('public.platform_tenants_id_seq'::regclass);


--
-- Name: post_closing_tasks id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.post_closing_tasks ALTER COLUMN id SET DEFAULT nextval('public.post_closing_tasks_id_seq'::regclass);


--
-- Name: products id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.products ALTER COLUMN id SET DEFAULT nextval('public.products_id_seq'::regclass);


--
-- Name: purchase_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_items ALTER COLUMN id SET DEFAULT nextval('public.purchase_items_id_seq'::regclass);


--
-- Name: purchases id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchases ALTER COLUMN id SET DEFAULT nextval('public.purchases_id_seq'::regclass);


--
-- Name: receipt_vouchers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receipt_vouchers ALTER COLUMN id SET DEFAULT nextval('public.receipt_vouchers_id_seq'::regclass);


--
-- Name: remember_me_tokens id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.remember_me_tokens ALTER COLUMN id SET DEFAULT nextval('public.remember_me_tokens_id_seq'::regclass);


--
-- Name: schema_snapshots id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schema_snapshots ALTER COLUMN id SET DEFAULT nextval('public.schema_snapshots_id_seq'::regclass);


--
-- Name: security_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events ALTER COLUMN id SET DEFAULT nextval('public.security_events_id_seq'::regclass);


--
-- Name: services id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.services ALTER COLUMN id SET DEFAULT nextval('public.services_id_seq'::regclass);


--
-- Name: stock_movements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_movements ALTER COLUMN id SET DEFAULT nextval('public.stock_movements_id_seq'::regclass);


--
-- Name: super_admin_sessions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.super_admin_sessions ALTER COLUMN id SET DEFAULT nextval('public.super_admin_sessions_id_seq'::regclass);


--
-- Name: super_admins id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.super_admins ALTER COLUMN id SET DEFAULT nextval('public.super_admins_id_seq'::regclass);


--
-- Name: supplier_payments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_payments ALTER COLUMN id SET DEFAULT nextval('public.supplier_payments_id_seq'::regclass);


--
-- Name: suppliers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suppliers ALTER COLUMN id SET DEFAULT nextval('public.suppliers_id_seq'::regclass);


--
-- Name: system_backups id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.system_backups ALTER COLUMN id SET DEFAULT nextval('public.system_backups_id_seq'::regclass);


--
-- Name: tenant_fiscal_schemas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tenant_fiscal_schemas ALTER COLUMN id SET DEFAULT nextval('public.tenant_fiscal_schemas_id_seq'::regclass);


--
-- Name: tenant_storage_usage id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tenant_storage_usage ALTER COLUMN id SET DEFAULT nextval('public.tenant_storage_usage_id_seq'::regclass);


--
-- Name: tenants id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tenants ALTER COLUMN id SET DEFAULT nextval('public.tenants_id_seq'::regclass);


--
-- Name: user_account_audit id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_account_audit ALTER COLUMN id SET DEFAULT nextval('public.user_account_audit_id_seq'::regclass);


--
-- Name: user_permission_audit id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_permission_audit ALTER COLUMN id SET DEFAULT nextval('public.user_permission_audit_id_seq'::regclass);


--
-- Name: user_permissions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_permissions ALTER COLUMN id SET DEFAULT nextval('public.user_permissions_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Name: accounting_periods accounting_periods_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.accounting_periods
    ADD CONSTRAINT accounting_periods_pkey PRIMARY KEY (id);


--
-- Name: accounting_periods accounting_periods_tenant_id_fiscal_year_period_type_period_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.accounting_periods
    ADD CONSTRAINT accounting_periods_tenant_id_fiscal_year_period_type_period_key UNIQUE (tenant_id, fiscal_year, period_type, period_value);


--
-- Name: accounts accounts_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.accounts
    ADD CONSTRAINT accounts_pkey PRIMARY KEY (id);


--
-- Name: accounts accounts_tenant_id_account_code_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.accounts
    ADD CONSTRAINT accounts_tenant_id_account_code_key UNIQUE (tenant_id, account_code);


--
-- Name: activity_log activity_log_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.activity_log
    ADD CONSTRAINT activity_log_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_approvals annual_closing_approvals_batch_id_approver_type_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_approvals
    ADD CONSTRAINT annual_closing_approvals_batch_id_approver_type_key UNIQUE (batch_id, approver_type);


--
-- Name: annual_closing_approvals annual_closing_approvals_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_approvals
    ADD CONSTRAINT annual_closing_approvals_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_batches annual_closing_batches_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_batches
    ADD CONSTRAINT annual_closing_batches_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_entries annual_closing_entries_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_entries
    ADD CONSTRAINT annual_closing_entries_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_sample_reviews annual_closing_sample_reviews_batch_id_entry_line_id_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_sample_reviews
    ADD CONSTRAINT annual_closing_sample_reviews_batch_id_entry_line_id_key UNIQUE (batch_id, entry_line_id);


--
-- Name: annual_closing_sample_reviews annual_closing_sample_reviews_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_sample_reviews
    ADD CONSTRAINT annual_closing_sample_reviews_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_steps annual_closing_steps_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.annual_closing_steps
    ADD CONSTRAINT annual_closing_steps_pkey PRIMARY KEY (id);


--
-- Name: cash_network_transfers cash_network_transfers_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.cash_network_transfers
    ADD CONSTRAINT cash_network_transfers_pkey PRIMARY KEY (id);


--
-- Name: cash_network_transfers cash_network_transfers_tenant_id_transfer_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.cash_network_transfers
    ADD CONSTRAINT cash_network_transfers_tenant_id_transfer_number_key UNIQUE (tenant_id, transfer_number);


--
-- Name: customer_cars customer_cars_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.customer_cars
    ADD CONSTRAINT customer_cars_pkey PRIMARY KEY (id);


--
-- Name: customer_payments customer_payments_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.customer_payments
    ADD CONSTRAINT customer_payments_pkey PRIMARY KEY (id);


--
-- Name: customers customers_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.customers
    ADD CONSTRAINT customers_pkey PRIMARY KEY (id);


--
-- Name: departments departments_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.departments
    ADD CONSTRAINT departments_pkey PRIMARY KEY (id);


--
-- Name: depreciation_entries depreciation_entries_asset_id_entry_month_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.depreciation_entries
    ADD CONSTRAINT depreciation_entries_asset_id_entry_month_key UNIQUE (asset_id, entry_month);


--
-- Name: depreciation_entries depreciation_entries_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.depreciation_entries
    ADD CONSTRAINT depreciation_entries_pkey PRIMARY KEY (id);


--
-- Name: employee_advances employee_advances_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_advances
    ADD CONSTRAINT employee_advances_pkey PRIMARY KEY (id);


--
-- Name: employee_advances employee_advances_tenant_id_advance_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_advances
    ADD CONSTRAINT employee_advances_tenant_id_advance_number_key UNIQUE (tenant_id, advance_number);


--
-- Name: employee_commissions employee_commissions_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_commissions
    ADD CONSTRAINT employee_commissions_pkey PRIMARY KEY (id);


--
-- Name: employee_penalties employee_penalties_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_penalties
    ADD CONSTRAINT employee_penalties_pkey PRIMARY KEY (id);


--
-- Name: employee_penalties employee_penalties_tenant_id_penalty_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_penalties
    ADD CONSTRAINT employee_penalties_tenant_id_penalty_number_key UNIQUE (tenant_id, penalty_number);


--
-- Name: employee_salary_advance_settlements employee_salary_advance_settlements_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_salary_advance_settlements
    ADD CONSTRAINT employee_salary_advance_settlements_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_payments employee_salary_payments_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_payments employee_salary_payments_tenant_id_employee_id_payroll_mont_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_tenant_id_employee_id_payroll_mont_key UNIQUE (tenant_id, employee_id, payroll_month);


--
-- Name: employee_salary_payments employee_salary_payments_tenant_id_payroll_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_tenant_id_payroll_number_key UNIQUE (tenant_id, payroll_number);


--
-- Name: employee_salary_penalty_settlements employee_salary_penalty_settlements_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employee_salary_penalty_settlements
    ADD CONSTRAINT employee_salary_penalty_settlements_pkey PRIMARY KEY (id);


--
-- Name: employees employees_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employees
    ADD CONSTRAINT employees_pkey PRIMARY KEY (id);


--
-- Name: employees employees_tenant_id_national_id_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.employees
    ADD CONSTRAINT employees_tenant_id_national_id_key UNIQUE (tenant_id, national_id);


--
-- Name: expense_categories expense_categories_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.expense_categories
    ADD CONSTRAINT expense_categories_pkey PRIMARY KEY (id);


--
-- Name: expenses expenses_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.expenses
    ADD CONSTRAINT expenses_pkey PRIMARY KEY (id);


--
-- Name: fixed_asset_categories fixed_asset_categories_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.fixed_asset_categories
    ADD CONSTRAINT fixed_asset_categories_pkey PRIMARY KEY (id);


--
-- Name: fixed_asset_movements fixed_asset_movements_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.fixed_asset_movements
    ADD CONSTRAINT fixed_asset_movements_pkey PRIMARY KEY (id);


--
-- Name: fixed_assets fixed_assets_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.fixed_assets
    ADD CONSTRAINT fixed_assets_pkey PRIMARY KEY (id);


--
-- Name: fixed_assets fixed_assets_tenant_id_asset_code_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.fixed_assets
    ADD CONSTRAINT fixed_assets_tenant_id_asset_code_key UNIQUE (tenant_id, asset_code);


--
-- Name: general_payment_vouchers general_payment_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.general_payment_vouchers
    ADD CONSTRAINT general_payment_vouchers_pkey PRIMARY KEY (id);


--
-- Name: general_payment_vouchers general_payment_vouchers_tenant_id_voucher_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.general_payment_vouchers
    ADD CONSTRAINT general_payment_vouchers_tenant_id_voucher_number_key UNIQUE (tenant_id, voucher_number);


--
-- Name: general_receipt_vouchers general_receipt_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.general_receipt_vouchers
    ADD CONSTRAINT general_receipt_vouchers_pkey PRIMARY KEY (id);


--
-- Name: general_receipt_vouchers general_receipt_vouchers_tenant_id_receipt_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.general_receipt_vouchers
    ADD CONSTRAINT general_receipt_vouchers_tenant_id_receipt_number_key UNIQUE (tenant_id, receipt_number);


--
-- Name: institution_settings institution_settings_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.institution_settings
    ADD CONSTRAINT institution_settings_pkey PRIMARY KEY (id);


--
-- Name: institution_settings institution_settings_tenant_id_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.institution_settings
    ADD CONSTRAINT institution_settings_tenant_id_key UNIQUE (tenant_id);


--
-- Name: inventory_issue_items inventory_issue_items_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.inventory_issue_items
    ADD CONSTRAINT inventory_issue_items_pkey PRIMARY KEY (id);


--
-- Name: inventory_issues inventory_issues_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.inventory_issues
    ADD CONSTRAINT inventory_issues_pkey PRIMARY KEY (id);


--
-- Name: inventory_issues inventory_issues_tenant_id_issue_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.inventory_issues
    ADD CONSTRAINT inventory_issues_tenant_id_issue_number_key UNIQUE (tenant_id, issue_number);


--
-- Name: invoice_items invoice_items_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.invoice_items
    ADD CONSTRAINT invoice_items_pkey PRIMARY KEY (id);


--
-- Name: invoices invoices_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.invoices
    ADD CONSTRAINT invoices_pkey PRIMARY KEY (id);


--
-- Name: invoices invoices_tenant_id_invoice_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.invoices
    ADD CONSTRAINT invoices_tenant_id_invoice_number_key UNIQUE (tenant_id, invoice_number);


--
-- Name: journal_entries journal_entries_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.journal_entries
    ADD CONSTRAINT journal_entries_pkey PRIMARY KEY (id);


--
-- Name: journal_entry_lines journal_entry_lines_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.journal_entry_lines
    ADD CONSTRAINT journal_entry_lines_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: payment_vouchers payment_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.payment_vouchers
    ADD CONSTRAINT payment_vouchers_pkey PRIMARY KEY (id);


--
-- Name: payment_vouchers payment_vouchers_tenant_id_voucher_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.payment_vouchers
    ADD CONSTRAINT payment_vouchers_tenant_id_voucher_number_key UNIQUE (tenant_id, voucher_number);


--
-- Name: period_locks period_locks_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.period_locks
    ADD CONSTRAINT period_locks_pkey PRIMARY KEY (id);


--
-- Name: period_unlock_requests period_unlock_requests_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.period_unlock_requests
    ADD CONSTRAINT period_unlock_requests_pkey PRIMARY KEY (id);


--
-- Name: platform_logs platform_logs_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.platform_logs
    ADD CONSTRAINT platform_logs_pkey PRIMARY KEY (id);


--
-- Name: platform_notifications platform_notifications_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.platform_notifications
    ADD CONSTRAINT platform_notifications_pkey PRIMARY KEY (id);


--
-- Name: platform_tenants platform_tenants_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.platform_tenants
    ADD CONSTRAINT platform_tenants_pkey PRIMARY KEY (id);


--
-- Name: platform_tenants platform_tenants_slug_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.platform_tenants
    ADD CONSTRAINT platform_tenants_slug_key UNIQUE (slug);


--
-- Name: post_closing_tasks post_closing_tasks_batch_id_task_key_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.post_closing_tasks
    ADD CONSTRAINT post_closing_tasks_batch_id_task_key_key UNIQUE (batch_id, task_key);


--
-- Name: post_closing_tasks post_closing_tasks_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.post_closing_tasks
    ADD CONSTRAINT post_closing_tasks_pkey PRIMARY KEY (id);


--
-- Name: products products_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.products
    ADD CONSTRAINT products_pkey PRIMARY KEY (id);


--
-- Name: purchase_items purchase_items_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.purchase_items
    ADD CONSTRAINT purchase_items_pkey PRIMARY KEY (id);


--
-- Name: purchases purchases_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.purchases
    ADD CONSTRAINT purchases_pkey PRIMARY KEY (id);


--
-- Name: purchases purchases_tenant_id_purchase_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.purchases
    ADD CONSTRAINT purchases_tenant_id_purchase_number_key UNIQUE (tenant_id, purchase_number);


--
-- Name: receipt_vouchers receipt_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.receipt_vouchers
    ADD CONSTRAINT receipt_vouchers_pkey PRIMARY KEY (id);


--
-- Name: receipt_vouchers receipt_vouchers_tenant_id_receipt_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.receipt_vouchers
    ADD CONSTRAINT receipt_vouchers_tenant_id_receipt_number_key UNIQUE (tenant_id, receipt_number);


--
-- Name: remember_me_tokens remember_me_tokens_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.remember_me_tokens
    ADD CONSTRAINT remember_me_tokens_pkey PRIMARY KEY (id);


--
-- Name: remember_me_tokens remember_me_tokens_selector_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.remember_me_tokens
    ADD CONSTRAINT remember_me_tokens_selector_key UNIQUE (selector);


--
-- Name: services services_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.services
    ADD CONSTRAINT services_pkey PRIMARY KEY (id);


--
-- Name: stock_movements stock_movements_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.stock_movements
    ADD CONSTRAINT stock_movements_pkey PRIMARY KEY (id);


--
-- Name: super_admins super_admins_email_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.super_admins
    ADD CONSTRAINT super_admins_email_key UNIQUE (email);


--
-- Name: super_admins super_admins_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.super_admins
    ADD CONSTRAINT super_admins_pkey PRIMARY KEY (id);


--
-- Name: super_admins super_admins_username_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.super_admins
    ADD CONSTRAINT super_admins_username_key UNIQUE (username);


--
-- Name: supplier_payments supplier_payments_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.supplier_payments
    ADD CONSTRAINT supplier_payments_pkey PRIMARY KEY (id);


--
-- Name: supplier_payments supplier_payments_tenant_id_payment_number_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.supplier_payments
    ADD CONSTRAINT supplier_payments_tenant_id_payment_number_key UNIQUE (tenant_id, payment_number);


--
-- Name: suppliers suppliers_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.suppliers
    ADD CONSTRAINT suppliers_pkey PRIMARY KEY (id);


--
-- Name: system_backups system_backups_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.system_backups
    ADD CONSTRAINT system_backups_pkey PRIMARY KEY (id);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_pkey PRIMARY KEY (id);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_schema_name_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_schema_name_key UNIQUE (schema_name);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_tenant_id_fiscal_year_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_tenant_id_fiscal_year_key UNIQUE (tenant_id, fiscal_year);


--
-- Name: tenants tenants_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.tenants
    ADD CONSTRAINT tenants_pkey PRIMARY KEY (id);


--
-- Name: tenants tenants_slug_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.tenants
    ADD CONSTRAINT tenants_slug_key UNIQUE (slug);


--
-- Name: user_account_audit user_account_audit_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.user_account_audit
    ADD CONSTRAINT user_account_audit_pkey PRIMARY KEY (id);


--
-- Name: user_permission_audit user_permission_audit_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.user_permission_audit
    ADD CONSTRAINT user_permission_audit_pkey PRIMARY KEY (id);


--
-- Name: user_permissions user_permissions_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.user_permissions
    ADD CONSTRAINT user_permissions_pkey PRIMARY KEY (id);


--
-- Name: user_permissions user_permissions_tenant_id_user_id_module_key_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.user_permissions
    ADD CONSTRAINT user_permissions_tenant_id_user_id_module_key_key UNIQUE (tenant_id, user_id, module_key);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: users users_tenant_id_email_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.users
    ADD CONSTRAINT users_tenant_id_email_key UNIQUE (tenant_id, email);


--
-- Name: users users_tenant_id_username_key; Type: CONSTRAINT; Schema: fy_t16_2027; Owner: -
--

ALTER TABLE ONLY fy_t16_2027.users
    ADD CONSTRAINT users_tenant_id_username_key UNIQUE (tenant_id, username);


--
-- Name: accounting_periods accounting_periods_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.accounting_periods
    ADD CONSTRAINT accounting_periods_pkey PRIMARY KEY (id);


--
-- Name: accounting_periods accounting_periods_tenant_id_fiscal_year_period_type_period_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.accounting_periods
    ADD CONSTRAINT accounting_periods_tenant_id_fiscal_year_period_type_period_key UNIQUE (tenant_id, fiscal_year, period_type, period_value);


--
-- Name: accounts accounts_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.accounts
    ADD CONSTRAINT accounts_pkey PRIMARY KEY (id);


--
-- Name: accounts accounts_tenant_id_account_code_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.accounts
    ADD CONSTRAINT accounts_tenant_id_account_code_key UNIQUE (tenant_id, account_code);


--
-- Name: activity_log activity_log_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.activity_log
    ADD CONSTRAINT activity_log_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_approvals annual_closing_approvals_batch_id_approver_type_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_approvals
    ADD CONSTRAINT annual_closing_approvals_batch_id_approver_type_key UNIQUE (batch_id, approver_type);


--
-- Name: annual_closing_approvals annual_closing_approvals_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_approvals
    ADD CONSTRAINT annual_closing_approvals_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_batches annual_closing_batches_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_batches
    ADD CONSTRAINT annual_closing_batches_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_entries annual_closing_entries_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_entries
    ADD CONSTRAINT annual_closing_entries_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_sample_reviews annual_closing_sample_reviews_batch_id_entry_line_id_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_sample_reviews
    ADD CONSTRAINT annual_closing_sample_reviews_batch_id_entry_line_id_key UNIQUE (batch_id, entry_line_id);


--
-- Name: annual_closing_sample_reviews annual_closing_sample_reviews_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_sample_reviews
    ADD CONSTRAINT annual_closing_sample_reviews_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_steps annual_closing_steps_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.annual_closing_steps
    ADD CONSTRAINT annual_closing_steps_pkey PRIMARY KEY (id);


--
-- Name: cash_network_transfers cash_network_transfers_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.cash_network_transfers
    ADD CONSTRAINT cash_network_transfers_pkey PRIMARY KEY (id);


--
-- Name: cash_network_transfers cash_network_transfers_tenant_id_transfer_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.cash_network_transfers
    ADD CONSTRAINT cash_network_transfers_tenant_id_transfer_number_key UNIQUE (tenant_id, transfer_number);


--
-- Name: customer_cars customer_cars_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.customer_cars
    ADD CONSTRAINT customer_cars_pkey PRIMARY KEY (id);


--
-- Name: customer_payments customer_payments_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.customer_payments
    ADD CONSTRAINT customer_payments_pkey PRIMARY KEY (id);


--
-- Name: customers customers_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.customers
    ADD CONSTRAINT customers_pkey PRIMARY KEY (id);


--
-- Name: departments departments_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.departments
    ADD CONSTRAINT departments_pkey PRIMARY KEY (id);


--
-- Name: depreciation_entries depreciation_entries_asset_id_entry_month_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.depreciation_entries
    ADD CONSTRAINT depreciation_entries_asset_id_entry_month_key UNIQUE (asset_id, entry_month);


--
-- Name: depreciation_entries depreciation_entries_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.depreciation_entries
    ADD CONSTRAINT depreciation_entries_pkey PRIMARY KEY (id);


--
-- Name: employee_advances employee_advances_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_advances
    ADD CONSTRAINT employee_advances_pkey PRIMARY KEY (id);


--
-- Name: employee_advances employee_advances_tenant_id_advance_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_advances
    ADD CONSTRAINT employee_advances_tenant_id_advance_number_key UNIQUE (tenant_id, advance_number);


--
-- Name: employee_commissions employee_commissions_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_commissions
    ADD CONSTRAINT employee_commissions_pkey PRIMARY KEY (id);


--
-- Name: employee_penalties employee_penalties_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_penalties
    ADD CONSTRAINT employee_penalties_pkey PRIMARY KEY (id);


--
-- Name: employee_penalties employee_penalties_tenant_id_penalty_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_penalties
    ADD CONSTRAINT employee_penalties_tenant_id_penalty_number_key UNIQUE (tenant_id, penalty_number);


--
-- Name: employee_salary_advance_settlements employee_salary_advance_settlements_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_salary_advance_settlements
    ADD CONSTRAINT employee_salary_advance_settlements_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_payments employee_salary_payments_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_payments employee_salary_payments_tenant_id_employee_id_payroll_mont_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_tenant_id_employee_id_payroll_mont_key UNIQUE (tenant_id, employee_id, payroll_month);


--
-- Name: employee_salary_payments employee_salary_payments_tenant_id_payroll_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_tenant_id_payroll_number_key UNIQUE (tenant_id, payroll_number);


--
-- Name: employee_salary_penalty_settlements employee_salary_penalty_settlements_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employee_salary_penalty_settlements
    ADD CONSTRAINT employee_salary_penalty_settlements_pkey PRIMARY KEY (id);


--
-- Name: employees employees_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employees
    ADD CONSTRAINT employees_pkey PRIMARY KEY (id);


--
-- Name: employees employees_tenant_id_national_id_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.employees
    ADD CONSTRAINT employees_tenant_id_national_id_key UNIQUE (tenant_id, national_id);


--
-- Name: expense_categories expense_categories_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.expense_categories
    ADD CONSTRAINT expense_categories_pkey PRIMARY KEY (id);


--
-- Name: expenses expenses_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.expenses
    ADD CONSTRAINT expenses_pkey PRIMARY KEY (id);


--
-- Name: fixed_asset_categories fixed_asset_categories_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.fixed_asset_categories
    ADD CONSTRAINT fixed_asset_categories_pkey PRIMARY KEY (id);


--
-- Name: fixed_asset_movements fixed_asset_movements_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.fixed_asset_movements
    ADD CONSTRAINT fixed_asset_movements_pkey PRIMARY KEY (id);


--
-- Name: fixed_assets fixed_assets_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.fixed_assets
    ADD CONSTRAINT fixed_assets_pkey PRIMARY KEY (id);


--
-- Name: fixed_assets fixed_assets_tenant_id_asset_code_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.fixed_assets
    ADD CONSTRAINT fixed_assets_tenant_id_asset_code_key UNIQUE (tenant_id, asset_code);


--
-- Name: general_payment_vouchers general_payment_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.general_payment_vouchers
    ADD CONSTRAINT general_payment_vouchers_pkey PRIMARY KEY (id);


--
-- Name: general_payment_vouchers general_payment_vouchers_tenant_id_voucher_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.general_payment_vouchers
    ADD CONSTRAINT general_payment_vouchers_tenant_id_voucher_number_key UNIQUE (tenant_id, voucher_number);


--
-- Name: general_receipt_vouchers general_receipt_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.general_receipt_vouchers
    ADD CONSTRAINT general_receipt_vouchers_pkey PRIMARY KEY (id);


--
-- Name: general_receipt_vouchers general_receipt_vouchers_tenant_id_receipt_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.general_receipt_vouchers
    ADD CONSTRAINT general_receipt_vouchers_tenant_id_receipt_number_key UNIQUE (tenant_id, receipt_number);


--
-- Name: institution_settings institution_settings_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.institution_settings
    ADD CONSTRAINT institution_settings_pkey PRIMARY KEY (id);


--
-- Name: institution_settings institution_settings_tenant_id_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.institution_settings
    ADD CONSTRAINT institution_settings_tenant_id_key UNIQUE (tenant_id);


--
-- Name: inventory_issue_items inventory_issue_items_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.inventory_issue_items
    ADD CONSTRAINT inventory_issue_items_pkey PRIMARY KEY (id);


--
-- Name: inventory_issues inventory_issues_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.inventory_issues
    ADD CONSTRAINT inventory_issues_pkey PRIMARY KEY (id);


--
-- Name: inventory_issues inventory_issues_tenant_id_issue_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.inventory_issues
    ADD CONSTRAINT inventory_issues_tenant_id_issue_number_key UNIQUE (tenant_id, issue_number);


--
-- Name: invoice_items invoice_items_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.invoice_items
    ADD CONSTRAINT invoice_items_pkey PRIMARY KEY (id);


--
-- Name: invoices invoices_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.invoices
    ADD CONSTRAINT invoices_pkey PRIMARY KEY (id);


--
-- Name: invoices invoices_tenant_id_invoice_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.invoices
    ADD CONSTRAINT invoices_tenant_id_invoice_number_key UNIQUE (tenant_id, invoice_number);


--
-- Name: journal_entries journal_entries_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.journal_entries
    ADD CONSTRAINT journal_entries_pkey PRIMARY KEY (id);


--
-- Name: journal_entry_lines journal_entry_lines_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.journal_entry_lines
    ADD CONSTRAINT journal_entry_lines_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: payment_vouchers payment_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.payment_vouchers
    ADD CONSTRAINT payment_vouchers_pkey PRIMARY KEY (id);


--
-- Name: payment_vouchers payment_vouchers_tenant_id_voucher_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.payment_vouchers
    ADD CONSTRAINT payment_vouchers_tenant_id_voucher_number_key UNIQUE (tenant_id, voucher_number);


--
-- Name: period_locks period_locks_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.period_locks
    ADD CONSTRAINT period_locks_pkey PRIMARY KEY (id);


--
-- Name: period_unlock_requests period_unlock_requests_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.period_unlock_requests
    ADD CONSTRAINT period_unlock_requests_pkey PRIMARY KEY (id);


--
-- Name: platform_logs platform_logs_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.platform_logs
    ADD CONSTRAINT platform_logs_pkey PRIMARY KEY (id);


--
-- Name: platform_notifications platform_notifications_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.platform_notifications
    ADD CONSTRAINT platform_notifications_pkey PRIMARY KEY (id);


--
-- Name: platform_tenants platform_tenants_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.platform_tenants
    ADD CONSTRAINT platform_tenants_pkey PRIMARY KEY (id);


--
-- Name: platform_tenants platform_tenants_slug_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.platform_tenants
    ADD CONSTRAINT platform_tenants_slug_key UNIQUE (slug);


--
-- Name: post_closing_tasks post_closing_tasks_batch_id_task_key_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.post_closing_tasks
    ADD CONSTRAINT post_closing_tasks_batch_id_task_key_key UNIQUE (batch_id, task_key);


--
-- Name: post_closing_tasks post_closing_tasks_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.post_closing_tasks
    ADD CONSTRAINT post_closing_tasks_pkey PRIMARY KEY (id);


--
-- Name: products products_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.products
    ADD CONSTRAINT products_pkey PRIMARY KEY (id);


--
-- Name: purchase_items purchase_items_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.purchase_items
    ADD CONSTRAINT purchase_items_pkey PRIMARY KEY (id);


--
-- Name: purchases purchases_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.purchases
    ADD CONSTRAINT purchases_pkey PRIMARY KEY (id);


--
-- Name: purchases purchases_tenant_id_purchase_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.purchases
    ADD CONSTRAINT purchases_tenant_id_purchase_number_key UNIQUE (tenant_id, purchase_number);


--
-- Name: receipt_vouchers receipt_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.receipt_vouchers
    ADD CONSTRAINT receipt_vouchers_pkey PRIMARY KEY (id);


--
-- Name: receipt_vouchers receipt_vouchers_tenant_id_receipt_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.receipt_vouchers
    ADD CONSTRAINT receipt_vouchers_tenant_id_receipt_number_key UNIQUE (tenant_id, receipt_number);


--
-- Name: remember_me_tokens remember_me_tokens_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.remember_me_tokens
    ADD CONSTRAINT remember_me_tokens_pkey PRIMARY KEY (id);


--
-- Name: remember_me_tokens remember_me_tokens_selector_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.remember_me_tokens
    ADD CONSTRAINT remember_me_tokens_selector_key UNIQUE (selector);


--
-- Name: services services_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.services
    ADD CONSTRAINT services_pkey PRIMARY KEY (id);


--
-- Name: stock_movements stock_movements_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.stock_movements
    ADD CONSTRAINT stock_movements_pkey PRIMARY KEY (id);


--
-- Name: super_admins super_admins_email_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.super_admins
    ADD CONSTRAINT super_admins_email_key UNIQUE (email);


--
-- Name: super_admins super_admins_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.super_admins
    ADD CONSTRAINT super_admins_pkey PRIMARY KEY (id);


--
-- Name: super_admins super_admins_username_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.super_admins
    ADD CONSTRAINT super_admins_username_key UNIQUE (username);


--
-- Name: supplier_payments supplier_payments_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.supplier_payments
    ADD CONSTRAINT supplier_payments_pkey PRIMARY KEY (id);


--
-- Name: supplier_payments supplier_payments_tenant_id_payment_number_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.supplier_payments
    ADD CONSTRAINT supplier_payments_tenant_id_payment_number_key UNIQUE (tenant_id, payment_number);


--
-- Name: suppliers suppliers_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.suppliers
    ADD CONSTRAINT suppliers_pkey PRIMARY KEY (id);


--
-- Name: system_backups system_backups_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.system_backups
    ADD CONSTRAINT system_backups_pkey PRIMARY KEY (id);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_pkey PRIMARY KEY (id);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_schema_name_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_schema_name_key UNIQUE (schema_name);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_tenant_id_fiscal_year_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_tenant_id_fiscal_year_key UNIQUE (tenant_id, fiscal_year);


--
-- Name: tenants tenants_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.tenants
    ADD CONSTRAINT tenants_pkey PRIMARY KEY (id);


--
-- Name: tenants tenants_slug_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.tenants
    ADD CONSTRAINT tenants_slug_key UNIQUE (slug);


--
-- Name: user_account_audit user_account_audit_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.user_account_audit
    ADD CONSTRAINT user_account_audit_pkey PRIMARY KEY (id);


--
-- Name: user_permission_audit user_permission_audit_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.user_permission_audit
    ADD CONSTRAINT user_permission_audit_pkey PRIMARY KEY (id);


--
-- Name: user_permissions user_permissions_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.user_permissions
    ADD CONSTRAINT user_permissions_pkey PRIMARY KEY (id);


--
-- Name: user_permissions user_permissions_tenant_id_user_id_module_key_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.user_permissions
    ADD CONSTRAINT user_permissions_tenant_id_user_id_module_key_key UNIQUE (tenant_id, user_id, module_key);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: users users_tenant_id_email_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.users
    ADD CONSTRAINT users_tenant_id_email_key UNIQUE (tenant_id, email);


--
-- Name: users users_tenant_id_username_key; Type: CONSTRAINT; Schema: fy_t17_2027; Owner: -
--

ALTER TABLE ONLY fy_t17_2027.users
    ADD CONSTRAINT users_tenant_id_username_key UNIQUE (tenant_id, username);


--
-- Name: accounting_periods accounting_periods_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.accounting_periods
    ADD CONSTRAINT accounting_periods_pkey PRIMARY KEY (id);


--
-- Name: accounting_periods accounting_periods_tenant_id_fiscal_year_period_type_period_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.accounting_periods
    ADD CONSTRAINT accounting_periods_tenant_id_fiscal_year_period_type_period_key UNIQUE (tenant_id, fiscal_year, period_type, period_value);


--
-- Name: accounts accounts_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.accounts
    ADD CONSTRAINT accounts_pkey PRIMARY KEY (id);


--
-- Name: accounts accounts_tenant_id_account_code_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.accounts
    ADD CONSTRAINT accounts_tenant_id_account_code_key UNIQUE (tenant_id, account_code);


--
-- Name: activity_log activity_log_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.activity_log
    ADD CONSTRAINT activity_log_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_approvals annual_closing_approvals_batch_id_approver_type_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_approvals
    ADD CONSTRAINT annual_closing_approvals_batch_id_approver_type_key UNIQUE (batch_id, approver_type);


--
-- Name: annual_closing_approvals annual_closing_approvals_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_approvals
    ADD CONSTRAINT annual_closing_approvals_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_batches annual_closing_batches_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_batches
    ADD CONSTRAINT annual_closing_batches_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_entries annual_closing_entries_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_entries
    ADD CONSTRAINT annual_closing_entries_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_sample_reviews annual_closing_sample_reviews_batch_id_entry_line_id_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_sample_reviews
    ADD CONSTRAINT annual_closing_sample_reviews_batch_id_entry_line_id_key UNIQUE (batch_id, entry_line_id);


--
-- Name: annual_closing_sample_reviews annual_closing_sample_reviews_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_sample_reviews
    ADD CONSTRAINT annual_closing_sample_reviews_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_steps annual_closing_steps_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.annual_closing_steps
    ADD CONSTRAINT annual_closing_steps_pkey PRIMARY KEY (id);


--
-- Name: cash_network_transfers cash_network_transfers_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.cash_network_transfers
    ADD CONSTRAINT cash_network_transfers_pkey PRIMARY KEY (id);


--
-- Name: cash_network_transfers cash_network_transfers_tenant_id_transfer_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.cash_network_transfers
    ADD CONSTRAINT cash_network_transfers_tenant_id_transfer_number_key UNIQUE (tenant_id, transfer_number);


--
-- Name: customer_cars customer_cars_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.customer_cars
    ADD CONSTRAINT customer_cars_pkey PRIMARY KEY (id);


--
-- Name: customer_payments customer_payments_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.customer_payments
    ADD CONSTRAINT customer_payments_pkey PRIMARY KEY (id);


--
-- Name: customers customers_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.customers
    ADD CONSTRAINT customers_pkey PRIMARY KEY (id);


--
-- Name: departments departments_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.departments
    ADD CONSTRAINT departments_pkey PRIMARY KEY (id);


--
-- Name: depreciation_entries depreciation_entries_asset_id_entry_month_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.depreciation_entries
    ADD CONSTRAINT depreciation_entries_asset_id_entry_month_key UNIQUE (asset_id, entry_month);


--
-- Name: depreciation_entries depreciation_entries_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.depreciation_entries
    ADD CONSTRAINT depreciation_entries_pkey PRIMARY KEY (id);


--
-- Name: employee_advances employee_advances_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_advances
    ADD CONSTRAINT employee_advances_pkey PRIMARY KEY (id);


--
-- Name: employee_advances employee_advances_tenant_id_advance_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_advances
    ADD CONSTRAINT employee_advances_tenant_id_advance_number_key UNIQUE (tenant_id, advance_number);


--
-- Name: employee_commissions employee_commissions_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_commissions
    ADD CONSTRAINT employee_commissions_pkey PRIMARY KEY (id);


--
-- Name: employee_penalties employee_penalties_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_penalties
    ADD CONSTRAINT employee_penalties_pkey PRIMARY KEY (id);


--
-- Name: employee_penalties employee_penalties_tenant_id_penalty_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_penalties
    ADD CONSTRAINT employee_penalties_tenant_id_penalty_number_key UNIQUE (tenant_id, penalty_number);


--
-- Name: employee_salary_advance_settlements employee_salary_advance_settlements_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_salary_advance_settlements
    ADD CONSTRAINT employee_salary_advance_settlements_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_payments employee_salary_payments_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_payments employee_salary_payments_tenant_id_employee_id_payroll_mont_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_tenant_id_employee_id_payroll_mont_key UNIQUE (tenant_id, employee_id, payroll_month);


--
-- Name: employee_salary_payments employee_salary_payments_tenant_id_payroll_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_tenant_id_payroll_number_key UNIQUE (tenant_id, payroll_number);


--
-- Name: employee_salary_penalty_settlements employee_salary_penalty_settlements_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employee_salary_penalty_settlements
    ADD CONSTRAINT employee_salary_penalty_settlements_pkey PRIMARY KEY (id);


--
-- Name: employees employees_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employees
    ADD CONSTRAINT employees_pkey PRIMARY KEY (id);


--
-- Name: employees employees_tenant_id_national_id_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.employees
    ADD CONSTRAINT employees_tenant_id_national_id_key UNIQUE (tenant_id, national_id);


--
-- Name: expense_categories expense_categories_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.expense_categories
    ADD CONSTRAINT expense_categories_pkey PRIMARY KEY (id);


--
-- Name: expenses expenses_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.expenses
    ADD CONSTRAINT expenses_pkey PRIMARY KEY (id);


--
-- Name: fixed_asset_categories fixed_asset_categories_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.fixed_asset_categories
    ADD CONSTRAINT fixed_asset_categories_pkey PRIMARY KEY (id);


--
-- Name: fixed_asset_movements fixed_asset_movements_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.fixed_asset_movements
    ADD CONSTRAINT fixed_asset_movements_pkey PRIMARY KEY (id);


--
-- Name: fixed_assets fixed_assets_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.fixed_assets
    ADD CONSTRAINT fixed_assets_pkey PRIMARY KEY (id);


--
-- Name: fixed_assets fixed_assets_tenant_id_asset_code_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.fixed_assets
    ADD CONSTRAINT fixed_assets_tenant_id_asset_code_key UNIQUE (tenant_id, asset_code);


--
-- Name: general_payment_vouchers general_payment_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.general_payment_vouchers
    ADD CONSTRAINT general_payment_vouchers_pkey PRIMARY KEY (id);


--
-- Name: general_payment_vouchers general_payment_vouchers_tenant_id_voucher_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.general_payment_vouchers
    ADD CONSTRAINT general_payment_vouchers_tenant_id_voucher_number_key UNIQUE (tenant_id, voucher_number);


--
-- Name: general_receipt_vouchers general_receipt_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.general_receipt_vouchers
    ADD CONSTRAINT general_receipt_vouchers_pkey PRIMARY KEY (id);


--
-- Name: general_receipt_vouchers general_receipt_vouchers_tenant_id_receipt_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.general_receipt_vouchers
    ADD CONSTRAINT general_receipt_vouchers_tenant_id_receipt_number_key UNIQUE (tenant_id, receipt_number);


--
-- Name: institution_settings institution_settings_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.institution_settings
    ADD CONSTRAINT institution_settings_pkey PRIMARY KEY (id);


--
-- Name: institution_settings institution_settings_tenant_id_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.institution_settings
    ADD CONSTRAINT institution_settings_tenant_id_key UNIQUE (tenant_id);


--
-- Name: inventory_issue_items inventory_issue_items_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.inventory_issue_items
    ADD CONSTRAINT inventory_issue_items_pkey PRIMARY KEY (id);


--
-- Name: inventory_issues inventory_issues_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.inventory_issues
    ADD CONSTRAINT inventory_issues_pkey PRIMARY KEY (id);


--
-- Name: inventory_issues inventory_issues_tenant_id_issue_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.inventory_issues
    ADD CONSTRAINT inventory_issues_tenant_id_issue_number_key UNIQUE (tenant_id, issue_number);


--
-- Name: invoice_items invoice_items_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.invoice_items
    ADD CONSTRAINT invoice_items_pkey PRIMARY KEY (id);


--
-- Name: invoices invoices_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.invoices
    ADD CONSTRAINT invoices_pkey PRIMARY KEY (id);


--
-- Name: invoices invoices_tenant_id_invoice_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.invoices
    ADD CONSTRAINT invoices_tenant_id_invoice_number_key UNIQUE (tenant_id, invoice_number);


--
-- Name: journal_entries journal_entries_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.journal_entries
    ADD CONSTRAINT journal_entries_pkey PRIMARY KEY (id);


--
-- Name: journal_entry_lines journal_entry_lines_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.journal_entry_lines
    ADD CONSTRAINT journal_entry_lines_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: payment_vouchers payment_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.payment_vouchers
    ADD CONSTRAINT payment_vouchers_pkey PRIMARY KEY (id);


--
-- Name: payment_vouchers payment_vouchers_tenant_id_voucher_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.payment_vouchers
    ADD CONSTRAINT payment_vouchers_tenant_id_voucher_number_key UNIQUE (tenant_id, voucher_number);


--
-- Name: period_locks period_locks_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.period_locks
    ADD CONSTRAINT period_locks_pkey PRIMARY KEY (id);


--
-- Name: period_unlock_requests period_unlock_requests_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.period_unlock_requests
    ADD CONSTRAINT period_unlock_requests_pkey PRIMARY KEY (id);


--
-- Name: platform_logs platform_logs_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.platform_logs
    ADD CONSTRAINT platform_logs_pkey PRIMARY KEY (id);


--
-- Name: platform_notifications platform_notifications_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.platform_notifications
    ADD CONSTRAINT platform_notifications_pkey PRIMARY KEY (id);


--
-- Name: platform_tenants platform_tenants_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.platform_tenants
    ADD CONSTRAINT platform_tenants_pkey PRIMARY KEY (id);


--
-- Name: platform_tenants platform_tenants_slug_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.platform_tenants
    ADD CONSTRAINT platform_tenants_slug_key UNIQUE (slug);


--
-- Name: post_closing_tasks post_closing_tasks_batch_id_task_key_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.post_closing_tasks
    ADD CONSTRAINT post_closing_tasks_batch_id_task_key_key UNIQUE (batch_id, task_key);


--
-- Name: post_closing_tasks post_closing_tasks_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.post_closing_tasks
    ADD CONSTRAINT post_closing_tasks_pkey PRIMARY KEY (id);


--
-- Name: products products_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.products
    ADD CONSTRAINT products_pkey PRIMARY KEY (id);


--
-- Name: purchase_items purchase_items_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.purchase_items
    ADD CONSTRAINT purchase_items_pkey PRIMARY KEY (id);


--
-- Name: purchases purchases_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.purchases
    ADD CONSTRAINT purchases_pkey PRIMARY KEY (id);


--
-- Name: purchases purchases_tenant_id_purchase_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.purchases
    ADD CONSTRAINT purchases_tenant_id_purchase_number_key UNIQUE (tenant_id, purchase_number);


--
-- Name: receipt_vouchers receipt_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.receipt_vouchers
    ADD CONSTRAINT receipt_vouchers_pkey PRIMARY KEY (id);


--
-- Name: receipt_vouchers receipt_vouchers_tenant_id_receipt_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.receipt_vouchers
    ADD CONSTRAINT receipt_vouchers_tenant_id_receipt_number_key UNIQUE (tenant_id, receipt_number);


--
-- Name: remember_me_tokens remember_me_tokens_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.remember_me_tokens
    ADD CONSTRAINT remember_me_tokens_pkey PRIMARY KEY (id);


--
-- Name: remember_me_tokens remember_me_tokens_selector_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.remember_me_tokens
    ADD CONSTRAINT remember_me_tokens_selector_key UNIQUE (selector);


--
-- Name: services services_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.services
    ADD CONSTRAINT services_pkey PRIMARY KEY (id);


--
-- Name: stock_movements stock_movements_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.stock_movements
    ADD CONSTRAINT stock_movements_pkey PRIMARY KEY (id);


--
-- Name: super_admins super_admins_email_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.super_admins
    ADD CONSTRAINT super_admins_email_key UNIQUE (email);


--
-- Name: super_admins super_admins_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.super_admins
    ADD CONSTRAINT super_admins_pkey PRIMARY KEY (id);


--
-- Name: super_admins super_admins_username_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.super_admins
    ADD CONSTRAINT super_admins_username_key UNIQUE (username);


--
-- Name: supplier_payments supplier_payments_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.supplier_payments
    ADD CONSTRAINT supplier_payments_pkey PRIMARY KEY (id);


--
-- Name: supplier_payments supplier_payments_tenant_id_payment_number_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.supplier_payments
    ADD CONSTRAINT supplier_payments_tenant_id_payment_number_key UNIQUE (tenant_id, payment_number);


--
-- Name: suppliers suppliers_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.suppliers
    ADD CONSTRAINT suppliers_pkey PRIMARY KEY (id);


--
-- Name: system_backups system_backups_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.system_backups
    ADD CONSTRAINT system_backups_pkey PRIMARY KEY (id);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_pkey PRIMARY KEY (id);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_schema_name_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_schema_name_key UNIQUE (schema_name);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_tenant_id_fiscal_year_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_tenant_id_fiscal_year_key UNIQUE (tenant_id, fiscal_year);


--
-- Name: tenants tenants_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.tenants
    ADD CONSTRAINT tenants_pkey PRIMARY KEY (id);


--
-- Name: tenants tenants_slug_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.tenants
    ADD CONSTRAINT tenants_slug_key UNIQUE (slug);


--
-- Name: user_account_audit user_account_audit_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.user_account_audit
    ADD CONSTRAINT user_account_audit_pkey PRIMARY KEY (id);


--
-- Name: user_permission_audit user_permission_audit_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.user_permission_audit
    ADD CONSTRAINT user_permission_audit_pkey PRIMARY KEY (id);


--
-- Name: user_permissions user_permissions_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.user_permissions
    ADD CONSTRAINT user_permissions_pkey PRIMARY KEY (id);


--
-- Name: user_permissions user_permissions_tenant_id_user_id_module_key_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.user_permissions
    ADD CONSTRAINT user_permissions_tenant_id_user_id_module_key_key UNIQUE (tenant_id, user_id, module_key);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: users users_tenant_id_email_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.users
    ADD CONSTRAINT users_tenant_id_email_key UNIQUE (tenant_id, email);


--
-- Name: users users_tenant_id_username_key; Type: CONSTRAINT; Schema: fy_t18_2027; Owner: -
--

ALTER TABLE ONLY fy_t18_2027.users
    ADD CONSTRAINT users_tenant_id_username_key UNIQUE (tenant_id, username);


--
-- Name: accounting_periods accounting_periods_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.accounting_periods
    ADD CONSTRAINT accounting_periods_pkey PRIMARY KEY (id);


--
-- Name: accounting_periods accounting_periods_tenant_id_fiscal_year_period_type_period_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.accounting_periods
    ADD CONSTRAINT accounting_periods_tenant_id_fiscal_year_period_type_period_key UNIQUE (tenant_id, fiscal_year, period_type, period_value);


--
-- Name: accounts accounts_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.accounts
    ADD CONSTRAINT accounts_pkey PRIMARY KEY (id);


--
-- Name: accounts accounts_tenant_id_account_code_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.accounts
    ADD CONSTRAINT accounts_tenant_id_account_code_key UNIQUE (tenant_id, account_code);


--
-- Name: activity_log activity_log_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.activity_log
    ADD CONSTRAINT activity_log_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_approvals annual_closing_approvals_batch_id_approver_type_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_approvals
    ADD CONSTRAINT annual_closing_approvals_batch_id_approver_type_key UNIQUE (batch_id, approver_type);


--
-- Name: annual_closing_approvals annual_closing_approvals_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_approvals
    ADD CONSTRAINT annual_closing_approvals_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_batches annual_closing_batches_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_batches
    ADD CONSTRAINT annual_closing_batches_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_entries annual_closing_entries_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_entries
    ADD CONSTRAINT annual_closing_entries_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_sample_reviews annual_closing_sample_reviews_batch_id_entry_line_id_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_sample_reviews
    ADD CONSTRAINT annual_closing_sample_reviews_batch_id_entry_line_id_key UNIQUE (batch_id, entry_line_id);


--
-- Name: annual_closing_sample_reviews annual_closing_sample_reviews_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_sample_reviews
    ADD CONSTRAINT annual_closing_sample_reviews_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_steps annual_closing_steps_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.annual_closing_steps
    ADD CONSTRAINT annual_closing_steps_pkey PRIMARY KEY (id);


--
-- Name: cash_network_transfers cash_network_transfers_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.cash_network_transfers
    ADD CONSTRAINT cash_network_transfers_pkey PRIMARY KEY (id);


--
-- Name: cash_network_transfers cash_network_transfers_tenant_id_transfer_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.cash_network_transfers
    ADD CONSTRAINT cash_network_transfers_tenant_id_transfer_number_key UNIQUE (tenant_id, transfer_number);


--
-- Name: customer_cars customer_cars_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.customer_cars
    ADD CONSTRAINT customer_cars_pkey PRIMARY KEY (id);


--
-- Name: customer_payments customer_payments_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.customer_payments
    ADD CONSTRAINT customer_payments_pkey PRIMARY KEY (id);


--
-- Name: customers customers_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.customers
    ADD CONSTRAINT customers_pkey PRIMARY KEY (id);


--
-- Name: departments departments_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.departments
    ADD CONSTRAINT departments_pkey PRIMARY KEY (id);


--
-- Name: depreciation_entries depreciation_entries_asset_id_entry_month_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.depreciation_entries
    ADD CONSTRAINT depreciation_entries_asset_id_entry_month_key UNIQUE (asset_id, entry_month);


--
-- Name: depreciation_entries depreciation_entries_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.depreciation_entries
    ADD CONSTRAINT depreciation_entries_pkey PRIMARY KEY (id);


--
-- Name: employee_advances employee_advances_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_advances
    ADD CONSTRAINT employee_advances_pkey PRIMARY KEY (id);


--
-- Name: employee_advances employee_advances_tenant_id_advance_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_advances
    ADD CONSTRAINT employee_advances_tenant_id_advance_number_key UNIQUE (tenant_id, advance_number);


--
-- Name: employee_commissions employee_commissions_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_commissions
    ADD CONSTRAINT employee_commissions_pkey PRIMARY KEY (id);


--
-- Name: employee_penalties employee_penalties_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_penalties
    ADD CONSTRAINT employee_penalties_pkey PRIMARY KEY (id);


--
-- Name: employee_penalties employee_penalties_tenant_id_penalty_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_penalties
    ADD CONSTRAINT employee_penalties_tenant_id_penalty_number_key UNIQUE (tenant_id, penalty_number);


--
-- Name: employee_salary_advance_settlements employee_salary_advance_settlements_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_salary_advance_settlements
    ADD CONSTRAINT employee_salary_advance_settlements_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_payments employee_salary_payments_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_payments employee_salary_payments_tenant_id_employee_id_payroll_mont_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_tenant_id_employee_id_payroll_mont_key UNIQUE (tenant_id, employee_id, payroll_month);


--
-- Name: employee_salary_payments employee_salary_payments_tenant_id_payroll_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_tenant_id_payroll_number_key UNIQUE (tenant_id, payroll_number);


--
-- Name: employee_salary_penalty_settlements employee_salary_penalty_settlements_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employee_salary_penalty_settlements
    ADD CONSTRAINT employee_salary_penalty_settlements_pkey PRIMARY KEY (id);


--
-- Name: employees employees_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employees
    ADD CONSTRAINT employees_pkey PRIMARY KEY (id);


--
-- Name: employees employees_tenant_id_national_id_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.employees
    ADD CONSTRAINT employees_tenant_id_national_id_key UNIQUE (tenant_id, national_id);


--
-- Name: expense_categories expense_categories_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.expense_categories
    ADD CONSTRAINT expense_categories_pkey PRIMARY KEY (id);


--
-- Name: expenses expenses_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.expenses
    ADD CONSTRAINT expenses_pkey PRIMARY KEY (id);


--
-- Name: fixed_asset_categories fixed_asset_categories_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.fixed_asset_categories
    ADD CONSTRAINT fixed_asset_categories_pkey PRIMARY KEY (id);


--
-- Name: fixed_asset_movements fixed_asset_movements_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.fixed_asset_movements
    ADD CONSTRAINT fixed_asset_movements_pkey PRIMARY KEY (id);


--
-- Name: fixed_assets fixed_assets_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.fixed_assets
    ADD CONSTRAINT fixed_assets_pkey PRIMARY KEY (id);


--
-- Name: fixed_assets fixed_assets_tenant_id_asset_code_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.fixed_assets
    ADD CONSTRAINT fixed_assets_tenant_id_asset_code_key UNIQUE (tenant_id, asset_code);


--
-- Name: general_payment_vouchers general_payment_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.general_payment_vouchers
    ADD CONSTRAINT general_payment_vouchers_pkey PRIMARY KEY (id);


--
-- Name: general_payment_vouchers general_payment_vouchers_tenant_id_voucher_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.general_payment_vouchers
    ADD CONSTRAINT general_payment_vouchers_tenant_id_voucher_number_key UNIQUE (tenant_id, voucher_number);


--
-- Name: general_receipt_vouchers general_receipt_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.general_receipt_vouchers
    ADD CONSTRAINT general_receipt_vouchers_pkey PRIMARY KEY (id);


--
-- Name: general_receipt_vouchers general_receipt_vouchers_tenant_id_receipt_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.general_receipt_vouchers
    ADD CONSTRAINT general_receipt_vouchers_tenant_id_receipt_number_key UNIQUE (tenant_id, receipt_number);


--
-- Name: institution_settings institution_settings_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.institution_settings
    ADD CONSTRAINT institution_settings_pkey PRIMARY KEY (id);


--
-- Name: institution_settings institution_settings_tenant_id_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.institution_settings
    ADD CONSTRAINT institution_settings_tenant_id_key UNIQUE (tenant_id);


--
-- Name: inventory_issue_items inventory_issue_items_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.inventory_issue_items
    ADD CONSTRAINT inventory_issue_items_pkey PRIMARY KEY (id);


--
-- Name: inventory_issues inventory_issues_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.inventory_issues
    ADD CONSTRAINT inventory_issues_pkey PRIMARY KEY (id);


--
-- Name: inventory_issues inventory_issues_tenant_id_issue_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.inventory_issues
    ADD CONSTRAINT inventory_issues_tenant_id_issue_number_key UNIQUE (tenant_id, issue_number);


--
-- Name: invoice_items invoice_items_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.invoice_items
    ADD CONSTRAINT invoice_items_pkey PRIMARY KEY (id);


--
-- Name: invoices invoices_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.invoices
    ADD CONSTRAINT invoices_pkey PRIMARY KEY (id);


--
-- Name: invoices invoices_tenant_id_invoice_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.invoices
    ADD CONSTRAINT invoices_tenant_id_invoice_number_key UNIQUE (tenant_id, invoice_number);


--
-- Name: journal_entries journal_entries_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.journal_entries
    ADD CONSTRAINT journal_entries_pkey PRIMARY KEY (id);


--
-- Name: journal_entry_lines journal_entry_lines_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.journal_entry_lines
    ADD CONSTRAINT journal_entry_lines_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: payment_vouchers payment_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.payment_vouchers
    ADD CONSTRAINT payment_vouchers_pkey PRIMARY KEY (id);


--
-- Name: payment_vouchers payment_vouchers_tenant_id_voucher_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.payment_vouchers
    ADD CONSTRAINT payment_vouchers_tenant_id_voucher_number_key UNIQUE (tenant_id, voucher_number);


--
-- Name: period_locks period_locks_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.period_locks
    ADD CONSTRAINT period_locks_pkey PRIMARY KEY (id);


--
-- Name: period_unlock_requests period_unlock_requests_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.period_unlock_requests
    ADD CONSTRAINT period_unlock_requests_pkey PRIMARY KEY (id);


--
-- Name: platform_logs platform_logs_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.platform_logs
    ADD CONSTRAINT platform_logs_pkey PRIMARY KEY (id);


--
-- Name: platform_notifications platform_notifications_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.platform_notifications
    ADD CONSTRAINT platform_notifications_pkey PRIMARY KEY (id);


--
-- Name: platform_tenants platform_tenants_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.platform_tenants
    ADD CONSTRAINT platform_tenants_pkey PRIMARY KEY (id);


--
-- Name: platform_tenants platform_tenants_slug_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.platform_tenants
    ADD CONSTRAINT platform_tenants_slug_key UNIQUE (slug);


--
-- Name: post_closing_tasks post_closing_tasks_batch_id_task_key_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.post_closing_tasks
    ADD CONSTRAINT post_closing_tasks_batch_id_task_key_key UNIQUE (batch_id, task_key);


--
-- Name: post_closing_tasks post_closing_tasks_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.post_closing_tasks
    ADD CONSTRAINT post_closing_tasks_pkey PRIMARY KEY (id);


--
-- Name: products products_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.products
    ADD CONSTRAINT products_pkey PRIMARY KEY (id);


--
-- Name: purchase_items purchase_items_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.purchase_items
    ADD CONSTRAINT purchase_items_pkey PRIMARY KEY (id);


--
-- Name: purchases purchases_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.purchases
    ADD CONSTRAINT purchases_pkey PRIMARY KEY (id);


--
-- Name: purchases purchases_tenant_id_purchase_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.purchases
    ADD CONSTRAINT purchases_tenant_id_purchase_number_key UNIQUE (tenant_id, purchase_number);


--
-- Name: receipt_vouchers receipt_vouchers_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.receipt_vouchers
    ADD CONSTRAINT receipt_vouchers_pkey PRIMARY KEY (id);


--
-- Name: receipt_vouchers receipt_vouchers_tenant_id_receipt_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.receipt_vouchers
    ADD CONSTRAINT receipt_vouchers_tenant_id_receipt_number_key UNIQUE (tenant_id, receipt_number);


--
-- Name: remember_me_tokens remember_me_tokens_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.remember_me_tokens
    ADD CONSTRAINT remember_me_tokens_pkey PRIMARY KEY (id);


--
-- Name: remember_me_tokens remember_me_tokens_selector_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.remember_me_tokens
    ADD CONSTRAINT remember_me_tokens_selector_key UNIQUE (selector);


--
-- Name: services services_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.services
    ADD CONSTRAINT services_pkey PRIMARY KEY (id);


--
-- Name: stock_movements stock_movements_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.stock_movements
    ADD CONSTRAINT stock_movements_pkey PRIMARY KEY (id);


--
-- Name: super_admins super_admins_email_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.super_admins
    ADD CONSTRAINT super_admins_email_key UNIQUE (email);


--
-- Name: super_admins super_admins_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.super_admins
    ADD CONSTRAINT super_admins_pkey PRIMARY KEY (id);


--
-- Name: super_admins super_admins_username_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.super_admins
    ADD CONSTRAINT super_admins_username_key UNIQUE (username);


--
-- Name: supplier_payments supplier_payments_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.supplier_payments
    ADD CONSTRAINT supplier_payments_pkey PRIMARY KEY (id);


--
-- Name: supplier_payments supplier_payments_tenant_id_payment_number_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.supplier_payments
    ADD CONSTRAINT supplier_payments_tenant_id_payment_number_key UNIQUE (tenant_id, payment_number);


--
-- Name: suppliers suppliers_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.suppliers
    ADD CONSTRAINT suppliers_pkey PRIMARY KEY (id);


--
-- Name: system_backups system_backups_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.system_backups
    ADD CONSTRAINT system_backups_pkey PRIMARY KEY (id);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_pkey PRIMARY KEY (id);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_schema_name_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_schema_name_key UNIQUE (schema_name);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_tenant_id_fiscal_year_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_tenant_id_fiscal_year_key UNIQUE (tenant_id, fiscal_year);


--
-- Name: tenants tenants_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.tenants
    ADD CONSTRAINT tenants_pkey PRIMARY KEY (id);


--
-- Name: tenants tenants_slug_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.tenants
    ADD CONSTRAINT tenants_slug_key UNIQUE (slug);


--
-- Name: user_account_audit user_account_audit_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.user_account_audit
    ADD CONSTRAINT user_account_audit_pkey PRIMARY KEY (id);


--
-- Name: user_permission_audit user_permission_audit_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.user_permission_audit
    ADD CONSTRAINT user_permission_audit_pkey PRIMARY KEY (id);


--
-- Name: user_permissions user_permissions_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.user_permissions
    ADD CONSTRAINT user_permissions_pkey PRIMARY KEY (id);


--
-- Name: user_permissions user_permissions_tenant_id_user_id_module_key_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.user_permissions
    ADD CONSTRAINT user_permissions_tenant_id_user_id_module_key_key UNIQUE (tenant_id, user_id, module_key);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: users users_tenant_id_email_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.users
    ADD CONSTRAINT users_tenant_id_email_key UNIQUE (tenant_id, email);


--
-- Name: users users_tenant_id_username_key; Type: CONSTRAINT; Schema: fy_t4_2027; Owner: -
--

ALTER TABLE ONLY fy_t4_2027.users
    ADD CONSTRAINT users_tenant_id_username_key UNIQUE (tenant_id, username);


--
-- Name: accounting_periods accounting_periods_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounting_periods
    ADD CONSTRAINT accounting_periods_pkey PRIMARY KEY (id);


--
-- Name: accounts accounts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounts
    ADD CONSTRAINT accounts_pkey PRIMARY KEY (id);


--
-- Name: activity_log activity_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.activity_log
    ADD CONSTRAINT activity_log_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_approvals annual_closing_approvals_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_approvals
    ADD CONSTRAINT annual_closing_approvals_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_batches annual_closing_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_batches
    ADD CONSTRAINT annual_closing_batches_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_entries annual_closing_entries_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_entries
    ADD CONSTRAINT annual_closing_entries_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_sample_reviews annual_closing_sample_reviews_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_sample_reviews
    ADD CONSTRAINT annual_closing_sample_reviews_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_steps annual_closing_steps_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_steps
    ADD CONSTRAINT annual_closing_steps_pkey PRIMARY KEY (id);


--
-- Name: cash_network_transfers cash_network_transfers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cash_network_transfers
    ADD CONSTRAINT cash_network_transfers_pkey PRIMARY KEY (id);


--
-- Name: customer_cars customer_cars_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_cars
    ADD CONSTRAINT customer_cars_pkey PRIMARY KEY (id);


--
-- Name: customer_payments customer_payments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_payments
    ADD CONSTRAINT customer_payments_pkey PRIMARY KEY (id);


--
-- Name: customers customers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers
    ADD CONSTRAINT customers_pkey PRIMARY KEY (id);


--
-- Name: departments departments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.departments
    ADD CONSTRAINT departments_pkey PRIMARY KEY (id);


--
-- Name: depreciation_entries depreciation_entries_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.depreciation_entries
    ADD CONSTRAINT depreciation_entries_pkey PRIMARY KEY (id);


--
-- Name: employee_advances employee_advances_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_advances
    ADD CONSTRAINT employee_advances_pkey PRIMARY KEY (id);


--
-- Name: employee_commissions employee_commissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_commissions
    ADD CONSTRAINT employee_commissions_pkey PRIMARY KEY (id);


--
-- Name: employee_penalties employee_penalties_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_penalties
    ADD CONSTRAINT employee_penalties_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_advance_settlements employee_salary_advance_settlements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_advance_settlements
    ADD CONSTRAINT employee_salary_advance_settlements_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_payments employee_salary_payments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_payments
    ADD CONSTRAINT employee_salary_payments_pkey PRIMARY KEY (id);


--
-- Name: employee_salary_penalty_settlements employee_salary_penalty_settlements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_penalty_settlements
    ADD CONSTRAINT employee_salary_penalty_settlements_pkey PRIMARY KEY (id);


--
-- Name: employees employees_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_pkey PRIMARY KEY (id);


--
-- Name: expense_categories expense_categories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.expense_categories
    ADD CONSTRAINT expense_categories_pkey PRIMARY KEY (id);


--
-- Name: expenses expenses_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.expenses
    ADD CONSTRAINT expenses_pkey PRIMARY KEY (id);


--
-- Name: fiscal_year_summary fiscal_year_summary_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_year_summary
    ADD CONSTRAINT fiscal_year_summary_pkey PRIMARY KEY (id);


--
-- Name: fixed_asset_categories fixed_asset_categories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_asset_categories
    ADD CONSTRAINT fixed_asset_categories_pkey PRIMARY KEY (id);


--
-- Name: fixed_asset_movements fixed_asset_movements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_asset_movements
    ADD CONSTRAINT fixed_asset_movements_pkey PRIMARY KEY (id);


--
-- Name: fixed_assets fixed_assets_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_assets
    ADD CONSTRAINT fixed_assets_pkey PRIMARY KEY (id);


--
-- Name: general_payment_vouchers general_payment_vouchers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_payment_vouchers
    ADD CONSTRAINT general_payment_vouchers_pkey PRIMARY KEY (id);


--
-- Name: general_receipt_vouchers general_receipt_vouchers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_receipt_vouchers
    ADD CONSTRAINT general_receipt_vouchers_pkey PRIMARY KEY (id);


--
-- Name: impersonation_log impersonation_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.impersonation_log
    ADD CONSTRAINT impersonation_log_pkey PRIMARY KEY (id);


--
-- Name: institution_settings institution_settings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.institution_settings
    ADD CONSTRAINT institution_settings_pkey PRIMARY KEY (id);


--
-- Name: inventory_issue_items inventory_issue_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_issue_items
    ADD CONSTRAINT inventory_issue_items_pkey PRIMARY KEY (id);


--
-- Name: inventory_issues inventory_issues_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_issues
    ADD CONSTRAINT inventory_issues_pkey PRIMARY KEY (id);


--
-- Name: invoice_items invoice_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoice_items
    ADD CONSTRAINT invoice_items_pkey PRIMARY KEY (id);


--
-- Name: invoices invoices_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT invoices_pkey PRIMARY KEY (id);


--
-- Name: journal_entries journal_entries_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_entries
    ADD CONSTRAINT journal_entries_pkey PRIMARY KEY (id);


--
-- Name: journal_entry_lines journal_entry_lines_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_entry_lines
    ADD CONSTRAINT journal_entry_lines_pkey PRIMARY KEY (id);


--
-- Name: migration_tracker migration_tracker_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migration_tracker
    ADD CONSTRAINT migration_tracker_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: payment_vouchers payment_vouchers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_vouchers
    ADD CONSTRAINT payment_vouchers_pkey PRIMARY KEY (id);


--
-- Name: period_locks period_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.period_locks
    ADD CONSTRAINT period_locks_pkey PRIMARY KEY (id);


--
-- Name: period_unlock_requests period_unlock_requests_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.period_unlock_requests
    ADD CONSTRAINT period_unlock_requests_pkey PRIMARY KEY (id);


--
-- Name: platform_logs platform_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.platform_logs
    ADD CONSTRAINT platform_logs_pkey PRIMARY KEY (id);


--
-- Name: platform_notifications platform_notifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.platform_notifications
    ADD CONSTRAINT platform_notifications_pkey PRIMARY KEY (id);


--
-- Name: platform_tenants platform_tenants_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.platform_tenants
    ADD CONSTRAINT platform_tenants_pkey PRIMARY KEY (id);


--
-- Name: platform_tenants platform_tenants_slug_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.platform_tenants
    ADD CONSTRAINT platform_tenants_slug_key UNIQUE (slug);


--
-- Name: post_closing_tasks post_closing_tasks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.post_closing_tasks
    ADD CONSTRAINT post_closing_tasks_pkey PRIMARY KEY (id);


--
-- Name: products products_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.products
    ADD CONSTRAINT products_pkey PRIMARY KEY (id);


--
-- Name: purchase_items purchase_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_items
    ADD CONSTRAINT purchase_items_pkey PRIMARY KEY (id);


--
-- Name: purchases purchases_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchases
    ADD CONSTRAINT purchases_pkey PRIMARY KEY (id);


--
-- Name: receipt_vouchers receipt_vouchers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receipt_vouchers
    ADD CONSTRAINT receipt_vouchers_pkey PRIMARY KEY (id);


--
-- Name: remember_me_tokens remember_me_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.remember_me_tokens
    ADD CONSTRAINT remember_me_tokens_pkey PRIMARY KEY (id);


--
-- Name: remember_me_tokens remember_me_tokens_selector_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.remember_me_tokens
    ADD CONSTRAINT remember_me_tokens_selector_key UNIQUE (selector);


--
-- Name: schema_snapshots schema_snapshots_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schema_snapshots
    ADD CONSTRAINT schema_snapshots_pkey PRIMARY KEY (id);


--
-- Name: security_events security_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events
    ADD CONSTRAINT security_events_pkey PRIMARY KEY (id);


--
-- Name: services services_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.services
    ADD CONSTRAINT services_pkey PRIMARY KEY (id);


--
-- Name: stock_movements stock_movements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_movements
    ADD CONSTRAINT stock_movements_pkey PRIMARY KEY (id);


--
-- Name: super_admin_sessions super_admin_sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.super_admin_sessions
    ADD CONSTRAINT super_admin_sessions_pkey PRIMARY KEY (id);


--
-- Name: super_admins super_admins_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.super_admins
    ADD CONSTRAINT super_admins_email_key UNIQUE (email);


--
-- Name: super_admins super_admins_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.super_admins
    ADD CONSTRAINT super_admins_pkey PRIMARY KEY (id);


--
-- Name: super_admins super_admins_username_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.super_admins
    ADD CONSTRAINT super_admins_username_key UNIQUE (username);


--
-- Name: supplier_payments supplier_payments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_payments
    ADD CONSTRAINT supplier_payments_pkey PRIMARY KEY (id);


--
-- Name: suppliers suppliers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suppliers
    ADD CONSTRAINT suppliers_pkey PRIMARY KEY (id);


--
-- Name: system_backups system_backups_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.system_backups
    ADD CONSTRAINT system_backups_pkey PRIMARY KEY (id);


--
-- Name: tenant_fiscal_schemas tenant_fiscal_schemas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tenant_fiscal_schemas
    ADD CONSTRAINT tenant_fiscal_schemas_pkey PRIMARY KEY (id);


--
-- Name: tenant_storage_usage tenant_storage_usage_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tenant_storage_usage
    ADD CONSTRAINT tenant_storage_usage_pkey PRIMARY KEY (id);


--
-- Name: tenants tenants_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tenants
    ADD CONSTRAINT tenants_pkey PRIMARY KEY (id);


--
-- Name: annual_closing_approvals unique_batch_approval; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_approvals
    ADD CONSTRAINT unique_batch_approval UNIQUE (batch_id, approver_type);


--
-- Name: annual_closing_sample_reviews unique_batch_line_review; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_sample_reviews
    ADD CONSTRAINT unique_batch_line_review UNIQUE (batch_id, entry_line_id);


--
-- Name: post_closing_tasks unique_batch_task; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.post_closing_tasks
    ADD CONSTRAINT unique_batch_task UNIQUE (batch_id, task_key);


--
-- Name: fiscal_year_summary unique_tenant_fiscal_year; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_year_summary
    ADD CONSTRAINT unique_tenant_fiscal_year UNIQUE (tenant_id, fiscal_year);


--
-- Name: accounting_periods unique_tenant_period; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounting_periods
    ADD CONSTRAINT unique_tenant_period UNIQUE (tenant_id, fiscal_year, period_type, period_value);


--
-- Name: accounts uq_accounts_tenant_code; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounts
    ADD CONSTRAINT uq_accounts_tenant_code UNIQUE (tenant_id, account_code);


--
-- Name: cash_network_transfers uq_cash_network_transfers_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cash_network_transfers
    ADD CONSTRAINT uq_cash_network_transfers_tenant_number UNIQUE (tenant_id, transfer_number);


--
-- Name: depreciation_entries uq_depreciation_entries_asset_month; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.depreciation_entries
    ADD CONSTRAINT uq_depreciation_entries_asset_month UNIQUE (asset_id, entry_month);


--
-- Name: employee_advances uq_employee_advances_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_advances
    ADD CONSTRAINT uq_employee_advances_tenant_number UNIQUE (tenant_id, advance_number);


--
-- Name: employee_penalties uq_employee_penalties_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_penalties
    ADD CONSTRAINT uq_employee_penalties_tenant_number UNIQUE (tenant_id, penalty_number);


--
-- Name: employee_salary_payments uq_employee_salary_payments_tenant_employee_month; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_payments
    ADD CONSTRAINT uq_employee_salary_payments_tenant_employee_month UNIQUE (tenant_id, employee_id, payroll_month);


--
-- Name: employee_salary_payments uq_employee_salary_payments_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_payments
    ADD CONSTRAINT uq_employee_salary_payments_tenant_number UNIQUE (tenant_id, payroll_number);


--
-- Name: employees uq_employees_tenant_national_id; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT uq_employees_tenant_national_id UNIQUE (tenant_id, national_id);


--
-- Name: fixed_assets uq_fixed_assets_tenant_code; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_assets
    ADD CONSTRAINT uq_fixed_assets_tenant_code UNIQUE (tenant_id, asset_code);


--
-- Name: general_payment_vouchers uq_general_payment_vouchers_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_payment_vouchers
    ADD CONSTRAINT uq_general_payment_vouchers_tenant_number UNIQUE (tenant_id, voucher_number);


--
-- Name: general_receipt_vouchers uq_general_receipt_vouchers_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_receipt_vouchers
    ADD CONSTRAINT uq_general_receipt_vouchers_tenant_number UNIQUE (tenant_id, receipt_number);


--
-- Name: institution_settings uq_institution_settings_tenant; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.institution_settings
    ADD CONSTRAINT uq_institution_settings_tenant UNIQUE (tenant_id);


--
-- Name: inventory_issues uq_inventory_issues_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_issues
    ADD CONSTRAINT uq_inventory_issues_tenant_number UNIQUE (tenant_id, issue_number);


--
-- Name: invoices uq_invoices_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT uq_invoices_tenant_number UNIQUE (tenant_id, invoice_number);


--
-- Name: payment_vouchers uq_payment_vouchers_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_vouchers
    ADD CONSTRAINT uq_payment_vouchers_tenant_number UNIQUE (tenant_id, voucher_number);


--
-- Name: purchases uq_purchases_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchases
    ADD CONSTRAINT uq_purchases_tenant_number UNIQUE (tenant_id, purchase_number);


--
-- Name: receipt_vouchers uq_receipt_vouchers_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receipt_vouchers
    ADD CONSTRAINT uq_receipt_vouchers_tenant_number UNIQUE (tenant_id, receipt_number);


--
-- Name: supplier_payments uq_supplier_payments_tenant_number; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_payments
    ADD CONSTRAINT uq_supplier_payments_tenant_number UNIQUE (tenant_id, payment_number);


--
-- Name: tenant_fiscal_schemas uq_tenant_fiscal_schemas_name; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tenant_fiscal_schemas
    ADD CONSTRAINT uq_tenant_fiscal_schemas_name UNIQUE (schema_name);


--
-- Name: tenant_fiscal_schemas uq_tenant_fiscal_schemas_tenant_year; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tenant_fiscal_schemas
    ADD CONSTRAINT uq_tenant_fiscal_schemas_tenant_year UNIQUE (tenant_id, fiscal_year);


--
-- Name: tenants uq_tenants_slug; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tenants
    ADD CONSTRAINT uq_tenants_slug UNIQUE (slug);


--
-- Name: user_permissions uq_user_permissions_tenant_user_module; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_permissions
    ADD CONSTRAINT uq_user_permissions_tenant_user_module UNIQUE (tenant_id, user_id, module_key);


--
-- Name: users uq_users_tenant_email; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT uq_users_tenant_email UNIQUE (tenant_id, email);


--
-- Name: users uq_users_tenant_username; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT uq_users_tenant_username UNIQUE (tenant_id, username);


--
-- Name: user_account_audit user_account_audit_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_account_audit
    ADD CONSTRAINT user_account_audit_pkey PRIMARY KEY (id);


--
-- Name: user_permission_audit user_permission_audit_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_permission_audit
    ADD CONSTRAINT user_permission_audit_pkey PRIMARY KEY (id);


--
-- Name: user_permissions user_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_permissions
    ADD CONSTRAINT user_permissions_pkey PRIMARY KEY (id);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: accounting_periods_start_date_end_date_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX accounting_periods_start_date_end_date_idx ON fy_t16_2027.accounting_periods USING btree (start_date, end_date);


--
-- Name: accounting_periods_tenant_id_fiscal_year_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_fiscal_year_idx ON fy_t16_2027.accounting_periods USING btree (tenant_id, fiscal_year);


--
-- Name: accounting_periods_tenant_id_fiscal_year_idx1; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_fiscal_year_idx1 ON fy_t16_2027.accounting_periods USING btree (tenant_id, fiscal_year);


--
-- Name: accounting_periods_tenant_id_status_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_status_idx ON fy_t16_2027.accounting_periods USING btree (tenant_id, status);


--
-- Name: activity_log_request_id_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX activity_log_request_id_idx ON fy_t16_2027.activity_log USING btree (request_id);


--
-- Name: activity_log_tenant_id_action_created_at_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_action_created_at_idx ON fy_t16_2027.activity_log USING btree (tenant_id, action, created_at DESC);


--
-- Name: activity_log_tenant_id_created_at_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_created_at_idx ON fy_t16_2027.activity_log USING btree (tenant_id, created_at DESC);


--
-- Name: activity_log_tenant_id_entity_type_entity_id_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_entity_type_entity_id_idx ON fy_t16_2027.activity_log USING btree (tenant_id, entity_type, entity_id);


--
-- Name: activity_log_tenant_id_module_created_at_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_module_created_at_idx ON fy_t16_2027.activity_log USING btree (tenant_id, module, created_at DESC);


--
-- Name: activity_log_tenant_id_user_id_created_at_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_user_id_created_at_idx ON fy_t16_2027.activity_log USING btree (tenant_id, user_id, created_at DESC);


--
-- Name: annual_closing_approvals_batch_id_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX annual_closing_approvals_batch_id_idx ON fy_t16_2027.annual_closing_approvals USING btree (batch_id);


--
-- Name: annual_closing_approvals_super_admin_id_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX annual_closing_approvals_super_admin_id_idx ON fy_t16_2027.annual_closing_approvals USING btree (super_admin_id);


--
-- Name: annual_closing_batches_tenant_id_fiscal_year_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE UNIQUE INDEX annual_closing_batches_tenant_id_fiscal_year_idx ON fy_t16_2027.annual_closing_batches USING btree (tenant_id, fiscal_year);


--
-- Name: depreciation_entries_asset_id_entry_month_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX depreciation_entries_asset_id_entry_month_idx ON fy_t16_2027.depreciation_entries USING btree (asset_id, entry_month);


--
-- Name: fixed_asset_categories_tenant_id_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX fixed_asset_categories_tenant_id_idx ON fy_t16_2027.fixed_asset_categories USING btree (tenant_id);


--
-- Name: fixed_assets_asset_code_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX fixed_assets_asset_code_idx ON fy_t16_2027.fixed_assets USING btree (asset_code);


--
-- Name: fixed_assets_tenant_id_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX fixed_assets_tenant_id_idx ON fy_t16_2027.fixed_assets USING btree (tenant_id);


--
-- Name: journal_entry_lines_branch_id_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX journal_entry_lines_branch_id_idx ON fy_t16_2027.journal_entry_lines USING btree (branch_id);


--
-- Name: journal_entry_lines_cost_center_id_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX journal_entry_lines_cost_center_id_idx ON fy_t16_2027.journal_entry_lines USING btree (cost_center_id);


--
-- Name: period_locks_tenant_id_period_type_period_value_fiscal_year_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE UNIQUE INDEX period_locks_tenant_id_period_type_period_value_fiscal_year_idx ON fy_t16_2027.period_locks USING btree (tenant_id, period_type, period_value, fiscal_year);


--
-- Name: platform_logs_action_created_at_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX platform_logs_action_created_at_idx ON fy_t16_2027.platform_logs USING btree (action, created_at DESC);


--
-- Name: platform_logs_created_at_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX platform_logs_created_at_idx ON fy_t16_2027.platform_logs USING btree (created_at DESC);


--
-- Name: platform_logs_super_admin_id_created_at_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX platform_logs_super_admin_id_created_at_idx ON fy_t16_2027.platform_logs USING btree (super_admin_id, created_at DESC);


--
-- Name: platform_logs_target_type_target_id_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX platform_logs_target_type_target_id_idx ON fy_t16_2027.platform_logs USING btree (target_type, target_id);


--
-- Name: platform_notifications_tenant_id_is_read_created_at_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX platform_notifications_tenant_id_is_read_created_at_idx ON fy_t16_2027.platform_notifications USING btree (tenant_id, is_read, created_at DESC);


--
-- Name: platform_tenants_slug_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX platform_tenants_slug_idx ON fy_t16_2027.platform_tenants USING btree (slug);


--
-- Name: platform_tenants_status_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX platform_tenants_status_idx ON fy_t16_2027.platform_tenants USING btree (status);


--
-- Name: platform_tenants_subscription_end_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX platform_tenants_subscription_end_idx ON fy_t16_2027.platform_tenants USING btree (subscription_end);


--
-- Name: super_admins_email_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX super_admins_email_idx ON fy_t16_2027.super_admins USING btree (email);


--
-- Name: super_admins_is_active_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX super_admins_is_active_idx ON fy_t16_2027.super_admins USING btree (is_active);


--
-- Name: super_admins_username_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX super_admins_username_idx ON fy_t16_2027.super_admins USING btree (username);


--
-- Name: tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx; Type: INDEX; Schema: fy_t16_2027; Owner: -
--

CREATE INDEX tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx ON fy_t16_2027.tenant_fiscal_schemas USING btree (tenant_id, fiscal_year, is_active, status);


--
-- Name: accounting_periods_start_date_end_date_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX accounting_periods_start_date_end_date_idx ON fy_t17_2027.accounting_periods USING btree (start_date, end_date);


--
-- Name: accounting_periods_tenant_id_fiscal_year_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_fiscal_year_idx ON fy_t17_2027.accounting_periods USING btree (tenant_id, fiscal_year);


--
-- Name: accounting_periods_tenant_id_fiscal_year_idx1; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_fiscal_year_idx1 ON fy_t17_2027.accounting_periods USING btree (tenant_id, fiscal_year);


--
-- Name: accounting_periods_tenant_id_status_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_status_idx ON fy_t17_2027.accounting_periods USING btree (tenant_id, status);


--
-- Name: activity_log_request_id_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX activity_log_request_id_idx ON fy_t17_2027.activity_log USING btree (request_id);


--
-- Name: activity_log_tenant_id_action_created_at_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_action_created_at_idx ON fy_t17_2027.activity_log USING btree (tenant_id, action, created_at DESC);


--
-- Name: activity_log_tenant_id_created_at_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_created_at_idx ON fy_t17_2027.activity_log USING btree (tenant_id, created_at DESC);


--
-- Name: activity_log_tenant_id_entity_type_entity_id_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_entity_type_entity_id_idx ON fy_t17_2027.activity_log USING btree (tenant_id, entity_type, entity_id);


--
-- Name: activity_log_tenant_id_module_created_at_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_module_created_at_idx ON fy_t17_2027.activity_log USING btree (tenant_id, module, created_at DESC);


--
-- Name: activity_log_tenant_id_user_id_created_at_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_user_id_created_at_idx ON fy_t17_2027.activity_log USING btree (tenant_id, user_id, created_at DESC);


--
-- Name: annual_closing_approvals_batch_id_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX annual_closing_approvals_batch_id_idx ON fy_t17_2027.annual_closing_approvals USING btree (batch_id);


--
-- Name: annual_closing_approvals_super_admin_id_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX annual_closing_approvals_super_admin_id_idx ON fy_t17_2027.annual_closing_approvals USING btree (super_admin_id);


--
-- Name: annual_closing_batches_tenant_id_fiscal_year_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE UNIQUE INDEX annual_closing_batches_tenant_id_fiscal_year_idx ON fy_t17_2027.annual_closing_batches USING btree (tenant_id, fiscal_year);


--
-- Name: depreciation_entries_asset_id_entry_month_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX depreciation_entries_asset_id_entry_month_idx ON fy_t17_2027.depreciation_entries USING btree (asset_id, entry_month);


--
-- Name: fixed_asset_categories_tenant_id_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX fixed_asset_categories_tenant_id_idx ON fy_t17_2027.fixed_asset_categories USING btree (tenant_id);


--
-- Name: fixed_assets_asset_code_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX fixed_assets_asset_code_idx ON fy_t17_2027.fixed_assets USING btree (asset_code);


--
-- Name: fixed_assets_tenant_id_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX fixed_assets_tenant_id_idx ON fy_t17_2027.fixed_assets USING btree (tenant_id);


--
-- Name: journal_entry_lines_branch_id_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX journal_entry_lines_branch_id_idx ON fy_t17_2027.journal_entry_lines USING btree (branch_id);


--
-- Name: journal_entry_lines_cost_center_id_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX journal_entry_lines_cost_center_id_idx ON fy_t17_2027.journal_entry_lines USING btree (cost_center_id);


--
-- Name: period_locks_tenant_id_period_type_period_value_fiscal_year_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE UNIQUE INDEX period_locks_tenant_id_period_type_period_value_fiscal_year_idx ON fy_t17_2027.period_locks USING btree (tenant_id, period_type, period_value, fiscal_year);


--
-- Name: platform_logs_action_created_at_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX platform_logs_action_created_at_idx ON fy_t17_2027.platform_logs USING btree (action, created_at DESC);


--
-- Name: platform_logs_created_at_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX platform_logs_created_at_idx ON fy_t17_2027.platform_logs USING btree (created_at DESC);


--
-- Name: platform_logs_super_admin_id_created_at_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX platform_logs_super_admin_id_created_at_idx ON fy_t17_2027.platform_logs USING btree (super_admin_id, created_at DESC);


--
-- Name: platform_logs_target_type_target_id_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX platform_logs_target_type_target_id_idx ON fy_t17_2027.platform_logs USING btree (target_type, target_id);


--
-- Name: platform_notifications_tenant_id_is_read_created_at_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX platform_notifications_tenant_id_is_read_created_at_idx ON fy_t17_2027.platform_notifications USING btree (tenant_id, is_read, created_at DESC);


--
-- Name: platform_tenants_slug_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX platform_tenants_slug_idx ON fy_t17_2027.platform_tenants USING btree (slug);


--
-- Name: platform_tenants_status_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX platform_tenants_status_idx ON fy_t17_2027.platform_tenants USING btree (status);


--
-- Name: platform_tenants_subscription_end_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX platform_tenants_subscription_end_idx ON fy_t17_2027.platform_tenants USING btree (subscription_end);


--
-- Name: super_admins_email_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX super_admins_email_idx ON fy_t17_2027.super_admins USING btree (email);


--
-- Name: super_admins_is_active_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX super_admins_is_active_idx ON fy_t17_2027.super_admins USING btree (is_active);


--
-- Name: super_admins_username_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX super_admins_username_idx ON fy_t17_2027.super_admins USING btree (username);


--
-- Name: tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx; Type: INDEX; Schema: fy_t17_2027; Owner: -
--

CREATE INDEX tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx ON fy_t17_2027.tenant_fiscal_schemas USING btree (tenant_id, fiscal_year, is_active, status);


--
-- Name: accounting_periods_start_date_end_date_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX accounting_periods_start_date_end_date_idx ON fy_t18_2027.accounting_periods USING btree (start_date, end_date);


--
-- Name: accounting_periods_tenant_id_fiscal_year_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_fiscal_year_idx ON fy_t18_2027.accounting_periods USING btree (tenant_id, fiscal_year);


--
-- Name: accounting_periods_tenant_id_fiscal_year_idx1; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_fiscal_year_idx1 ON fy_t18_2027.accounting_periods USING btree (tenant_id, fiscal_year);


--
-- Name: accounting_periods_tenant_id_status_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_status_idx ON fy_t18_2027.accounting_periods USING btree (tenant_id, status);


--
-- Name: activity_log_request_id_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX activity_log_request_id_idx ON fy_t18_2027.activity_log USING btree (request_id);


--
-- Name: activity_log_tenant_id_action_created_at_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_action_created_at_idx ON fy_t18_2027.activity_log USING btree (tenant_id, action, created_at DESC);


--
-- Name: activity_log_tenant_id_created_at_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_created_at_idx ON fy_t18_2027.activity_log USING btree (tenant_id, created_at DESC);


--
-- Name: activity_log_tenant_id_entity_type_entity_id_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_entity_type_entity_id_idx ON fy_t18_2027.activity_log USING btree (tenant_id, entity_type, entity_id);


--
-- Name: activity_log_tenant_id_module_created_at_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_module_created_at_idx ON fy_t18_2027.activity_log USING btree (tenant_id, module, created_at DESC);


--
-- Name: activity_log_tenant_id_user_id_created_at_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_user_id_created_at_idx ON fy_t18_2027.activity_log USING btree (tenant_id, user_id, created_at DESC);


--
-- Name: annual_closing_approvals_batch_id_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX annual_closing_approvals_batch_id_idx ON fy_t18_2027.annual_closing_approvals USING btree (batch_id);


--
-- Name: annual_closing_approvals_super_admin_id_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX annual_closing_approvals_super_admin_id_idx ON fy_t18_2027.annual_closing_approvals USING btree (super_admin_id);


--
-- Name: annual_closing_batches_tenant_id_fiscal_year_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE UNIQUE INDEX annual_closing_batches_tenant_id_fiscal_year_idx ON fy_t18_2027.annual_closing_batches USING btree (tenant_id, fiscal_year);


--
-- Name: depreciation_entries_asset_id_entry_month_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX depreciation_entries_asset_id_entry_month_idx ON fy_t18_2027.depreciation_entries USING btree (asset_id, entry_month);


--
-- Name: fixed_asset_categories_tenant_id_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX fixed_asset_categories_tenant_id_idx ON fy_t18_2027.fixed_asset_categories USING btree (tenant_id);


--
-- Name: fixed_assets_asset_code_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX fixed_assets_asset_code_idx ON fy_t18_2027.fixed_assets USING btree (asset_code);


--
-- Name: fixed_assets_tenant_id_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX fixed_assets_tenant_id_idx ON fy_t18_2027.fixed_assets USING btree (tenant_id);


--
-- Name: journal_entry_lines_branch_id_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX journal_entry_lines_branch_id_idx ON fy_t18_2027.journal_entry_lines USING btree (branch_id);


--
-- Name: journal_entry_lines_cost_center_id_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX journal_entry_lines_cost_center_id_idx ON fy_t18_2027.journal_entry_lines USING btree (cost_center_id);


--
-- Name: period_locks_tenant_id_period_type_period_value_fiscal_year_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE UNIQUE INDEX period_locks_tenant_id_period_type_period_value_fiscal_year_idx ON fy_t18_2027.period_locks USING btree (tenant_id, period_type, period_value, fiscal_year);


--
-- Name: platform_logs_action_created_at_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX platform_logs_action_created_at_idx ON fy_t18_2027.platform_logs USING btree (action, created_at DESC);


--
-- Name: platform_logs_created_at_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX platform_logs_created_at_idx ON fy_t18_2027.platform_logs USING btree (created_at DESC);


--
-- Name: platform_logs_super_admin_id_created_at_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX platform_logs_super_admin_id_created_at_idx ON fy_t18_2027.platform_logs USING btree (super_admin_id, created_at DESC);


--
-- Name: platform_logs_target_type_target_id_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX platform_logs_target_type_target_id_idx ON fy_t18_2027.platform_logs USING btree (target_type, target_id);


--
-- Name: platform_notifications_tenant_id_is_read_created_at_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX platform_notifications_tenant_id_is_read_created_at_idx ON fy_t18_2027.platform_notifications USING btree (tenant_id, is_read, created_at DESC);


--
-- Name: platform_tenants_slug_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX platform_tenants_slug_idx ON fy_t18_2027.platform_tenants USING btree (slug);


--
-- Name: platform_tenants_status_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX platform_tenants_status_idx ON fy_t18_2027.platform_tenants USING btree (status);


--
-- Name: platform_tenants_subscription_end_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX platform_tenants_subscription_end_idx ON fy_t18_2027.platform_tenants USING btree (subscription_end);


--
-- Name: super_admins_email_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX super_admins_email_idx ON fy_t18_2027.super_admins USING btree (email);


--
-- Name: super_admins_is_active_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX super_admins_is_active_idx ON fy_t18_2027.super_admins USING btree (is_active);


--
-- Name: super_admins_username_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX super_admins_username_idx ON fy_t18_2027.super_admins USING btree (username);


--
-- Name: tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx; Type: INDEX; Schema: fy_t18_2027; Owner: -
--

CREATE INDEX tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx ON fy_t18_2027.tenant_fiscal_schemas USING btree (tenant_id, fiscal_year, is_active, status);


--
-- Name: accounting_periods_start_date_end_date_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX accounting_periods_start_date_end_date_idx ON fy_t4_2027.accounting_periods USING btree (start_date, end_date);


--
-- Name: accounting_periods_tenant_id_fiscal_year_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_fiscal_year_idx ON fy_t4_2027.accounting_periods USING btree (tenant_id, fiscal_year);


--
-- Name: accounting_periods_tenant_id_fiscal_year_idx1; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_fiscal_year_idx1 ON fy_t4_2027.accounting_periods USING btree (tenant_id, fiscal_year);


--
-- Name: accounting_periods_tenant_id_status_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX accounting_periods_tenant_id_status_idx ON fy_t4_2027.accounting_periods USING btree (tenant_id, status);


--
-- Name: activity_log_request_id_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX activity_log_request_id_idx ON fy_t4_2027.activity_log USING btree (request_id);


--
-- Name: activity_log_tenant_id_action_created_at_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_action_created_at_idx ON fy_t4_2027.activity_log USING btree (tenant_id, action, created_at DESC);


--
-- Name: activity_log_tenant_id_created_at_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_created_at_idx ON fy_t4_2027.activity_log USING btree (tenant_id, created_at DESC);


--
-- Name: activity_log_tenant_id_entity_type_entity_id_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_entity_type_entity_id_idx ON fy_t4_2027.activity_log USING btree (tenant_id, entity_type, entity_id);


--
-- Name: activity_log_tenant_id_module_created_at_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_module_created_at_idx ON fy_t4_2027.activity_log USING btree (tenant_id, module, created_at DESC);


--
-- Name: activity_log_tenant_id_user_id_created_at_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX activity_log_tenant_id_user_id_created_at_idx ON fy_t4_2027.activity_log USING btree (tenant_id, user_id, created_at DESC);


--
-- Name: annual_closing_approvals_batch_id_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX annual_closing_approvals_batch_id_idx ON fy_t4_2027.annual_closing_approvals USING btree (batch_id);


--
-- Name: annual_closing_approvals_super_admin_id_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX annual_closing_approvals_super_admin_id_idx ON fy_t4_2027.annual_closing_approvals USING btree (super_admin_id);


--
-- Name: annual_closing_batches_tenant_id_fiscal_year_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE UNIQUE INDEX annual_closing_batches_tenant_id_fiscal_year_idx ON fy_t4_2027.annual_closing_batches USING btree (tenant_id, fiscal_year);


--
-- Name: depreciation_entries_asset_id_entry_month_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX depreciation_entries_asset_id_entry_month_idx ON fy_t4_2027.depreciation_entries USING btree (asset_id, entry_month);


--
-- Name: fixed_asset_categories_tenant_id_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX fixed_asset_categories_tenant_id_idx ON fy_t4_2027.fixed_asset_categories USING btree (tenant_id);


--
-- Name: fixed_assets_asset_code_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX fixed_assets_asset_code_idx ON fy_t4_2027.fixed_assets USING btree (asset_code);


--
-- Name: fixed_assets_tenant_id_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX fixed_assets_tenant_id_idx ON fy_t4_2027.fixed_assets USING btree (tenant_id);


--
-- Name: journal_entry_lines_branch_id_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX journal_entry_lines_branch_id_idx ON fy_t4_2027.journal_entry_lines USING btree (branch_id);


--
-- Name: journal_entry_lines_cost_center_id_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX journal_entry_lines_cost_center_id_idx ON fy_t4_2027.journal_entry_lines USING btree (cost_center_id);


--
-- Name: period_locks_tenant_id_period_type_period_value_fiscal_year_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE UNIQUE INDEX period_locks_tenant_id_period_type_period_value_fiscal_year_idx ON fy_t4_2027.period_locks USING btree (tenant_id, period_type, period_value, fiscal_year);


--
-- Name: platform_logs_action_created_at_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX platform_logs_action_created_at_idx ON fy_t4_2027.platform_logs USING btree (action, created_at DESC);


--
-- Name: platform_logs_created_at_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX platform_logs_created_at_idx ON fy_t4_2027.platform_logs USING btree (created_at DESC);


--
-- Name: platform_logs_super_admin_id_created_at_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX platform_logs_super_admin_id_created_at_idx ON fy_t4_2027.platform_logs USING btree (super_admin_id, created_at DESC);


--
-- Name: platform_logs_target_type_target_id_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX platform_logs_target_type_target_id_idx ON fy_t4_2027.platform_logs USING btree (target_type, target_id);


--
-- Name: platform_notifications_tenant_id_is_read_created_at_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX platform_notifications_tenant_id_is_read_created_at_idx ON fy_t4_2027.platform_notifications USING btree (tenant_id, is_read, created_at DESC);


--
-- Name: platform_tenants_slug_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX platform_tenants_slug_idx ON fy_t4_2027.platform_tenants USING btree (slug);


--
-- Name: platform_tenants_status_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX platform_tenants_status_idx ON fy_t4_2027.platform_tenants USING btree (status);


--
-- Name: platform_tenants_subscription_end_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX platform_tenants_subscription_end_idx ON fy_t4_2027.platform_tenants USING btree (subscription_end);


--
-- Name: super_admins_email_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX super_admins_email_idx ON fy_t4_2027.super_admins USING btree (email);


--
-- Name: super_admins_is_active_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX super_admins_is_active_idx ON fy_t4_2027.super_admins USING btree (is_active);


--
-- Name: super_admins_username_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX super_admins_username_idx ON fy_t4_2027.super_admins USING btree (username);


--
-- Name: tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx; Type: INDEX; Schema: fy_t4_2027; Owner: -
--

CREATE INDEX tenant_fiscal_schemas_tenant_id_fiscal_year_is_active_statu_idx ON fy_t4_2027.tenant_fiscal_schemas USING btree (tenant_id, fiscal_year, is_active, status);


--
-- Name: idx_accounting_periods_dates; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_accounting_periods_dates ON public.accounting_periods USING btree (start_date, end_date);


--
-- Name: idx_accounting_periods_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_accounting_periods_status ON public.accounting_periods USING btree (tenant_id, status);


--
-- Name: idx_accounting_periods_tenant; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_accounting_periods_tenant ON public.accounting_periods USING btree (tenant_id, fiscal_year);


--
-- Name: idx_accounting_periods_tenant_year; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_accounting_periods_tenant_year ON public.accounting_periods USING btree (tenant_id, fiscal_year);


--
-- Name: idx_activity_log_request_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_activity_log_request_id ON public.activity_log USING btree (request_id);


--
-- Name: idx_activity_log_tenant_action_created_at; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_activity_log_tenant_action_created_at ON public.activity_log USING btree (tenant_id, action, created_at DESC);


--
-- Name: idx_activity_log_tenant_created_at; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_activity_log_tenant_created_at ON public.activity_log USING btree (tenant_id, created_at DESC);


--
-- Name: idx_activity_log_tenant_entity; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_activity_log_tenant_entity ON public.activity_log USING btree (tenant_id, entity_type, entity_id);


--
-- Name: idx_activity_log_tenant_module_created_at; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_activity_log_tenant_module_created_at ON public.activity_log USING btree (tenant_id, module, created_at DESC);


--
-- Name: idx_activity_log_tenant_user_created_at; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_activity_log_tenant_user_created_at ON public.activity_log USING btree (tenant_id, user_id, created_at DESC);


--
-- Name: idx_annual_close_tenant_year; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX idx_annual_close_tenant_year ON public.annual_closing_batches USING btree (tenant_id, fiscal_year);


--
-- Name: idx_annual_closing_approvals_batch; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_annual_closing_approvals_batch ON public.annual_closing_approvals USING btree (batch_id);


--
-- Name: idx_annual_closing_approvals_super_admin; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_annual_closing_approvals_super_admin ON public.annual_closing_approvals USING btree (super_admin_id);


--
-- Name: idx_depreciation_entries_asset_month; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_depreciation_entries_asset_month ON public.depreciation_entries USING btree (asset_id, entry_month);


--
-- Name: idx_fiscal_year_summary_tenant; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_fiscal_year_summary_tenant ON public.fiscal_year_summary USING btree (tenant_id, fiscal_year);


--
-- Name: idx_fixed_asset_categories_tenant; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_fixed_asset_categories_tenant ON public.fixed_asset_categories USING btree (tenant_id);


--
-- Name: idx_fixed_assets_code; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_fixed_assets_code ON public.fixed_assets USING btree (asset_code);


--
-- Name: idx_fixed_assets_tenant; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_fixed_assets_tenant ON public.fixed_assets USING btree (tenant_id);


--
-- Name: idx_journal_entry_lines_branch; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_journal_entry_lines_branch ON public.journal_entry_lines USING btree (branch_id);


--
-- Name: idx_journal_entry_lines_cost_center; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_journal_entry_lines_cost_center ON public.journal_entry_lines USING btree (cost_center_id);


--
-- Name: idx_migration_tracker_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_migration_tracker_status ON public.migration_tracker USING btree (status);


--
-- Name: idx_migration_tracker_tenant; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_migration_tracker_tenant ON public.migration_tracker USING btree (tenant_id);


--
-- Name: idx_period_lock_tenant_period; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX idx_period_lock_tenant_period ON public.period_locks USING btree (tenant_id, period_type, period_value, fiscal_year);


--
-- Name: idx_platform_logs_action; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_platform_logs_action ON public.platform_logs USING btree (action, created_at DESC);


--
-- Name: idx_platform_logs_created_at; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_platform_logs_created_at ON public.platform_logs USING btree (created_at DESC);


--
-- Name: idx_platform_logs_super_admin; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_platform_logs_super_admin ON public.platform_logs USING btree (super_admin_id, created_at DESC);


--
-- Name: idx_platform_logs_target; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_platform_logs_target ON public.platform_logs USING btree (target_type, target_id);


--
-- Name: idx_platform_notifications_tenant; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_platform_notifications_tenant ON public.platform_notifications USING btree (tenant_id, is_read, created_at DESC);


--
-- Name: idx_platform_tenants_slug; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_platform_tenants_slug ON public.platform_tenants USING btree (slug);


--
-- Name: idx_platform_tenants_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_platform_tenants_status ON public.platform_tenants USING btree (status);


--
-- Name: idx_platform_tenants_subscription_end; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_platform_tenants_subscription_end ON public.platform_tenants USING btree (subscription_end);


--
-- Name: idx_schema_snapshots_tenant_date; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_schema_snapshots_tenant_date ON public.schema_snapshots USING btree (tenant_id, snapshot_date DESC);


--
-- Name: idx_security_events_created; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_security_events_created ON public.security_events USING btree (created_at DESC);


--
-- Name: idx_security_events_ip; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_security_events_ip ON public.security_events USING btree (ip_address);


--
-- Name: idx_security_events_severity; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_security_events_severity ON public.security_events USING btree (severity);


--
-- Name: idx_security_events_type; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_security_events_type ON public.security_events USING btree (event_type);


--
-- Name: idx_super_admin_sessions_active; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_super_admin_sessions_active ON public.super_admin_sessions USING btree (last_activity_at DESC);


--
-- Name: idx_super_admin_sessions_tenant; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_super_admin_sessions_tenant ON public.super_admin_sessions USING btree (tenant_id);


--
-- Name: idx_super_admins_email; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_super_admins_email ON public.super_admins USING btree (email);


--
-- Name: idx_super_admins_is_active; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_super_admins_is_active ON public.super_admins USING btree (is_active);


--
-- Name: idx_super_admins_username; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_super_admins_username ON public.super_admins USING btree (username);


--
-- Name: idx_tenant_fiscal_schemas_active; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_tenant_fiscal_schemas_active ON public.tenant_fiscal_schemas USING btree (tenant_id, fiscal_year, is_active, status);


--
-- Name: idx_tenant_storage_usage_tenant; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_tenant_storage_usage_tenant ON public.tenant_storage_usage USING btree (tenant_id);


--
-- Name: annual_closing_approvals annual_closing_approvals_batch_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_approvals
    ADD CONSTRAINT annual_closing_approvals_batch_id_fkey FOREIGN KEY (batch_id) REFERENCES public.annual_closing_batches(id) ON DELETE CASCADE;


--
-- Name: annual_closing_sample_reviews annual_closing_sample_reviews_batch_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.annual_closing_sample_reviews
    ADD CONSTRAINT annual_closing_sample_reviews_batch_id_fkey FOREIGN KEY (batch_id) REFERENCES public.annual_closing_batches(id) ON DELETE CASCADE;


--
-- Name: accounts fk_accounts_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounts
    ADD CONSTRAINT fk_accounts_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: activity_log fk_activity_log_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.activity_log
    ADD CONSTRAINT fk_activity_log_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: activity_log fk_activity_log_user; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.activity_log
    ADD CONSTRAINT fk_activity_log_user FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: fixed_asset_movements fk_asset_movements_asset; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_asset_movements
    ADD CONSTRAINT fk_asset_movements_asset FOREIGN KEY (asset_id) REFERENCES public.fixed_assets(id);


--
-- Name: fixed_asset_movements fk_asset_movements_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_asset_movements
    ADD CONSTRAINT fk_asset_movements_created_by FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: fixed_asset_movements fk_asset_movements_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_asset_movements
    ADD CONSTRAINT fk_asset_movements_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id);


--
-- Name: cash_network_transfers fk_cash_network_transfers_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cash_network_transfers
    ADD CONSTRAINT fk_cash_network_transfers_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: cash_network_transfers fk_cash_network_transfers_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cash_network_transfers
    ADD CONSTRAINT fk_cash_network_transfers_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: cash_network_transfers fk_cash_network_transfers_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cash_network_transfers
    ADD CONSTRAINT fk_cash_network_transfers_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: customer_cars fk_customer_cars_customer; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_cars
    ADD CONSTRAINT fk_customer_cars_customer FOREIGN KEY (customer_id) REFERENCES public.customers(id) ON DELETE CASCADE;


--
-- Name: customer_cars fk_customer_cars_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_cars
    ADD CONSTRAINT fk_customer_cars_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: customer_payments fk_customer_payments_customer; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_payments
    ADD CONSTRAINT fk_customer_payments_customer FOREIGN KEY (customer_id) REFERENCES public.customers(id) ON DELETE CASCADE;


--
-- Name: customer_payments fk_customer_payments_general_receipt; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_payments
    ADD CONSTRAINT fk_customer_payments_general_receipt FOREIGN KEY (general_receipt_voucher_id) REFERENCES public.general_receipt_vouchers(id) ON DELETE SET NULL;


--
-- Name: customer_payments fk_customer_payments_invoice; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_payments
    ADD CONSTRAINT fk_customer_payments_invoice FOREIGN KEY (invoice_id) REFERENCES public.invoices(id) ON DELETE CASCADE;


--
-- Name: customer_payments fk_customer_payments_received_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_payments
    ADD CONSTRAINT fk_customer_payments_received_by FOREIGN KEY (received_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: customer_payments fk_customer_payments_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_payments
    ADD CONSTRAINT fk_customer_payments_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: customer_payments fk_customer_payments_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_payments
    ADD CONSTRAINT fk_customer_payments_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: customers fk_customers_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers
    ADD CONSTRAINT fk_customers_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: depreciation_entries fk_depreciation_entries_asset; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.depreciation_entries
    ADD CONSTRAINT fk_depreciation_entries_asset FOREIGN KEY (asset_id) REFERENCES public.fixed_assets(id);


--
-- Name: depreciation_entries fk_depreciation_entries_journal; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.depreciation_entries
    ADD CONSTRAINT fk_depreciation_entries_journal FOREIGN KEY (journal_entry_id) REFERENCES public.journal_entries(id);


--
-- Name: depreciation_entries fk_depreciation_entries_posted_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.depreciation_entries
    ADD CONSTRAINT fk_depreciation_entries_posted_by FOREIGN KEY (posted_by) REFERENCES public.users(id);


--
-- Name: depreciation_entries fk_depreciation_entries_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.depreciation_entries
    ADD CONSTRAINT fk_depreciation_entries_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id);


--
-- Name: employee_advances fk_employee_advances_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_advances
    ADD CONSTRAINT fk_employee_advances_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: employee_advances fk_employee_advances_employee; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_advances
    ADD CONSTRAINT fk_employee_advances_employee FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_advances fk_employee_advances_paid_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_advances
    ADD CONSTRAINT fk_employee_advances_paid_by FOREIGN KEY (paid_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: employee_advances fk_employee_advances_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_advances
    ADD CONSTRAINT fk_employee_advances_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: employee_advances fk_employee_advances_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_advances
    ADD CONSTRAINT fk_employee_advances_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: employee_commissions fk_employee_commissions_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_commissions
    ADD CONSTRAINT fk_employee_commissions_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: employee_commissions fk_employee_commissions_employee; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_commissions
    ADD CONSTRAINT fk_employee_commissions_employee FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_commissions fk_employee_commissions_invoice; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_commissions
    ADD CONSTRAINT fk_employee_commissions_invoice FOREIGN KEY (invoice_id) REFERENCES public.invoices(id) ON DELETE CASCADE;


--
-- Name: employee_commissions fk_employee_commissions_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_commissions
    ADD CONSTRAINT fk_employee_commissions_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: employee_commissions fk_employee_commissions_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_commissions
    ADD CONSTRAINT fk_employee_commissions_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: employee_penalties fk_employee_penalties_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_penalties
    ADD CONSTRAINT fk_employee_penalties_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: employee_penalties fk_employee_penalties_employee; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_penalties
    ADD CONSTRAINT fk_employee_penalties_employee FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_penalties fk_employee_penalties_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_penalties
    ADD CONSTRAINT fk_employee_penalties_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: employee_penalties fk_employee_penalties_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_penalties
    ADD CONSTRAINT fk_employee_penalties_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: employee_salary_payments fk_employee_salary_payments_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_payments
    ADD CONSTRAINT fk_employee_salary_payments_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: employee_salary_payments fk_employee_salary_payments_employee; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_payments
    ADD CONSTRAINT fk_employee_salary_payments_employee FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_salary_payments fk_employee_salary_payments_expense; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_payments
    ADD CONSTRAINT fk_employee_salary_payments_expense FOREIGN KEY (expense_id) REFERENCES public.expenses(id) ON DELETE SET NULL;


--
-- Name: employee_salary_payments fk_employee_salary_payments_paid_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_payments
    ADD CONSTRAINT fk_employee_salary_payments_paid_by FOREIGN KEY (paid_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: employee_salary_payments fk_employee_salary_payments_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_payments
    ADD CONSTRAINT fk_employee_salary_payments_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: employee_salary_payments fk_employee_salary_payments_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_salary_payments
    ADD CONSTRAINT fk_employee_salary_payments_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: employees fk_employees_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT fk_employees_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: expense_categories fk_expense_categories_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.expense_categories
    ADD CONSTRAINT fk_expense_categories_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: expenses fk_expenses_category; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.expenses
    ADD CONSTRAINT fk_expenses_category FOREIGN KEY (category_id) REFERENCES public.expense_categories(id) ON DELETE CASCADE;


--
-- Name: expenses fk_expenses_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.expenses
    ADD CONSTRAINT fk_expenses_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: expenses fk_expenses_paid_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.expenses
    ADD CONSTRAINT fk_expenses_paid_by FOREIGN KEY (paid_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: expenses fk_expenses_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.expenses
    ADD CONSTRAINT fk_expenses_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: expenses fk_expenses_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.expenses
    ADD CONSTRAINT fk_expenses_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: fixed_asset_categories fk_fixed_asset_categories_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_asset_categories
    ADD CONSTRAINT fk_fixed_asset_categories_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id);


--
-- Name: fixed_assets fk_fixed_assets_category; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_assets
    ADD CONSTRAINT fk_fixed_assets_category FOREIGN KEY (category_id) REFERENCES public.fixed_asset_categories(id);


--
-- Name: fixed_assets fk_fixed_assets_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_assets
    ADD CONSTRAINT fk_fixed_assets_created_by FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: fixed_assets fk_fixed_assets_custodian; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_assets
    ADD CONSTRAINT fk_fixed_assets_custodian FOREIGN KEY (custodian_id) REFERENCES public.employees(id);


--
-- Name: fixed_assets fk_fixed_assets_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fixed_assets
    ADD CONSTRAINT fk_fixed_assets_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id);


--
-- Name: general_payment_vouchers fk_general_payment_vouchers_account; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_payment_vouchers
    ADD CONSTRAINT fk_general_payment_vouchers_account FOREIGN KEY (account_id) REFERENCES public.accounts(id) ON DELETE RESTRICT;


--
-- Name: general_payment_vouchers fk_general_payment_vouchers_paid_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_payment_vouchers
    ADD CONSTRAINT fk_general_payment_vouchers_paid_by FOREIGN KEY (paid_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: general_payment_vouchers fk_general_payment_vouchers_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_payment_vouchers
    ADD CONSTRAINT fk_general_payment_vouchers_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: general_payment_vouchers fk_general_payment_vouchers_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_payment_vouchers
    ADD CONSTRAINT fk_general_payment_vouchers_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: general_receipt_vouchers fk_general_receipt_vouchers_account; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_receipt_vouchers
    ADD CONSTRAINT fk_general_receipt_vouchers_account FOREIGN KEY (account_id) REFERENCES public.accounts(id) ON DELETE RESTRICT;


--
-- Name: general_receipt_vouchers fk_general_receipt_vouchers_received_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_receipt_vouchers
    ADD CONSTRAINT fk_general_receipt_vouchers_received_by FOREIGN KEY (received_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: general_receipt_vouchers fk_general_receipt_vouchers_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_receipt_vouchers
    ADD CONSTRAINT fk_general_receipt_vouchers_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: general_receipt_vouchers fk_general_receipt_vouchers_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.general_receipt_vouchers
    ADD CONSTRAINT fk_general_receipt_vouchers_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: institution_settings fk_institution_settings_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.institution_settings
    ADD CONSTRAINT fk_institution_settings_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: institution_settings fk_institution_settings_updated_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.institution_settings
    ADD CONSTRAINT fk_institution_settings_updated_by FOREIGN KEY (updated_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inventory_issue_items fk_inventory_issue_items_issue; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_issue_items
    ADD CONSTRAINT fk_inventory_issue_items_issue FOREIGN KEY (issue_id) REFERENCES public.inventory_issues(id) ON DELETE CASCADE;


--
-- Name: inventory_issue_items fk_inventory_issue_items_product; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_issue_items
    ADD CONSTRAINT fk_inventory_issue_items_product FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;


--
-- Name: inventory_issue_items fk_inventory_issue_items_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_issue_items
    ADD CONSTRAINT fk_inventory_issue_items_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: inventory_issues fk_inventory_issues_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_issues
    ADD CONSTRAINT fk_inventory_issues_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: inventory_issues fk_inventory_issues_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_issues
    ADD CONSTRAINT fk_inventory_issues_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: invoice_items fk_invoice_items_invoice; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoice_items
    ADD CONSTRAINT fk_invoice_items_invoice FOREIGN KEY (invoice_id) REFERENCES public.invoices(id) ON DELETE CASCADE;


--
-- Name: invoice_items fk_invoice_items_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoice_items
    ADD CONSTRAINT fk_invoice_items_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: invoices fk_invoices_car; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT fk_invoices_car FOREIGN KEY (customer_car_id) REFERENCES public.customer_cars(id) ON DELETE SET NULL;


--
-- Name: invoices fk_invoices_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT fk_invoices_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: invoices fk_invoices_customer; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT fk_invoices_customer FOREIGN KEY (customer_id) REFERENCES public.customers(id) ON DELETE CASCADE;


--
-- Name: invoices fk_invoices_employee; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT fk_invoices_employee FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: invoices fk_invoices_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT fk_invoices_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: invoices fk_invoices_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT fk_invoices_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: journal_entries fk_journal_entries_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_entries
    ADD CONSTRAINT fk_journal_entries_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: journal_entries fk_journal_entries_reversal_of; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_entries
    ADD CONSTRAINT fk_journal_entries_reversal_of FOREIGN KEY (reversal_of_entry_id) REFERENCES public.journal_entries(id) ON DELETE SET NULL;


--
-- Name: journal_entries fk_journal_entries_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_entries
    ADD CONSTRAINT fk_journal_entries_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: journal_entry_lines fk_journal_entry_lines_account; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_entry_lines
    ADD CONSTRAINT fk_journal_entry_lines_account FOREIGN KEY (account_id) REFERENCES public.accounts(id) ON DELETE CASCADE;


--
-- Name: journal_entry_lines fk_journal_entry_lines_entry; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_entry_lines
    ADD CONSTRAINT fk_journal_entry_lines_entry FOREIGN KEY (journal_entry_id) REFERENCES public.journal_entries(id) ON DELETE CASCADE;


--
-- Name: journal_entry_lines fk_journal_entry_lines_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_entry_lines
    ADD CONSTRAINT fk_journal_entry_lines_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: payment_vouchers fk_payment_vouchers_paid_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_vouchers
    ADD CONSTRAINT fk_payment_vouchers_paid_by FOREIGN KEY (paid_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: payment_vouchers fk_payment_vouchers_purchase; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_vouchers
    ADD CONSTRAINT fk_payment_vouchers_purchase FOREIGN KEY (purchase_id) REFERENCES public.purchases(id) ON DELETE CASCADE;


--
-- Name: payment_vouchers fk_payment_vouchers_supplier; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_vouchers
    ADD CONSTRAINT fk_payment_vouchers_supplier FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id) ON DELETE CASCADE;


--
-- Name: payment_vouchers fk_payment_vouchers_supplier_payment; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_vouchers
    ADD CONSTRAINT fk_payment_vouchers_supplier_payment FOREIGN KEY (supplier_payment_id) REFERENCES public.supplier_payments(id) ON DELETE CASCADE;


--
-- Name: payment_vouchers fk_payment_vouchers_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_vouchers
    ADD CONSTRAINT fk_payment_vouchers_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: payment_vouchers fk_payment_vouchers_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_vouchers
    ADD CONSTRAINT fk_payment_vouchers_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: products fk_products_supplier; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.products
    ADD CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id) ON DELETE SET NULL;


--
-- Name: products fk_products_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.products
    ADD CONSTRAINT fk_products_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: purchase_items fk_purchase_items_product; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_items
    ADD CONSTRAINT fk_purchase_items_product FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE SET NULL;


--
-- Name: purchase_items fk_purchase_items_purchase; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_items
    ADD CONSTRAINT fk_purchase_items_purchase FOREIGN KEY (purchase_id) REFERENCES public.purchases(id) ON DELETE CASCADE;


--
-- Name: purchase_items fk_purchase_items_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_items
    ADD CONSTRAINT fk_purchase_items_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: purchases fk_purchases_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchases
    ADD CONSTRAINT fk_purchases_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: purchases fk_purchases_supplier; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchases
    ADD CONSTRAINT fk_purchases_supplier FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id) ON DELETE SET NULL;


--
-- Name: purchases fk_purchases_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchases
    ADD CONSTRAINT fk_purchases_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: purchases fk_purchases_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchases
    ADD CONSTRAINT fk_purchases_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: receipt_vouchers fk_receipt_vouchers_customer; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receipt_vouchers
    ADD CONSTRAINT fk_receipt_vouchers_customer FOREIGN KEY (customer_id) REFERENCES public.customers(id) ON DELETE CASCADE;


--
-- Name: receipt_vouchers fk_receipt_vouchers_invoice; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receipt_vouchers
    ADD CONSTRAINT fk_receipt_vouchers_invoice FOREIGN KEY (invoice_id) REFERENCES public.invoices(id) ON DELETE SET NULL;


--
-- Name: receipt_vouchers fk_receipt_vouchers_received_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receipt_vouchers
    ADD CONSTRAINT fk_receipt_vouchers_received_by FOREIGN KEY (received_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: receipt_vouchers fk_receipt_vouchers_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receipt_vouchers
    ADD CONSTRAINT fk_receipt_vouchers_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: receipt_vouchers fk_receipt_vouchers_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receipt_vouchers
    ADD CONSTRAINT fk_receipt_vouchers_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: services fk_services_department; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.services
    ADD CONSTRAINT fk_services_department FOREIGN KEY (department_id) REFERENCES public.departments(id) ON DELETE SET NULL;


--
-- Name: services fk_services_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.services
    ADD CONSTRAINT fk_services_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: stock_movements fk_stock_movements_created_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_movements
    ADD CONSTRAINT fk_stock_movements_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: stock_movements fk_stock_movements_product; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_movements
    ADD CONSTRAINT fk_stock_movements_product FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;


--
-- Name: stock_movements fk_stock_movements_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_movements
    ADD CONSTRAINT fk_stock_movements_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: supplier_payments fk_supplier_payments_paid_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_payments
    ADD CONSTRAINT fk_supplier_payments_paid_by FOREIGN KEY (paid_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: supplier_payments fk_supplier_payments_purchase; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_payments
    ADD CONSTRAINT fk_supplier_payments_purchase FOREIGN KEY (purchase_id) REFERENCES public.purchases(id) ON DELETE CASCADE;


--
-- Name: supplier_payments fk_supplier_payments_supplier; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_payments
    ADD CONSTRAINT fk_supplier_payments_supplier FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id) ON DELETE CASCADE;


--
-- Name: supplier_payments fk_supplier_payments_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_payments
    ADD CONSTRAINT fk_supplier_payments_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: supplier_payments fk_supplier_payments_voided_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_payments
    ADD CONSTRAINT fk_supplier_payments_voided_by FOREIGN KEY (voided_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: suppliers fk_suppliers_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suppliers
    ADD CONSTRAINT fk_suppliers_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: user_account_audit fk_user_account_audit_changed_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_account_audit
    ADD CONSTRAINT fk_user_account_audit_changed_by FOREIGN KEY (changed_by_user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: user_account_audit fk_user_account_audit_target; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_account_audit
    ADD CONSTRAINT fk_user_account_audit_target FOREIGN KEY (target_user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: user_account_audit fk_user_account_audit_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_account_audit
    ADD CONSTRAINT fk_user_account_audit_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: user_permission_audit fk_user_permission_audit_changed_by; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_permission_audit
    ADD CONSTRAINT fk_user_permission_audit_changed_by FOREIGN KEY (changed_by_user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: user_permission_audit fk_user_permission_audit_target; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_permission_audit
    ADD CONSTRAINT fk_user_permission_audit_target FOREIGN KEY (target_user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: user_permission_audit fk_user_permission_audit_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_permission_audit
    ADD CONSTRAINT fk_user_permission_audit_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: user_permissions fk_user_permissions_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_permissions
    ADD CONSTRAINT fk_user_permissions_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: user_permissions fk_user_permissions_user; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_permissions
    ADD CONSTRAINT fk_user_permissions_user FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: users fk_users_employee; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT fk_users_employee FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: users fk_users_tenant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES public.tenants(id) ON DELETE CASCADE;


--
-- Name: post_closing_tasks post_closing_tasks_batch_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.post_closing_tasks
    ADD CONSTRAINT post_closing_tasks_batch_id_fkey FOREIGN KEY (batch_id) REFERENCES public.annual_closing_batches(id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

