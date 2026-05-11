# Lifecycle Selenium Report - LIFE_20260427_004141

- Base URL: `http://127.0.0.1:8090/car_detailing_system`
- Tenant: `مؤسسة اختبار LIFE_20260427_004141`
- Fiscal Year: `2026`

## Selenium Steps
- [PASS] Super Admin Login: ok
- [PASS] Create Tenant: ok
- [PASS] Super Admin Logout: ok
- [PASS] Tenant Admin Login: ok
- [PASS] Set Institution Info: ok
- [PASS] Set Financial Periods: ok
- [PASS] Create Customer: ok
- [PASS] Create Department: ok
- [PASS] Create Employee: ok
- [PASS] Create Supplier: ok
- [PASS] Create Product: ok
- [PASS] Create Service: ok
- [PASS] Create Additional User: ok
- [PASS] Create Cash Sales Invoice: ok
- [PASS] Create Network Sales Invoice: ok
- [PASS] Create Credit Sales Invoice: ok
- [PASS] Create Cash Purchase: ok
- [PASS] Create Network Purchase: ok
- [PASS] Create Credit Purchase: ok
- [PASS] Tenant Admin Logout: ok
- [PASS] Super Admin Login For Closing: ok
- [PASS] Run Annual Closing: ok
- [PASS] Super Admin Logout Final: ok

## Verification Summary
- Total checks: 23
- Passed: 17
- Failed: 6

## Failed Checks
- Additional users created: expected=>=1 actual=0 details=
- Purchase invoices created: expected=3 actual=0 details=
- Annual closing completed: expected=completed actual=failed details=
- Annual closing entries created: expected=>0 actual=0 details=
- Opening balance entry created: expected=exists actual=None details=
- Year lock after annual closing: expected=locked actual={'is_locked': False, 'locked_at': '2026-04-26 21:43:36.331381'} details=