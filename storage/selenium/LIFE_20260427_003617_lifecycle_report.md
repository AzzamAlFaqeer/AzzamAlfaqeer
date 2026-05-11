# Lifecycle Selenium Report - LIFE_20260427_003617

- Base URL: `http://127.0.0.1:8090/car_detailing_system`
- Tenant: `مؤسسة اختبار LIFE_20260427_003617`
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
- [FAIL] Create Additional User: TimeoutException: Message: 
Stacktrace:
	msedgedriver!GetHandleVerifier [0x7ff7c42cf755+de55]
	msedgedriver!GetHandleVerifier [0x7ff7c42cf7b4+deb4]
	msedgedriver!GetHandleVerifier [0x7ff7c46544fa+392bfa]
	msedgedriver!(No symbol) [0x7ff7c40437d8]
	msedgedriver!(No symbol) [0x7ff7c4043a75]
	msedgedriver!(No symbol) [0x7ff7c4081927]
	msedgedriver!(No symbol) [0x7ff7c403a467]
	msedgedriver!(No symbol) [0x7ff7c407f682]
	msedgedriver!(No symbol) [0x7ff7c4039cac]
	msedgedriver!(No symbol) [0x7ff7c4038f06]
	msedgedriver!(No symbol) [0x7ff7c4039ad3]
	msedgedriver!(No symbol) [0x7ff7c4107569]
	msedgedriver!(No symbol) [0x7ff7c4103d33]
	msedgedriver!(No symbol) [0x7ff7c4112f7c]
	msedgedriver!GetHandleVerifier [0x7ff7c42ebd28+2a428]
	msedgedriver!GetHandleVerifier [0x7ff7c42f4b36+33236]
	msedgedriver!GetHandleVerifier [0x7ff7c42d6d44+15444]
	msedgedriver!GetHandleVerifier [0x7ff7c42d6e89+15589]
	msedgedriver!GetHandleVerifier [0x7ff7c42c3d83+2483]
	KERNEL32!BaseThreadInitThunk [0x7ffd77d77374+14]
	ntdll!RtlUserThreadStart [0x7ffd7935cc91+21]
 | screenshot=storage\selenium\LIFE_20260427_003617_Create_Additional_User.png
- [PASS] Create Cash Sales Invoice: ok
- [PASS] Create Network Sales Invoice: ok
- [PASS] Create Credit Sales Invoice: ok
- [FAIL] Create Cash Purchase: TimeoutException: Message: 
 | screenshot=storage\selenium\LIFE_20260427_003617_Create_Cash_Purchase.png
- [FAIL] Create Network Purchase: TimeoutException: Message: 
 | screenshot=storage\selenium\LIFE_20260427_003617_Create_Network_Purchase.png
- [FAIL] Create Credit Purchase: TimeoutException: Message: 
 | screenshot=storage\selenium\LIFE_20260427_003617_Create_Credit_Purchase.png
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
- Year lock after annual closing: expected=locked actual={'is_locked': False, 'locked_at': '2026-04-26 21:40:12.764261'} details=