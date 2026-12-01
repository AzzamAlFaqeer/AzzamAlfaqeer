# API Documentation

## Overview

The project exposes a lightweight JSON API for the optional React frontend. The API is not a separate stateless service; it reuses the same PHP session, tenant context, and permission model as the server-rendered application.

Base path:

```text
/api/index.php?action=<action-name>
```

## Authentication Model

- Session cookie authentication
- Requests require an authenticated user session
- Unauthenticated requests return `401 Unauthorized`
- Every non-GET request must send the `X-CSRF-Token` header (value from `auth_status`), otherwise the API answers `403`
- Super admin actions require `super_admin` privileges

## Response Format

Most endpoints use a wrapper similar to:

```json
{
  "success": true,
  "data": {},
  "meta": {}
}
```

Some endpoints return direct JSON structures instead of the wrapper, especially `auth_status`.

## Available Actions

### `auth_status`

- Method: `GET`
- Purpose: Returns current authentication state and user profile summary
- Response includes:
  - user id
  - username
  - full name
  - role
  - tenant name
  - CSRF token

### `dashboard`

- Method: `GET`
- Purpose: Returns dashboard aggregates for the current tenant
- Includes:
  - today invoice totals
  - current and previous month sales
  - collections
  - receivables
  - customer and employee counts
  - low stock counts
  - expense totals
  - payroll summary
  - recent invoices
  - credit invoices
  - low stock alerts
  - supplier balances

### `sidebar`

- Method: `GET`
- Purpose: Returns capability flags used by the frontend to build navigation
- Includes:
  - current role
  - admin/super-admin flags
  - feature availability by detected table presence

### `customers`

- Methods: `GET`, `POST`
- Purpose: Customer listing and CRUD-like operations

`GET` supports:

- `search`
- `page`

`POST` supports:

- add customer
- edit customer
- soft delete customer

The handler auto-checks whether the target table contains `tenant_id` and scopes accordingly.

### `super_admin`

- Methods: `GET`
- Access: `super_admin` only
- Purpose: Returns platform dashboard stats such as tenant count, user count, and total revenue

### `annual_closing`

- Methods: `GET`, `POST`
- Access: `super_admin` only
- Purpose: Reads annual closing records and triggers closing-related actions when supported by schema

### `financial_periods`

- Methods: `GET`, `POST`
- Purpose: Exposes accounting period and lock-related functionality for frontend consumers

### `settings`

- Methods: `GET`, `POST`
- Purpose: Reads and updates institution-level settings for the current tenant

### `backup`

- Methods: `GET`, `POST`
- Purpose: Backup-related status and management hooks, depending on database support and module availability

### `platform_tenants`

- Methods: `GET`, `POST`
- Access: platform-level or privileged contexts
- Purpose: Tenant management and provisioning workflows

## Integration Endpoint

### `api/power_automate_seed.php`

- Method: `POST`
- Purpose: Seed or bootstrap tenant data through an external automation process
- Authentication:
  - `X-PA-Token` header
  - `Authorization: Bearer <token>`
  - or JSON payload `token`
- Required configuration:
  - `POWER_AUTOMATE_SEED_TOKEN`

This endpoint should not be enabled publicly without network-level protections and a strong secret.

## Security Considerations

- The API currently sends `Access-Control-Allow-Origin: *` in `api/index.php`
- Authentication is session-based, not token-based
- The action switch lives in a single file, which increases maintenance risk
- Public release hardening should include narrower CORS, endpoint decomposition, and explicit permission checks per action

## Recommended Future Improvements

- Split `api/index.php` into dedicated controllers or handlers
- Add consistent request validation and standardized error payloads
- Restrict CORS to trusted origins
- Introduce API-focused permission middleware
- Add automated API tests for each action
