# Project Structure

## Overview

The repository is a modular PHP application with optional React frontend assets and several maintenance utilities. The structure reflects an operational ERP-style product rather than a framework-driven Laravel application.

## Top-Level Directories

- `api/`  
  Session-authenticated JSON API used by the React frontend.

- `assets/`  
  Static CSS, JavaScript, icons, fonts, and theme assets for the server-rendered UI.

- `config/`  
  Core runtime configuration, database bootstrap, the unified SQL schema snapshot, and external service settings.

- `docs/`  
  Internal design notes, audits, rollout plans, and implementation references. Several files are internal working documents and should be curated before public release.

- `frontend/`  
  Optional React/Vite single-page application that consumes `api/index.php`.

- `includes/`  
  Shared application logic: authentication, tenancy, audit, accounting helpers, printing, encoding normalization, and common utility functions.

- `migrations/`  
  Supporting migration assets and migration-related helpers.

- `modules/`  
  Main business modules, each usually anchored by an `index.php` entry page.

- `reporting/`  
  JasperStarter integration, compiled templates, and report output configuration.

- `reports/`  
  Generated and hand-authored reporting resources outside the feature module UI.

- `scripts/`  
  CLI maintenance tools, smoke checks, migration runners, seeders, and auditing utilities.

- `storage/`  
  Runtime storage, backups, screenshots, archived artifacts, cache, and session files.

- `super_admin/`  
  Platform-level tenant and administration views for privileged operators.

- `tests/`  
  Sparse automated and integration checks, including Selenium-oriented scripts.

- `tools/`  
  Utility assets and auxiliary helpers.

- `uploads/`  
  User-uploaded files and generated media.

## Main Application Entrypoints

- `login.php` - user authentication screen
- `index.php` - primary server-rendered dashboard shell
- `app.php` - React SPA shell for built frontend assets
- `api/index.php` - JSON API controller
- `super_admin_login.php` - super admin authentication

## Modules

- `modules/customers/` - customer profiles, vehicles, balances
- `modules/services/` - service catalog
- `modules/products/` - inventory and stock management
- `modules/purchases/` - purchasing flow
- `modules/suppliers/` - supplier master data and payables
- `modules/invoices/` - sales invoices, collections, print flows
- `modules/expenses/` - expense tracking and internal transfers
- `modules/employees/` - HR-lite, payroll, advances, penalties
- `modules/fixed-assets/` - asset register, categories, depreciation
- `modules/reports/` - operational and accounting reporting hub
- `modules/settings/` - institution setup, periods, financial controls
- `modules/users/` - users, permissions, account audit
- `modules/help/` - user guidance and internal documentation
- `modules/platform/` - advanced platform operations such as annual closing
- `modules/payments/` - vouchers and payments-related flows

## Shared Logic in `includes/`

- `auth.php` - sessions, login, remember-me, permission checks, CSRF helpers
- `tenant.php` - tenant resolution and tenant-aware data access
- `platform_tenants.php` - tenant provisioning and default data bootstrap
- `functions.php` - general business and rendering helpers
- `report_print.php` - shared report print layout and print-safe output helpers
- `encoding.php` - UTF-8 normalization and legacy encoding repair support
- `fixed_assets.php` - fixed asset and depreciation helpers
- `super_admin_auth.php` - super admin authentication flow

## Configuration Files

- `config/database.php` - PDO bootstrap and runtime DB configuration
- `config/env.php` - lightweight `.env` loader
- `config/database.sql` - authoritative full PostgreSQL schema snapshot matching the live application database
- `config/services.php` - external service configuration using environment variables

## Public Release Notes

The following areas deserve extra curation before publishing:

- `docs/` because several files are internal execution notes
- `scripts/` because it mixes production helpers with one-off repair scripts
- `storage/` and `uploads/` because they contain local runtime artifacts
- root-level scratch files such as `super_admin_update.md` and ad hoc fix scripts
