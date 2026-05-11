# JasperReports Reporting Module

## Architecture

This module is isolated from business pages and follows a clean split:

- `reporting/templates/` for source templates (`.jrxml`)
- `reporting/compiled/` for compiled binaries (`.jasper`)
- `reporting/output/` for generated PDFs
- `reporting/images/` for logos and visual assets
- `reporting/src/` for PHP service layer and report classes

Core flow:

1. Controller/endpoint calls `ReportService`
2. `ReportService` gets the report class via `ReportFactory`
3. Report class validates input and prepares Jasper parameters
4. Service compiles template (if missing/stale)
5. Service runs JasperStarter against PostgreSQL
6. PDF path is returned and streamed to user

## Implemented Files

- `reporting/src/ReportService.php`
- `reporting/src/ReportFactory.php`
- `reporting/src/Reports/InvoiceReport.php`
- `reporting/src/Reports/LedgerReport.php`
- `reporting/src/Reports/TrialBalanceReport.php`
- `reporting/templates/invoice.jrxml` (full working example)
- `modules/reports/jasper_report.php` (web endpoint)
- `scripts/generate_invoice_report.php` (CLI example)

## Web Usage Example

Generate invoice PDF from browser:

`/car_detailing_system/modules/reports/jasper_report.php?type=invoice&invoice_id=123`

Parameters passed internally:

- `invoice_id`
- `tenant_id`
- `printed_by`
- `logo_path`

## CLI Usage Example

```bash
php scripts/generate_invoice_report.php 123 1
```

Compile all templates:

```bash
php scripts/compile_jasper_templates.php
```

Ledger report from web endpoint:

`/car_detailing_system/modules/reports/jasper_report.php?type=ledger&account_id=12&date_from=2026-01-01&date_to=2026-01-31`

Trial balance from web endpoint:

`/car_detailing_system/modules/reports/jasper_report.php?type=trial_balance&date_from=2026-01-01&date_to=2026-01-31`

## JasperStarter Commands

Compile template:

```bash
jasperstarter cp reporting/templates/invoice.jrxml -o reporting/compiled/invoice.jasper
```

Generate PDF:

```bash
jasperstarter pr reporting/compiled/invoice.jasper \
  -f pdf \
  -t postgres \
  -H localhost \
  -n car_detailing_db \
  -u postgres \
  -p azzam \
  --db-port 5433 \
  -P P_INVOICE_ID=123 \
  -P P_TENANT_ID=1 \
  -P P_PRINTED_BY=admin \
  -P P_LOGO_PATH=C:/xamppnew/htdocs/car_detailing_system/reporting/images/logo.png \
  -o reporting/output/invoice_123
```

## Jaspersoft Studio Design Checklist

For ERP-grade print stability:

1. Page size: `A4`
2. Margins: fixed and conservative
3. Repeating table headers: use `columnHeader`
4. Footer pages: use `PAGE_NUMBER` in `pageFooter`
5. Totals: use `variables` and `summary`
6. Multi-page safety: avoid oversized bands and enable stretch only where needed
7. Grouping: define `group` bands by account/date/customer when needed
8. Filters: use report parameters (`$P{...}`) in SQL

Arabic support (RTL):

1. Use Arabic-compatible font (recommended `Noto Naskh Arabic` or `Amiri`)
2. Register font extension in JasperReports runtime
3. Set text alignment to right for Arabic labels/values
4. Test with mixed Arabic/English values before production

## Notes for Extension

- Add new report by creating class under `reporting/src/Reports/`
- Add its `.jrxml` under `reporting/templates/`
- Register type in `ReportFactory`
- Keep SQL in template for DB-driven reports, or migrate to `JRDataSource` if app-driven dataset is needed later
