# Lifecycle Selenium Report - LIFE_20260427_003245

- Base URL: `http://127.0.0.1:8090/car_detailing_system`
- Tenant: `مؤسسة اختبار LIFE_20260427_003245`
- Fiscal Year: `2026`

## Selenium Steps
- [PASS] Super Admin Login: ok
- [PASS] Create Tenant: ok
- [PASS] Super Admin Logout: ok
- [PASS] Tenant Admin Login: ok
- [PASS] Set Institution Info: ok
- [PASS] Set Financial Periods: ok
- [FAIL] Create Customer: TimeoutException: Message: 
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
 | screenshot=storage\selenium\LIFE_20260427_003245_Create_Customer.png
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
 | screenshot=storage\selenium\LIFE_20260427_003245_Create_Additional_User.png
- [FAIL] Create Cash Sales Invoice: StopIteration:  | screenshot=storage\selenium\LIFE_20260427_003245_Create_Cash_Sales_Invoice.png
- [FAIL] Create Network Sales Invoice: StopIteration:  | screenshot=storage\selenium\LIFE_20260427_003245_Create_Network_Sales_Invoice.png
- [FAIL] Create Credit Sales Invoice: StopIteration:  | screenshot=storage\selenium\LIFE_20260427_003245_Create_Credit_Sales_Invoice.png
- [FAIL] Create Cash Purchase: TimeoutException: Message: 
 | screenshot=storage\selenium\LIFE_20260427_003245_Create_Cash_Purchase.png
- [PASS] Create Network Purchase: ok
- [FAIL] Create Credit Purchase: TimeoutException: Message: 
 | screenshot=storage\selenium\LIFE_20260427_003245_Create_Credit_Purchase.png
- [PASS] Tenant Admin Logout: ok
- [PASS] Super Admin Login For Closing: ok
- [PASS] Run Annual Closing: ok
- [PASS] Super Admin Logout Final: ok

## Verification Summary
- Total checks: 23
- Passed: 14
- Failed: 9

## Failed Checks
- customers created: expected=>=1 actual=0 details=
- Additional users created: expected=>=1 actual=0 details=
- Sales invoices created: expected=3 actual=0 details=
- Invoice statuses distribution: expected=paid=2, unpaid=1 actual={'paid': 0, 'partial': 0, 'unpaid': 0} details=
- Purchase invoices created: expected=3 actual=0 details=
- Annual closing completed: expected=completed actual=failed details=
- Annual closing entries created: expected=>0 actual=0 details=
- Opening balance entry created: expected=exists actual=None details=
- Year lock after annual closing: expected=locked actual={'is_locked': False, 'locked_at': '2026-04-26 21:35:27.690316'} details=