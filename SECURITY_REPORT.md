# Security Report

## Executive Summary

The project is close to being publishable, but it was originally maintained as an internal operational codebase. The main public-release risks were hardcoded configuration secrets, internal runtime artifacts, permissive API defaults, and a large volume of local maintenance files.

This preparation pass removed the most visible hardcoded secrets from tracked configuration and moved them to environment-driven loading through `.env`.

## Remediated Findings

| File | Risk | Finding | Fix Applied |
| --- | --- | --- | --- |
| `config/database.php` | Critical | Hardcoded PostgreSQL credentials in tracked source | Replaced with environment-backed values via `config/env.php` |
| `config/services.php` | Critical | Hardcoded DeepSeek API key in tracked source | Replaced with environment-backed value and empty default |
| `.env.example` | Medium | Incomplete environment sample | Expanded with DB, reporting, DeepSeek, and integration keys |
| `includes/deepseek_client.php` | Medium | Could call external API with missing/implicit key | Added explicit runtime validation and clear error |
| `AGENTS.md` | Medium | Repository file exposed local DB password | Replaced with non-secret environment guidance |

## Status of earlier outstanding findings (re-checked against the code)

| Area | Status | Notes |
| --- | --- | --- |
| `api/index.php` CORS | Fixed | Only the origin set in `APP_ALLOWED_ORIGIN` is echoed back; no wildcard |
| `api/index.php` CSRF | Fixed in this pass | Every non-GET request needs the `X-CSRF-Token` header; the React client sends it |
| `api/power_automate_seed.php` | Acceptable | Needs a configured token, compared with `hash_equals`; keep the token unset unless the integration is used |
| Default `admin123` passwords | Fixed | Seeding uses `SUPER_ADMIN_SEED_PASSWORD` or a generated password; no `admin123` left in code |
| `scripts/seed_azzam_data.php` | Removed | Branded demo data is no longer in the repo |
| `storage/` and `uploads/` artifacts | Removed from the tree | Now ignored by `.gitignore`; still present in old git history |
| `includes/pdf_export.php` | Removed | Unused, and it enabled Dompdf PHP execution |
| One-off repair scripts | Removed | Encoding and BOM fix scripts deleted |

## Still open

- `includes/report_print.php` enables Dompdf remote resources; only pass trusted HTML to it.
- `super_admin/fiscal_year_view.php` takes a POST search form without a CSRF token (read-only search, low risk).
- No automated check of the PostgreSQL schema against the migrations.
- Privileged super-admin flows need deployment hardening notes.

## Sensitive File Audit

### Credentials and Secrets

- `config/database.php`  
  Previously contained DB password in source. Fixed.

- `config/services.php`  
  Previously contained a DeepSeek API key in source. Fixed.

- `.env.example`  
  Safe placeholder file. Keep committed.

### Internal / Local Exposure

- `storage/backups/legacy_mysql/*`
- `storage/selenium/*`
- `storage/_archived/*`
- `annual_closing_report.txt`
- `super_admin_update.md`

These should not be published in a public repository snapshot.

## Recommended Secret Management

- Use `.env` for local development
- Use Apache or system environment variables for production
- Never commit live tokens, passwords, or service keys
- Rotate any secrets that were ever committed historically before making the repo public

## Release Blocking Security Tasks

1. Rotate PostgreSQL, AI, and automation secrets that existed in previous commits.
2. Purge runtime artifacts from Git history if they were already committed.
3. Restrict API CORS.
4. Remove or quarantine dev seed scripts that create predictable passwords.
