import json
import os
import subprocess
import sys
import time
from datetime import datetime
from pathlib import Path

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.support.ui import WebDriverWait, Select
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import UnexpectedAlertPresentException

BASE_URL = os.getenv("BASE_URL", "http://127.0.0.1:8090/car_detailing_system").rstrip("/")
EDGE_BINARY = os.getenv("EDGE_BINARY", r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe")
HEADLESS = os.getenv("HEADLESS", "1") != "0"
TIMEOUT = int(os.getenv("SELENIUM_TIMEOUT", "30"))

TAG = datetime.now().strftime("LIFE_%Y%m%d_%H%M%S")
FISCAL_YEAR = int(datetime.now().strftime("%Y"))

TENANT_NAME = f"مؤسسة اختبار {TAG}"
TENANT_ADMIN_USERNAME = f"admin_{TAG.lower()}"
TENANT_ADMIN_PASSWORD = "Admin#12345"

ARTIFACT_DIR = Path("storage/selenium")
ARTIFACT_DIR.mkdir(parents=True, exist_ok=True)

STEPS = []
FAILURES = []


def record(status: str, step: str, details: str = ""):
    STEPS.append({"status": status, "step": step, "details": details})
    print(f"{status} | {step} | {details}")


def fail(step: str, exc: Exception, driver=None):
    shot = ""
    if driver is not None:
        shot_path = ARTIFACT_DIR / f"{TAG}_{step.replace(' ', '_')}.png"
        try:
            driver.save_screenshot(str(shot_path))
            shot = str(shot_path)
        except Exception:
            shot = ""
    details = f"{type(exc).__name__}: {exc}"
    if shot:
        details += f" | screenshot={shot}"
    FAILURES.append({"step": step, "details": details})
    record("FAIL", step, details)


def wait_ready(driver, timeout=TIMEOUT):
    WebDriverWait(driver, timeout).until(lambda d: d.execute_script("return document.readyState") == "complete")


def wait_visible(driver, by, value, timeout=TIMEOUT):
    return WebDriverWait(driver, timeout).until(EC.visibility_of_element_located((by, value)))


def wait_clickable(driver, by, value, timeout=TIMEOUT):
    return WebDriverWait(driver, timeout).until(EC.element_to_be_clickable((by, value)))


def dismiss_alert_if_any(driver):
    try:
        WebDriverWait(driver, 1).until(EC.alert_is_present())
        driver.switch_to.alert.accept()
        return True
    except Exception:
        return False


def open_url(driver, path):
    target = f"{BASE_URL}/{path.lstrip('/')}"
    dismiss_alert_if_any(driver)
    last_exc = None
    for _ in range(3):
        try:
            driver.get(target)
            wait_ready(driver)
            dismiss_alert_if_any(driver)
            return
        except UnexpectedAlertPresentException as exc:
            last_exc = exc
            dismiss_alert_if_any(driver)
            time.sleep(0.3)
    if last_exc is not None:
        raise last_exc


def is_tenant_login_page(driver):
    url = driver.current_url.lower()
    username_fields = [el for el in driver.find_elements(By.NAME, "username") if el.is_displayed()]
    password_fields = [el for el in driver.find_elements(By.NAME, "password") if el.is_displayed()]
    if not username_fields or not password_fields:
        return False
    page_source = driver.page_source
    return ("super_admin_login.php" not in url) and ("تسجيل الدخول" in page_source)


def is_super_admin_login_page(driver):
    url = driver.current_url.lower()
    username_fields = [el for el in driver.find_elements(By.NAME, "username") if el.is_displayed()]
    password_fields = [el for el in driver.find_elements(By.NAME, "password") if el.is_displayed()]
    return "super_admin_login.php" in url and bool(username_fields) and bool(password_fields)


def open_tenant_url(driver, path):
    for _ in range(2):
        open_url(driver, path)
        if not is_tenant_login_page(driver):
            return
        admin_login(driver, TENANT_ADMIN_USERNAME, TENANT_ADMIN_PASSWORD)
    raise RuntimeError(f"Tenant auth failed while opening {path}")


def open_super_url(driver, path):
    open_url(driver, path)
    if is_super_admin_login_page(driver):
        superadmin_login(driver)
        open_url(driver, path)
    if is_super_admin_login_page(driver):
        raise RuntimeError(f"Super admin auth failed while opening {path}")


def set_input(driver, by, value, text):
    elem = wait_visible(driver, by, value)
    elem.clear()
    elem.send_keys(text)


def select_by_text(driver, name, text):
    sel = Select(wait_visible(driver, By.NAME, name))
    sel.select_by_visible_text(text)


def admin_login(driver, username, password):
    open_url(driver, "login.php")
    set_input(driver, By.NAME, "username", username)
    pw = wait_visible(driver, By.NAME, "password")
    pw.clear()
    pw.send_keys(password)
    pw.send_keys(Keys.ENTER)
    WebDriverWait(driver, TIMEOUT).until(lambda d: "index.php" in d.current_url and not is_tenant_login_page(d))


def superadmin_login(driver):
    open_url(driver, "super_admin_login.php")
    set_input(driver, By.NAME, "username", "superadmin")
    set_input(driver, By.NAME, "password", "password")
    wait_clickable(driver, By.CSS_SELECTOR, "button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: "/super_admin/index.php" in d.current_url)


def create_tenant(driver):
    open_super_url(driver, "super_admin/tenants.php")
    wait_clickable(driver, By.CSS_SELECTOR, "button[data-bs-target='#addTenantModal']").click()
    wait_visible(driver, By.ID, "addTenantModal")

    set_input(driver, By.CSS_SELECTOR, "#addTenantModal input[name='name']", TENANT_NAME)
    set_input(driver, By.CSS_SELECTOR, "#addTenantModal input[name='email']", f"{TAG.lower()}@example.com")
    set_input(driver, By.CSS_SELECTOR, "#addTenantModal input[name='phone']", "0555000000")
    set_input(driver, By.CSS_SELECTOR, "#addTenantModal textarea[name='address']", "Riyadh")
    set_input(driver, By.CSS_SELECTOR, "#addTenantModal input[name='admin_username']", TENANT_ADMIN_USERNAME)
    set_input(driver, By.CSS_SELECTOR, "#addTenantModal input[name='admin_full_name']", f"Admin {TAG}")
    set_input(driver, By.CSS_SELECTOR, "#addTenantModal input[name='admin_email']", f"admin.{TAG.lower()}@example.com")
    set_input(driver, By.CSS_SELECTOR, "#addTenantModal input[name='admin_password']", TENANT_ADMIN_PASSWORD)

    wait_clickable(driver, By.CSS_SELECTOR, "#addTenantModal button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: "tenants.php" in d.current_url and TENANT_NAME in d.page_source)


def set_institution_info(driver):
    open_tenant_url(driver, "modules/settings/institution.php")
    set_input(driver, By.NAME, "shop_name_ar", TENANT_NAME)
    set_input(driver, By.NAME, "shop_name_en", f"Test Institution {TAG}")
    set_input(driver, By.NAME, "address_ar", "الرياض")
    set_input(driver, By.NAME, "phone", "0555111222")
    set_input(driver, By.NAME, "email", f"info.{TAG.lower()}@example.com")
    set_input(driver, By.NAME, "commercial_register", f"CR{int(time.time())}")
    set_input(driver, By.NAME, "tax_number", f"TN{int(time.time())}")
    settings_form = wait_visible(driver, By.XPATH, "//form[.//input[@name='shop_name_ar']]")
    driver.execute_script("arguments[0].submit();", settings_form)
    wait_ready(driver)
    if is_tenant_login_page(driver):
        raise RuntimeError("Unexpected logout after institution settings submit")


def set_financial_periods(driver):
    open_tenant_url(driver, "modules/settings/financial_periods.php")
    Select(wait_visible(driver, By.NAME, "accounting_period_type")).select_by_value("monthly")
    Select(wait_visible(driver, By.NAME, "fiscal_year_start_month")).select_by_value("1")
    req = wait_visible(driver, By.ID, "requirePeriodClosure")
    if not req.is_selected():
        req.click()
    period_form = wait_visible(driver, By.XPATH, "//form[.//input[@name='action' and @value='save_settings']]")
    period_form.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
    wait_ready(driver)
    if is_tenant_login_page(driver):
        raise RuntimeError("Unexpected logout after financial periods submit")


def create_customer(driver, name):
    open_tenant_url(driver, "modules/customers/index.php")
    wait_clickable(driver, By.CSS_SELECTOR, "button[data-bs-target='#customerModal']").click()
    wait_visible(driver, By.ID, "customerModal")
    set_input(driver, By.ID, "customerName", name)
    set_input(driver, By.ID, "customerPhone", "0555666777")
    set_input(driver, By.ID, "customerAddress", "Riyadh")
    set_input(driver, By.ID, "customerNotes", f"{TAG} customer")
    wait_clickable(driver, By.CSS_SELECTOR, "#customerModal button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: name in d.page_source)


def create_department(driver, name):
    open_tenant_url(driver, "modules/services/departments.php")
    wait_clickable(driver, By.CSS_SELECTOR, "button[data-bs-target='#departmentModal']").click()
    wait_visible(driver, By.ID, "departmentModal")
    set_input(driver, By.ID, "departmentName", name)
    set_input(driver, By.ID, "departmentNameEn", "Selenium Department")
    set_input(driver, By.ID, "departmentDescription", f"{TAG} department")
    wait_clickable(driver, By.CSS_SELECTOR, "#departmentModal button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: name in d.page_source)


def create_employee(driver, name):
    open_tenant_url(driver, "modules/employees/index.php")
    wait_clickable(driver, By.CSS_SELECTOR, "button[data-bs-target='#employeeModal']").click()
    wait_visible(driver, By.ID, "employeeModal")
    set_input(driver, By.ID, "employeeName", name)
    set_input(driver, By.ID, "employeeNationalId", f"ID{int(time.time())}")
    set_input(driver, By.ID, "employeePhone", "0555888999")
    Select(wait_visible(driver, By.ID, "salaryType")).select_by_value("fixed")
    set_input(driver, By.ID, "baseSalary", "3000")
    set_input(driver, By.ID, "employeeNotes", f"{TAG} employee")
    wait_clickable(driver, By.CSS_SELECTOR, "#employeeModal button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: name in d.page_source)


def create_supplier(driver, name):
    open_tenant_url(driver, "modules/suppliers/index.php")
    form = wait_visible(driver, By.XPATH, "//form[.//input[@name='name']]")
    form.find_element(By.NAME, "name").clear(); form.find_element(By.NAME, "name").send_keys(name)
    form.find_element(By.NAME, "contact_person").clear(); form.find_element(By.NAME, "contact_person").send_keys("Contact")
    form.find_element(By.NAME, "phone").clear(); form.find_element(By.NAME, "phone").send_keys("0555777000")
    form.find_element(By.NAME, "notes").clear(); form.find_element(By.NAME, "notes").send_keys(f"{TAG} supplier")
    driver.execute_script("arguments[0].submit();", form)
    WebDriverWait(driver, TIMEOUT).until(lambda d: name in d.page_source)


def create_product(driver, name):
    open_tenant_url(driver, "modules/products/index.php")
    form = wait_visible(driver, By.XPATH, "//form[.//input[@name='name']]")
    form.find_element(By.NAME, "name").clear(); form.find_element(By.NAME, "name").send_keys(name)
    form.find_element(By.NAME, "description").clear(); form.find_element(By.NAME, "description").send_keys(f"{TAG} product")
    form.find_element(By.NAME, "min_stock").clear(); form.find_element(By.NAME, "min_stock").send_keys("1")
    form.find_element(By.NAME, "avg_cost").clear(); form.find_element(By.NAME, "avg_cost").send_keys("20")
    form.find_element(By.NAME, "selling_price").clear(); form.find_element(By.NAME, "selling_price").send_keys("40")
    driver.execute_script("arguments[0].submit();", form)
    WebDriverWait(driver, TIMEOUT).until(lambda d: name in d.page_source)


def create_service(driver, name, department_name):
    open_tenant_url(driver, "modules/services/index.php")
    wait_clickable(driver, By.CSS_SELECTOR, "button[data-bs-target='#serviceModal']").click()
    wait_visible(driver, By.ID, "serviceModal")
    set_input(driver, By.ID, "serviceName", name)
    set_input(driver, By.ID, "servicePrice", "100")
    set_input(driver, By.ID, "serviceDuration", "30")
    try:
        Select(wait_visible(driver, By.ID, "departmentId")).select_by_visible_text(department_name)
    except Exception:
        pass
    wait_clickable(driver, By.CSS_SELECTOR, "#serviceModal button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: name in d.page_source)


def create_user(driver, username):
    open_tenant_url(driver, "modules/users/index.php")
    wait_clickable(driver, By.CSS_SELECTOR, "button[data-bs-target='#userModal']").click()
    wait_visible(driver, By.ID, "userModal")
    set_input(driver, By.ID, "user_username", username)
    set_input(driver, By.ID, "user_full_name", f"User {TAG}")
    set_input(driver, By.ID, "user_email", f"{username}@example.com")
    set_input(driver, By.ID, "user_password", "User#1234")
    Select(wait_visible(driver, By.ID, "user_role")).select_by_value("accountant")
    wait_clickable(driver, By.CSS_SELECTOR, "#userModal button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: username in d.page_source)


def create_sales_invoice(driver, customer_name, employee_name, service_name, service_price, cash_paid, network_paid, note_suffix):
    open_tenant_url(driver, "modules/invoices/pos.php")
    Select(wait_visible(driver, By.NAME, "customer_id")).select_by_visible_text(next(opt.text for opt in Select(driver.find_element(By.NAME, "customer_id")).options if customer_name in opt.text))
    try:
        Select(wait_visible(driver, By.NAME, "employee_id")).select_by_visible_text(next(opt.text for opt in Select(driver.find_element(By.NAME, "employee_id")).options if employee_name in opt.text))
    except Exception:
        pass

    set_input(driver, By.NAME, "car_name", "Toyota")
    set_input(driver, By.NAME, "car_type", "Sedan")
    set_input(driver, By.NAME, "car_model", "2020")
    set_input(driver, By.NAME, "plate_number", f"{int(time.time()) % 9999} ABC")

    service_select = Select(wait_visible(driver, By.ID, "serviceSelect"))
    service_select.select_by_visible_text(next(opt.text for opt in service_select.options if service_name in opt.text))
    set_input(driver, By.ID, "serviceQty", "1")
    set_input(driver, By.ID, "servicePrice", str(service_price))
    wait_clickable(driver, By.XPATH, "//button[contains(@onclick,'addService')]").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: service_name in d.page_source)

    set_input(driver, By.ID, "cashPaid", str(cash_paid))
    set_input(driver, By.ID, "networkPaid", str(network_paid))
    set_input(driver, By.NAME, "notes", f"{TAG} {note_suffix}")

    wait_clickable(driver, By.CSS_SELECTOR, "button[name='save_invoice']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: "modules/invoices/index.php" in d.current_url)


def create_purchase(driver, supplier_name, product_name, cost, payment_method, cash_paid, network_paid, note_suffix):
    open_tenant_url(driver, "modules/purchases/index.php")
    try:
        sel = Select(wait_visible(driver, By.NAME, "supplier_id"))
        sel.select_by_visible_text(next(opt.text for opt in sel.options if supplier_name in opt.text))
    except Exception:
        pass

    set_input(driver, By.NAME, "paper_invoice_number", f"PI-{TAG}-{note_suffix}-{int(time.time())}")
    set_input(driver, By.NAME, "notes", f"{TAG} {note_suffix}")

    prod_sel = Select(wait_visible(driver, By.ID, "purchaseProductSelect"))
    prod_sel.select_by_visible_text(next(opt.text for opt in prod_sel.options if product_name in opt.text))
    set_input(driver, By.ID, "purchaseQty", "1")
    set_input(driver, By.ID, "purchaseCost", str(cost))
    wait_clickable(driver, By.XPATH, "//button[contains(@onclick,'addPurchaseItem')]").click()
    WebDriverWait(driver, TIMEOUT).until(
        lambda d: (d.find_element(By.ID, "purchaseItemsJson").get_attribute("value") or "").strip() not in ("", "[]")
    )

    Select(wait_visible(driver, By.NAME, "payment_method")).select_by_value(payment_method)
    set_input(driver, By.ID, "purchaseCashPaid", str(cash_paid))
    set_input(driver, By.ID, "purchaseNetworkPaid", str(network_paid))

    purchase_form = wait_visible(driver, By.ID, "purchaseForm")
    purchase_form.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: "تم حفظ فاتورة الشراء بنجاح" in d.page_source)


def run_annual_closing(driver):
    open_super_url(driver, "modules/platform/annual_closing/index.php")
    Select(wait_visible(driver, By.NAME, "tenant_id")).select_by_visible_text(TENANT_NAME)
    Select(wait_visible(driver, By.NAME, "fiscal_year")).select_by_value(str(FISCAL_YEAR))
    set_input(driver, By.NAME, "reason", f"Automated lifecycle test {TAG}")

    wait_clickable(driver, By.CSS_SELECTOR, "button[name='action'][value='dry_run']").click()
    wait_ready(driver)

    Select(wait_visible(driver, By.NAME, "tenant_id")).select_by_visible_text(TENANT_NAME)
    Select(wait_visible(driver, By.NAME, "fiscal_year")).select_by_value(str(FISCAL_YEAR))
    set_input(driver, By.NAME, "reason", f"Automated lifecycle execute {TAG}")
    wait_clickable(driver, By.CSS_SELECTOR, "button[name='action'][value='execute']").click()

    try:
        WebDriverWait(driver, 5).until(EC.alert_is_present())
        driver.switch_to.alert.accept()
    except Exception:
        pass

    wait_ready(driver, timeout=180)


def write_markdown(report_path: Path, verify_data: dict):
    lines = []
    lines.append(f"# Lifecycle Selenium Report - {TAG}")
    lines.append("")
    lines.append(f"- Base URL: `{BASE_URL}`")
    lines.append(f"- Tenant: `{TENANT_NAME}`")
    lines.append(f"- Fiscal Year: `{FISCAL_YEAR}`")
    lines.append("")

    lines.append("## Selenium Steps")
    for s in STEPS:
        mark = "[PASS]" if s["status"] == "PASS" else "[FAIL]"
        lines.append(f"- {mark} {s['step']}: {s['details']}")
    lines.append("")

    lines.append("## Verification Summary")
    summary = verify_data.get("summary", {})
    lines.append(f"- Total checks: {summary.get('total', 0)}")
    lines.append(f"- Passed: {summary.get('passed', 0)}")
    lines.append(f"- Failed: {summary.get('failed', 0)}")
    lines.append("")

    lines.append("## Failed Checks")
    errs = verify_data.get("errors", [])
    if not errs:
        lines.append("- No failed checks.")
    else:
        for e in errs:
            lines.append(f"- {e.get('name')}: expected={e.get('expected')} actual={e.get('actual')} details={e.get('details')}")

    report_path.write_text("\n".join(lines), encoding="utf-8")


def run_step(driver, step_name, fn):
    try:
        fn()
        record("PASS", step_name, "ok")
    except Exception as exc:
        fail(step_name, exc, driver)


def main():
    options = webdriver.EdgeOptions()
    if HEADLESS:
        options.add_argument("--headless=new")
    options.add_argument("--window-size=1600,1200")
    options.add_argument("--disable-gpu")
    options.add_argument("--no-sandbox")
    if os.path.exists(EDGE_BINARY):
        options.binary_location = EDGE_BINARY

    driver = webdriver.Edge(options=options)
    driver.set_page_load_timeout(120)

    customer_name = f"عميل {TAG}"
    dept_name = f"قسم {TAG}"
    employee_name = f"موظف {TAG}"
    supplier_name = f"مورد {TAG}"
    product_name = f"منتج {TAG}"
    service_name = f"خدمة {TAG}"
    extra_username = f"u_{TAG.lower()}"

    try:
        run_step(driver, "Super Admin Login", lambda: superadmin_login(driver))
        run_step(driver, "Create Tenant", lambda: create_tenant(driver))
        run_step(driver, "Super Admin Logout", lambda: open_url(driver, "super_admin_logout.php"))

        run_step(driver, "Tenant Admin Login", lambda: admin_login(driver, TENANT_ADMIN_USERNAME, TENANT_ADMIN_PASSWORD))
        run_step(driver, "Set Institution Info", lambda: set_institution_info(driver))
        run_step(driver, "Set Financial Periods", lambda: set_financial_periods(driver))

        run_step(driver, "Create Customer", lambda: create_customer(driver, customer_name))
        run_step(driver, "Create Department", lambda: create_department(driver, dept_name))
        run_step(driver, "Create Employee", lambda: create_employee(driver, employee_name))
        run_step(driver, "Create Supplier", lambda: create_supplier(driver, supplier_name))
        run_step(driver, "Create Product", lambda: create_product(driver, product_name))
        run_step(driver, "Create Service", lambda: create_service(driver, service_name, dept_name))
        run_step(driver, "Create Additional User", lambda: create_user(driver, extra_username))

        run_step(driver, "Create Cash Sales Invoice", lambda: create_sales_invoice(driver, customer_name, employee_name, service_name, 100, 100, 0, "INV-CASH"))
        run_step(driver, "Create Network Sales Invoice", lambda: create_sales_invoice(driver, customer_name, employee_name, service_name, 120, 0, 120, "INV-NETWORK"))
        run_step(driver, "Create Credit Sales Invoice", lambda: create_sales_invoice(driver, customer_name, employee_name, service_name, 200, 0, 0, "INV-CREDIT"))

        run_step(driver, "Create Cash Purchase", lambda: create_purchase(driver, supplier_name, product_name, 90, "cash", 90, 0, "PUR-CASH"))
        run_step(driver, "Create Network Purchase", lambda: create_purchase(driver, supplier_name, product_name, 110, "network", 0, 110, "PUR-NETWORK"))
        run_step(driver, "Create Credit Purchase", lambda: create_purchase(driver, supplier_name, product_name, 130, "credit", 0, 0, "PUR-CREDIT"))

        run_step(driver, "Tenant Admin Logout", lambda: open_url(driver, "logout.php"))
        run_step(driver, "Super Admin Login For Closing", lambda: superadmin_login(driver))
        run_step(driver, "Run Annual Closing", lambda: run_annual_closing(driver))
        run_step(driver, "Super Admin Logout Final", lambda: open_url(driver, "super_admin_logout.php"))
    finally:
        driver.quit()

    meta = {
        "tag": TAG,
        "tenant_name": TENANT_NAME,
        "tenant_admin_username": TENANT_ADMIN_USERNAME,
        "tenant_admin_password": TENANT_ADMIN_PASSWORD,
        "fiscal_year": FISCAL_YEAR,
        "base_url": BASE_URL,
        "created_at": datetime.now().isoformat(),
        "selenium_failures": FAILURES,
        "steps": STEPS,
    }

    meta_path = ARTIFACT_DIR / f"{TAG}_lifecycle_meta.json"
    meta_path.write_text(json.dumps(meta, ensure_ascii=False, indent=2), encoding="utf-8")

    verify_cmd = ["php", "scripts/lifecycle_verify.php", str(meta_path)]
    verify = subprocess.run(verify_cmd, capture_output=True, text=True)

    verify_json = {}
    try:
        out = verify.stdout or ""
        start = out.find("{")
        out = out[start:] if start >= 0 else out
        verify_json = json.loads(out or "{}")
    except Exception:
        verify_json = {"raw_output": verify.stdout, "summary": {"total": 0, "passed": 0, "failed": 1}, "errors": [{"name": "Verification parse", "details": verify.stdout}]}

    verify_path = ARTIFACT_DIR / f"{TAG}_verification.json"
    verify_path.write_text(json.dumps(verify_json, ensure_ascii=False, indent=2), encoding="utf-8")

    report_path = ARTIFACT_DIR / f"{TAG}_lifecycle_report.md"
    write_markdown(report_path, verify_json)

    print("\nArtifacts:")
    print(f"- {meta_path}")
    print(f"- {verify_path}")
    print(f"- {report_path}")

    has_fail = any(s["status"] == "FAIL" for s in STEPS) or (verify.returncode != 0)
    sys.exit(1 if has_fail else 0)


if __name__ == "__main__":
    main()
