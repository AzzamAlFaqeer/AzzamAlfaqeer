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

## Outstanding Findings

| File / Area | Risk | Issue | Recommended Fix |
| --- | --- | --- | --- |
| `api/index.php` | High | `Access-Control-Allow-Origin: *` is too permissive for a session-authenticated API | Restrict CORS to trusted frontend origins |
| `api/power_automate_seed.php` | High | External seeding endpoint can mutate data if token leaks | Keep disabled by default, require strong token, and consider IP allowlisting |
| `scripts/seed_super_admin.php` | High | Seeds a default super admin with `admin123` | Treat as dev-only, document clearly, and rotate immediately |
| `includes/power_automate_seed_service.php` | High | Seeds `admin123` for generated tenant admins | Replace with generated random passwords or force reset on first login |
| `scripts/seed_azzam_data.php` | Medium | Contains branded demo data, phone numbers, and emails | Remove before publication or clearly mark as sample-only |
| `storage/` runtime artifacts | High | Backups, screenshots, job logs, and local JSON traces may expose internal paths or data | Exclude from Git and purge before publishing |
| `super_admin` and tenant management flows | Medium | Privileged workflows exist without separate deployment guidance | Add hardening documentation and admin onboarding steps |
| Root scratch scripts and notes | Medium | One-off fix and test files clutter the repo and may confuse contributors | Remove or archive outside the public repository |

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
