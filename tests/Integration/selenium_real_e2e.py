import os
import sys
import time
import traceback
from datetime import datetime
from urllib.parse import urljoin

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import TimeoutException, NoAlertPresentException

BASE_URL = os.getenv("BASE_URL", "http://127.0.0.1:8090/car_detailing_system").rstrip("/")
HEADLESS = os.getenv("HEADLESS", "1") != "0"
TIMEOUT = int(os.getenv("SELENIUM_TIMEOUT", "20"))
EDGE_BINARY = os.getenv("EDGE_BINARY", r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe")

RESULTS = []
FAILURES = []


def log_ok(step: str, details: str = ""):
    RESULTS.append(("PASS", step, details))
    print(f"PASS | {step} | {details}")


def log_fail(step: str, details: str):
    FAILURES.append((step, details))
    RESULTS.append(("FAIL", step, details))
    print(f"FAIL | {step} | {details}")


def now_tag() -> str:
    return datetime.now().strftime("%Y%m%d_%H%M%S")


def safe_screenshot(driver, step):
    os.makedirs("storage/selenium", exist_ok=True)
    path = os.path.join("storage", "selenium", f"{now_tag()}_{step.replace(' ', '_')}.png")
    try:
        driver.save_screenshot(path)
        return path
    except Exception:
        return ""


def wait_visible(driver, by, value, timeout=TIMEOUT):
    return WebDriverWait(driver, timeout).until(EC.visibility_of_element_located((by, value)))


def wait_clickable(driver, by, value, timeout=TIMEOUT):
    return WebDriverWait(driver, timeout).until(EC.element_to_be_clickable((by, value)))


def wait_text_absent(driver, text, timeout=TIMEOUT):
    end = time.time() + timeout
    while time.time() < end:
        if text not in driver.page_source:
            return True
        time.sleep(0.4)
    return False


def clear_and_type(elem, value):
    elem.clear()
    elem.send_keys(value)


def assert_no_php_error(driver, step):
    src = driver.page_source
    bad = [
        "Fatal error",
        "Parse error",
        "Uncaught Exception",
        "Uncaught Error",
        "PDOException",
    ]
    hits = [x for x in bad if x in src]
    if hits:
        raise AssertionError(f"{step}: Found PHP/runtime error markers: {', '.join(hits)}")


def open_page(driver, relative, step):
    driver.get(urljoin(BASE_URL + "/", relative.lstrip("/")))
    WebDriverWait(driver, TIMEOUT).until(lambda d: d.execute_script("return document.readyState") == "complete")
    assert_no_php_error(driver, step)


def login(driver):
    step = "Login"
    open_page(driver, "login.php", step)

    passwords = ["admin123", "password", "123456", "admin"]
    for pwd in passwords:
        try:
            user = wait_visible(driver, By.NAME, "username")
            pw = wait_visible(driver, By.NAME, "password")
            clear_and_type(user, "admin")
            clear_and_type(pw, pwd)
            wait_clickable(driver, By.CSS_SELECTOR, "button[type='submit']").click()
            WebDriverWait(driver, 8).until(lambda d: "login.php" not in d.current_url)
            if "login.php" not in driver.current_url:
                assert_no_php_error(driver, step)
                log_ok(step, f"Logged in as admin (password used: {pwd})")
                return
        except Exception:
            pass
        open_page(driver, "login.php", step)

    raise AssertionError("Could not login with known credentials (admin123/password/123456/admin)")


def crawl_sidebar_pages(driver):
    step = "Sidebar Pages Smoke"
    open_page(driver, "index.php", step)

    anchors = driver.find_elements(By.CSS_SELECTOR, "a.nav-link[href]")
    urls = []
    seen = set()
    for a in anchors:
        href = a.get_attribute("href") or ""
        if not href.startswith(BASE_URL):
            continue
        if "#" in href:
            continue
        if href in seen:
            continue
        seen.add(href)
        urls.append(href)

    visited = 0
    for u in urls:
        driver.get(u)
        WebDriverWait(driver, TIMEOUT).until(lambda d: d.execute_script("return document.readyState") == "complete")
        assert_no_php_error(driver, f"Open {u}")
        visited += 1

    log_ok(step, f"Visited {visited} sidebar pages without PHP/runtime errors")


def crud_departments(driver):
    step = "CRUD Departments"
    unique = f"قسم-سيلينيوم-{int(time.time())}"

    open_page(driver, "modules/services/departments.php", step)

    wait_clickable(driver, By.CSS_SELECTOR, 'button[data-bs-target="#departmentModal"]').click()
    wait_visible(driver, By.ID, "departmentModal")

    clear_and_type(wait_visible(driver, By.ID, "departmentName"), unique)
    clear_and_type(wait_visible(driver, By.ID, "departmentNameEn"), "Selenium Dept")
    clear_and_type(wait_visible(driver, By.ID, "departmentDescription"), "auto-created by selenium")
    wait_clickable(driver, By.CSS_SELECTOR, "#departmentModal button[type='submit']").click()

    WebDriverWait(driver, TIMEOUT).until(lambda d: unique in d.page_source)

    row = driver.find_element(By.XPATH, f"//tr[.//strong[contains(normalize-space(), '{unique}')]]")
    row.find_element(By.CSS_SELECTOR, "button.btn-outline-primary").click()

    wait_visible(driver, By.ID, "departmentModal")
    clear_and_type(wait_visible(driver, By.ID, "departmentDescription"), "updated by selenium")
    wait_clickable(driver, By.CSS_SELECTOR, "#departmentModal button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: unique in d.page_source)

    row = driver.find_element(By.XPATH, f"//tr[.//strong[contains(normalize-space(), '{unique}')]]")
    row.find_element(By.CSS_SELECTOR, "button.btn-outline-danger").click()
    WebDriverWait(driver, TIMEOUT).until(EC.alert_is_present())
    driver.switch_to.alert.accept()
    if not wait_text_absent(driver, unique, TIMEOUT):
        raise AssertionError("Department still visible after delete/archive")

    log_ok(step, f"Created, edited, archived: {unique}")


def crud_customers(driver):
    step = "CRUD Customers"
    ts = int(time.time())
    unique = f"عميل-سيلينيوم-{ts}"
    phone = f"0559{ts % 1000000:06d}"[:10]
    new_phone = f"0569{ts % 1000000:06d}"[:10]

    open_page(driver, "modules/customers/index.php", step)

    wait_clickable(driver, By.CSS_SELECTOR, 'button[data-bs-target="#customerModal"]').click()
    wait_visible(driver, By.ID, "customerModal")

    clear_and_type(wait_visible(driver, By.ID, "customerName"), unique)
    clear_and_type(wait_visible(driver, By.ID, "customerPhone"), phone)
    clear_and_type(wait_visible(driver, By.ID, "customerAddress"), "Riyadh")
    clear_and_type(wait_visible(driver, By.ID, "customerNotes"), "created by selenium")
    wait_clickable(driver, By.CSS_SELECTOR, "#customerModal button[type='submit']").click()

    WebDriverWait(driver, TIMEOUT).until(lambda d: unique in d.page_source)

    row = driver.find_element(By.XPATH, f"//tr[.//*[contains(normalize-space(), '{unique}')]]")
    row.find_element(By.CSS_SELECTOR, "button.btn-outline-primary").click()

    wait_visible(driver, By.ID, "customerModal")
    clear_and_type(wait_visible(driver, By.ID, "customerPhone"), new_phone)
    wait_clickable(driver, By.CSS_SELECTOR, "#customerModal button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: unique in d.page_source and new_phone in d.page_source)

    row = driver.find_element(By.XPATH, f"//tr[.//*[contains(normalize-space(), '{unique}')]]")
    row.find_element(By.CSS_SELECTOR, "button.btn-outline-danger").click()
    WebDriverWait(driver, TIMEOUT).until(EC.alert_is_present())
    driver.switch_to.alert.accept()
    if not wait_text_absent(driver, unique, TIMEOUT):
        raise AssertionError("Customer still visible after delete/archive")

    log_ok(step, f"Created, edited, archived: {unique}")


def crud_services(driver):
    step = "CRUD Services"
    unique = f"خدمة-سيلينيوم-{int(time.time())}"

    open_page(driver, "modules/services/index.php", step)

    wait_clickable(driver, By.CSS_SELECTOR, 'button[data-bs-target="#serviceModal"]').click()
    wait_visible(driver, By.ID, "serviceModal")

    clear_and_type(wait_visible(driver, By.ID, "serviceName"), unique)
    clear_and_type(wait_visible(driver, By.ID, "servicePrice"), "99")
    clear_and_type(wait_visible(driver, By.ID, "serviceDuration"), "45")
    clear_and_type(wait_visible(driver, By.ID, "serviceCommission"), "10")
    wait_clickable(driver, By.CSS_SELECTOR, "#serviceModal button[type='submit']").click()

    WebDriverWait(driver, TIMEOUT).until(lambda d: unique in d.page_source)

    row = driver.find_element(By.XPATH, f"//tr[.//*[contains(normalize-space(), '{unique}')]]")
    row.find_element(By.CSS_SELECTOR, "button.btn-outline-primary").click()

    wait_visible(driver, By.ID, "serviceModal")
    clear_and_type(wait_visible(driver, By.ID, "servicePrice"), "149")
    wait_clickable(driver, By.CSS_SELECTOR, "#serviceModal button[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: unique in d.page_source)

    row = driver.find_element(By.XPATH, f"//tr[.//*[contains(normalize-space(), '{unique}')]]")
    row.find_element(By.CSS_SELECTOR, "button.btn-outline-danger").click()
    WebDriverWait(driver, TIMEOUT).until(EC.alert_is_present())
    driver.switch_to.alert.accept()
    if not wait_text_absent(driver, unique, TIMEOUT):
        raise AssertionError("Service still visible after delete/archive")

    log_ok(step, f"Created, edited, archived: {unique}")


def crud_products(driver):
    step = "CRUD Products"
    unique = f"منتج-سيلينيوم-{int(time.time())}"

    open_page(driver, "modules/products/index.php", step)

    add_form = driver.find_element(By.XPATH, "//form[.//input[@name='action' and @value='add']]")
    clear_and_type(add_form.find_element(By.NAME, "name"), unique)
    clear_and_type(add_form.find_element(By.NAME, "description"), "created by selenium")
    clear_and_type(add_form.find_element(By.NAME, "min_stock"), "1")
    clear_and_type(add_form.find_element(By.NAME, "avg_cost"), "20")
    clear_and_type(add_form.find_element(By.NAME, "selling_price"), "35")
    add_form.find_element(By.CSS_SELECTOR, "button[type='submit']").click()

    WebDriverWait(driver, TIMEOUT).until(lambda d: unique in d.page_source)

    row = driver.find_element(By.XPATH, f"//tr[.//*[contains(normalize-space(), '{unique}')]]")
    row.find_element(By.CSS_SELECTOR, "a.btn-outline-primary").click()

    edit_form = driver.find_element(By.XPATH, "//form[.//input[@name='action' and @value='edit']]")
    clear_and_type(edit_form.find_element(By.NAME, "selling_price"), "49")
    edit_form.find_element(By.CSS_SELECTOR, "button[type='submit']").click()

    WebDriverWait(driver, TIMEOUT).until(lambda d: unique in d.page_source)

    row = driver.find_element(By.XPATH, f"//tr[.//*[contains(normalize-space(), '{unique}')]]")
    row.find_element(By.CSS_SELECTOR, "button.btn-outline-danger").click()
    WebDriverWait(driver, TIMEOUT).until(EC.alert_is_present())
    driver.switch_to.alert.accept()
    if not wait_text_absent(driver, unique, TIMEOUT):
        raise AssertionError("Product still visible after archive")

    log_ok(step, f"Created, edited, archived: {unique}")


def logout(driver):
    step = "Logout"
    open_page(driver, "logout.php", step)
    WebDriverWait(driver, TIMEOUT).until(lambda d: "login.php" in d.current_url)
    log_ok(step, "Session closed and redirected to login")


def run_step(driver, name, fn):
    try:
        fn(driver)
    except Exception as exc:
        shot = safe_screenshot(driver, name)
        detail = f"{exc}"
        if shot:
            detail += f" | screenshot={shot}"
        log_fail(name, detail)
        print(traceback.format_exc())


def main():
    edge_opts = webdriver.EdgeOptions()
    if HEADLESS:
        edge_opts.add_argument("--headless=new")
    edge_opts.add_argument("--window-size=1600,1200")
    edge_opts.add_argument("--disable-gpu")
    edge_opts.add_argument("--no-sandbox")
    edge_opts.add_argument("--disable-dev-shm-usage")
    if os.path.exists(EDGE_BINARY):
        edge_opts.binary_location = EDGE_BINARY

    driver = webdriver.Edge(options=edge_opts)
    driver.set_page_load_timeout(60)

    try:
        run_step(driver, "Login", login)
        if FAILURES:
            raise RuntimeError("Login failed, cannot continue")

        run_step(driver, "Sidebar Pages Smoke", crawl_sidebar_pages)
        run_step(driver, "CRUD Departments", crud_departments)
        run_step(driver, "CRUD Customers", crud_customers)
        run_step(driver, "CRUD Services", crud_services)
        run_step(driver, "CRUD Products", crud_products)
        run_step(driver, "Logout", logout)
    finally:
        driver.quit()

    print("\n=== Selenium Real E2E Summary ===")
    total = len(RESULTS)
    passed = sum(1 for r in RESULTS if r[0] == "PASS")
    failed = sum(1 for r in RESULTS if r[0] == "FAIL")
    print(f"Total steps: {total}")
    print(f"Passed: {passed}")
    print(f"Failed: {failed}")

    if FAILURES:
        print("\nFailures:")
        for step, details in FAILURES:
            print(f"- {step}: {details}")
        sys.exit(1)


if __name__ == "__main__":
    main()
