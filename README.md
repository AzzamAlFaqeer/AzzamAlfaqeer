# Car Services Operations & Accounting Management System

A multi-tenant PHP/PostgreSQL web application for running car service businesses with Arabic-first operations, accounting, reporting, and administrative controls.

This repository combines day-to-day shop workflows with financial controls such as accounting periods, annual closing, audit trails, and fixed asset depreciation. It is designed for small to mid-sized car care and service businesses that need operational speed without losing accounting discipline.

## Highlights

- Multi-tenant architecture with tenant bootstrap and platform-level supervision
- Arabic UI for operational staff, accounting teams, and administrators
- Sales, purchases, inventory, customers, suppliers, employees, and payroll
- Financial periods, closing locks, annual closing workflows, and audit logs
- Fixed assets with category-based depreciation policies
- Printable operational and accounting reports
- Optional React SPA frontend backed by the same PHP session authentication

## Core Features

### Operations

- Customer and vehicle management
- Service catalog and department setup
- Product inventory and consumption stock tracking
- Purchases, supplier balances, and stock movements
- Sales invoices with cash, network, and credit scenarios
- Customer collections and voucher flows

### Finance & Accounting

#### VAT (ضريبة القيمة المضافة)

- The VAT rate lives in institution settings (`vat_rate`, default 15%) and can be changed per tenant from Settings > Institution.
- Sales invoices: the discount reduces the taxable base, then VAT is added. `total_amount` is the VAT-inclusive amount the customer owes. The journal credits service/product revenue at the net amount and credits output VAT to account `2300` (ضريبة القيمة المضافة المستحقة, liability).
- Purchases: item costs are entered before VAT. Input VAT posts to account `1400` (ضريبة القيمة المضافة القابلة للاسترداد, asset) and the supplier is owed the gross amount (`total_amount` = net + VAT). Inventory and weighted-average cost stay at net cost because input VAT is recoverable.
- Each invoice and purchase stores the applied `vat_rate` and `vat_amount`, and voiding an invoice reverses its original journal entry line by line, including the VAT line.
- Revenue in the P&L and the daily report is reported net of VAT; VAT accounts appear in the trial balance as balance-sheet accounts.
- Existing databases: run `php scripts/apply_vat_migration.php` once to add the columns and the two VAT accounts.

#### Inventory and sales

Product lines on a sales invoice book revenue only: they do not decrement stock and post no COGS. Stock is consumed through the separate inventory-issue flow, which posts materials consumption (5000/1200) at weighted-average cost. This is intentional.

- Journal entries and accounting lines
- Saudi VAT on sales and purchases (15% by default, configurable per tenant)
- Expense categories and operating expenses
- Employee advances, penalties, salaries, and commissions
- Financial periods with opening, closing, and lock management
- Annual closing workflow with validation checkpoints
- Fixed assets and monthly depreciation handling

### Administration

- Session-based authentication with remember-me tokens
- Role and permission controls
- Tenant-aware data isolation
- Super admin tenant management
- Activity, permission, and account audit trails
- Backup tracking and reporting hooks

## Technology Stack

- Backend: PHP 8.x
- Database: PostgreSQL
- Frontend: Bootstrap-based server-rendered PHP views
- Optional SPA: React 19 + Vite + Axios
- Reporting: Dompdf, JasperStarter integration hooks
- Runtime: XAMPP / Apache on Windows-friendly layout

## Architecture Overview

The application uses a modular monolith structure:

- `config/` provides runtime configuration, schema files, and migration SQL
- `includes/` contains shared auth, tenancy, accounting, printing, audit, and helper logic
- `modules/` contains feature modules with mostly self-contained `index.php` entry points
- `api/index.php` exposes a session-authenticated JSON API for the React frontend
- `frontend/` contains the optional React SPA build
- `super_admin/` contains platform management screens
- `scripts/` contains migrations, smoke checks, and maintenance utilities

Tenant isolation is enforced primarily through `tenant_id` scoping and session context resolution in `includes/tenant.php`.

## Main Modules

- `customers` - customers, vehicles, balances, follow-up
- `services` - service catalog and pricing
- `products` - products, stock, usage tracking
- `purchases` - purchase invoices and stock inflow
- `suppliers` - supplier master data and balances
- `invoices` - sales invoices, payments, print flows
- `expenses` - expense capture and internal cash/network movements
- `employees` - employees, salaries, commissions, advances, penalties
- `fixed-assets` - asset register, categories, depreciation
- `reports` - operational and accounting reports
- `settings` - institution setup, periods, system options
- `platform` / `super_admin` - tenant administration and governance

## Installation

### 1. Clone the project

```bash
git clone https://github.com/AzzamAlFaqeer/AzzamAlfaqeer.git car_detailing_system
cd car_detailing_system
```

### 2. Configure environment variables

Copy `.env.example` to `.env` and update the values:

```bash
copy .env.example .env
```

Required variables:

- `DB_HOST`
- `DB_PORT`
- `DB_NAME`
- `DB_USERNAME`
- `DB_PASSWORD`

Optional variables:

- `APP_DEBUG`
- `DEEPSEEK_API_KEY`
- `DEEPSEEK_MODEL`
- `JASPERSTARTER_BIN`
- `POWER_AUTOMATE_SEED_TOKEN`

### 3. Install PHP dependencies

```bash
composer install
```

### 4. Prepare the database

Create a PostgreSQL database, for example:

```sql
CREATE DATABASE car_detailing_db;
```

Import the unified schema snapshot:

```text
config/database.sql
```

Important: `config/database.sql` is now the single authoritative database file. It is generated to match the actual PostgreSQL database structure used by the application, and it drops/recreates objects, so do not run it on a live database you need to preserve.

### 5. Build the optional React frontend

```bash
cd frontend
npm install
npm run build
cd ..
```

### 6. Run the application

Serve the project through Apache/XAMPP and open:

```text
http://localhost/car_detailing_system/login.php
```

Depending on your local setup, the path may include a custom port or alternate XAMPP root.

## Authentication & Authorization

- Session-based authentication
- CSRF protection on form submissions and on every non-GET JSON API request (`X-CSRF-Token` header)
- Remember-me tokens stored hashed in the database
- Roles observed in the codebase:
  - `super_admin`
  - `admin`
  - `accountant`
  - `employee`
- Module-level permission checks live in `includes/auth.php`

## API Overview

The repository includes a session-authenticated JSON API at:

```text
/api/index.php?action=<endpoint>
```

Implemented endpoints:

- `auth_status`, `dashboard`, `sidebar`
- `customers` (list, search, create, update, soft delete)
- `products`, `services`, `suppliers`, `employees` (list, search, create, update, soft delete)
- `super_admin`, `annual_closing`, `financial_periods`, `settings`, `backup` (list only), `platform_tenants` (list only)

Accounting endpoints, all backed by the same transactions as the PHP modules (balanced journal entries, VAT, tenant isolation, permission checks):

- `invoices`: `GET` list (search, status, date range, customer, `include_void`) and `POST` with `action_type` = `add` (default), `payment`, `reverse_payment`, `void`/`delete`. Invoices are never edited in place: a `POST` with an id and no action answers `405`.
- `invoice_detail?id=`: invoice, items and payments.
- `customer_detail?id=`: customer, vehicles, recent invoices and totals. `customer_car`: add, edit or soft delete a vehicle.
- `purchases`: `GET` list (`data.purchases`) or detail (`?id=`), `POST` with `add`, `payment`, `reverse_payment`, `void`/`delete`.
- `expenses`: `GET` list (with a `sum` in `meta`), `POST` with `add` (category by `category_id` or by name) and `reverse`/`delete`.
- `report?type=`: `chart_of_accounts`, `ledger_accounts`, `trial_balance`, `balance_sheet`, `pnl`, `journal`, `ledger`, `daily`, `cash_flow`, `customer_credit`. Every report is computed from the journal.

Error contract: `422` for invalid input, `409` for a business rule (already voided, overpayment), `404` for a record outside the tenant, `403` without permission, `405` for edits to posted documents. Unexpected errors answer `500` with a generic message and are logged, never returned.

- `pos_checkout`: `POST` a POS cart (`items` with `service_id`, `qty`, `price`, plus customer, plate, discount, cash and network amounts). It creates the same invoice as `invoices`, and the plate creates or reuses the customer vehicle.
- `expense_transfers`: cash-to-network transfers. `GET` list, `POST` with `add` (`amount`, `transfer_date`, `received_by_name`, `notes`) or `reverse`.
- `customer_statement?id=&date_from=&date_to=`: customer, open balance, invoices and payments in the range.
- `payroll_report?month=YYYY-MM`: one row per employee from posted salary payments. 

- `payments`: receipt and payment vouchers (admin only). `GET` returns receipts, payments and selectable accounts; `POST` takes `action` = `add_receipt`, `add_payment`, `reverse_receipt`, `reverse_payment`.
- `customer_credit`: customers with open balances and their open invoices, optional date range.
- `employee_adjustments`: advances and penalties (`GET` list, `POST` `add` with `adjustment_type` = `advance` or `penalty`).
- `payroll?month=`: salary cards per employee (base, commissions, deductions, net) plus the month's payment history. `POST` `pay_salary` or `reverse_salary`.
- `inventory_issues`: stock issued from the main store to consumption stock (`GET` with products, issues, summary and stats; `POST` `add`).

- `departments`: list, add, edit and archive (`delete` sets `is_active = 0`).
- `users` (admin only): list, `add`, `edit` (a password in the payload resets it), `toggle_active`, `delete` (deactivates, never removes), `save_permissions`, and `?type=permissions&user_id=`. Passwords are hashed, need 8 characters, nobody can deactivate or re-role their own account, and only a platform admin can create or touch platform admins.
- `fixed_assets`: list with categories and employees, `add`, `edit` (cost and salvage value are frozen once depreciation is posted), `depreciate` (posts the monthly journal entry, once per month), `dispose` (marks the asset disposed; like the PHP module it posts no journal entry for acquisition or disposal).

Every action the React pages call is now served.

Code layout: `api/index.php` authenticates and routes; handlers live in `api/handlers/` (`session`, `customers`, `customer_detail`, `invoices`, `purchases`, `expenses`, `reports`, `operations`, `hr_finance`, `admin_ops`, `admin`, plus shared helpers in `common.php`). The accounting handlers are pure functions returning a status and body, which `tests/Integration/ApiHandlersTest.php` calls directly against PostgreSQL.

See [API_DOCUMENTATION.md](API_DOCUMENTATION.md) for details.

## Database Overview

The schema is PostgreSQL-first and organized around:

- tenant and institution configuration
- users, permissions, and audit
- customers, cars, invoices, and payments
- products, stock, purchases, and suppliers
- expenses, payroll, and journal entries
- accounting periods, annual closing, and locks
- platform supervision and backup governance

See [DATABASE_OVERVIEW.md](DATABASE_OVERVIEW.md) for a detailed breakdown.

## Screenshots

The repository includes a full screenshot set under `docs/screenshots/` to help reviewers understand the system visually.

<table>
  <tr>
    <td><img src="docs/screenshots/screen-01.png" alt="System screenshot 01" width="100%"></td>
    <td><img src="docs/screenshots/screen-02.png" alt="System screenshot 02" width="100%"></td>
    <td><img src="docs/screenshots/screen-03.png" alt="System screenshot 03" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-04.png" alt="System screenshot 04" width="100%"></td>
    <td><img src="docs/screenshots/screen-05.png" alt="System screenshot 05" width="100%"></td>
    <td><img src="docs/screenshots/screen-06.png" alt="System screenshot 06" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-07.png" alt="System screenshot 07" width="100%"></td>
    <td><img src="docs/screenshots/screen-08.png" alt="System screenshot 08" width="100%"></td>
    <td><img src="docs/screenshots/screen-09.png" alt="System screenshot 09" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-10.png" alt="System screenshot 10" width="100%"></td>
    <td><img src="docs/screenshots/screen-11.png" alt="System screenshot 11" width="100%"></td>
    <td><img src="docs/screenshots/screen-12.png" alt="System screenshot 12" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-13.png" alt="System screenshot 13" width="100%"></td>
    <td><img src="docs/screenshots/screen-14.png" alt="System screenshot 14" width="100%"></td>
    <td><img src="docs/screenshots/screen-15.png" alt="System screenshot 15" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-16.png" alt="System screenshot 16" width="100%"></td>
    <td><img src="docs/screenshots/screen-17.png" alt="System screenshot 17" width="100%"></td>
    <td><img src="docs/screenshots/screen-18.png" alt="System screenshot 18" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-19.png" alt="System screenshot 19" width="100%"></td>
    <td><img src="docs/screenshots/screen-20.png" alt="System screenshot 20" width="100%"></td>
    <td><img src="docs/screenshots/screen-21.png" alt="System screenshot 21" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-22.png" alt="System screenshot 22" width="100%"></td>
    <td><img src="docs/screenshots/screen-23.png" alt="System screenshot 23" width="100%"></td>
    <td><img src="docs/screenshots/screen-24.png" alt="System screenshot 24" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-25.png" alt="System screenshot 25" width="100%"></td>
    <td><img src="docs/screenshots/screen-26.png" alt="System screenshot 26" width="100%"></td>
    <td><img src="docs/screenshots/screen-27.png" alt="System screenshot 27" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-28.png" alt="System screenshot 28" width="100%"></td>
    <td><img src="docs/screenshots/screen-29.png" alt="System screenshot 29" width="100%"></td>
    <td><img src="docs/screenshots/screen-30.png" alt="System screenshot 30" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-31.png" alt="System screenshot 31" width="100%"></td>
    <td><img src="docs/screenshots/screen-32.png" alt="System screenshot 32" width="100%"></td>
    <td><img src="docs/screenshots/screen-33.png" alt="System screenshot 33" width="100%"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/screen-34.png" alt="System screenshot 34" width="100%"></td>
    <td><img src="docs/screenshots/screen-35.png" alt="System screenshot 35" width="100%"></td>
    <td><img src="docs/screenshots/screen-36.png" alt="System screenshot 36" width="100%"></td>
  </tr>
</table>

## Tests and CI

```bash
php scripts/run_tests.php
```

The suite needs a PostgreSQL database loaded from `config/database.sql` plus the synthetic rows in `tests/fixtures/ci_seed.sql`. GitHub Actions (`.github/workflows/tests.yml`) does this on every push: PHP lint, test suite, then frontend lint and build.

## Roadmap

- Expand automated test coverage
- Improve environment bootstrap and deployment automation
- Add API token or OAuth support for external integrations
- Journal entries for fixed asset acquisition and disposal
- Add English UI support and richer public documentation

## Contributing

1. Fork the repository
2. Create a feature branch
3. Keep changes tenant-safe and UTF-8 clean
4. Add or update smoke checks where possible
5. Open a pull request with testing notes and screenshots when UI changes are involved

## Repository Preparation Files

This repository now includes:

- [SECURITY_REPORT.md](SECURITY_REPORT.md)
- [PROJECT_STRUCTURE.md](PROJECT_STRUCTURE.md)
- [API_DOCUMENTATION.md](API_DOCUMENTATION.md)
- [DATABASE_OVERVIEW.md](DATABASE_OVERVIEW.md)
- [GITHUB_RELEASE_CHECKLIST.md](GITHUB_RELEASE_CHECKLIST.md)

## License

No license has been declared yet.

Before publishing publicly, choose and add a license such as MIT, Apache-2.0, or GPL depending on your intended usage model.
