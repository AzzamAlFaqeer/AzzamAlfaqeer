import json
import os
import time
from collections import deque
from datetime import datetime
from pathlib import Path
from urllib.parse import urljoin, urlparse

from selenium import webdriver
from selenium.common.exceptions import TimeoutException, UnexpectedAlertPresentException
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import WebDriverWait

BASE_URL = os.getenv("BASE_URL", "http://127.0.0.1:8090/car_detailing_system").rstrip("/")
EDGE_BINARY = os.getenv("EDGE_BINARY", r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe")
HEADLESS = os.getenv("HEADLESS", "1") != "0"
TIMEOUT = int(os.getenv("SELENIUM_TIMEOUT", "30"))
MAX_PAGES = int(os.getenv("UX_MAX_PAGES", "220"))

TAG = datetime.now().strftime("UX_%Y%m%d_%H%M%S")
ARTIFACT_DIR = Path("storage/selenium")
ARTIFACT_DIR.mkdir(parents=True, exist_ok=True)

TENANT_ADMIN_USERNAME = os.getenv("TENANT_ADMIN_USERNAME", "")
TENANT_ADMIN_PASSWORD = os.getenv("TENANT_ADMIN_PASSWORD", "")
SUPER_USERNAME = os.getenv("SUPER_ADMIN_USERNAME", "superadmin")
SUPER_PASSWORD = os.getenv("SUPER_ADMIN_PASSWORD", "password")


def load_latest_meta_credentials():
    global TENANT_ADMIN_USERNAME, TENANT_ADMIN_PASSWORD
    if TENANT_ADMIN_USERNAME and TENANT_ADMIN_PASSWORD:
        return
    metas = sorted(ARTIFACT_DIR.glob("*_meta.json"), key=lambda p: p.stat().st_mtime, reverse=True)
    for meta in metas:
        try:
            data = json.loads(meta.read_text(encoding="utf-8"))
            u = str(data.get("tenant_admin_username") or "").strip()
            p = str(data.get("tenant_admin_password") or "").strip()
            if u and p:
                TENANT_ADMIN_USERNAME = u
                TENANT_ADMIN_PASSWORD = p
                return
        except Exception:
            continue


def wait_ready(driver, timeout=TIMEOUT):
    WebDriverWait(driver, timeout).until(lambda d: d.execute_script("return document.readyState") == "complete")


def dismiss_alert_if_any(driver):
    try:
        WebDriverWait(driver, 1).until(EC.alert_is_present())
        driver.switch_to.alert.accept()
        return True
    except Exception:
        return False


def safe_get(driver, url):
    last_exc = None
    for _ in range(4):
        try:
            dismiss_alert_if_any(driver)
            driver.get(url)
            wait_ready(driver)
            dismiss_alert_if_any(driver)
            return
        except UnexpectedAlertPresentException as exc:
            last_exc = exc
            dismiss_alert_if_any(driver)
            time.sleep(0.2)
    if last_exc:
        raise last_exc


def tenant_login(driver):
    safe_get(driver, f"{BASE_URL}/login.php")
    form = WebDriverWait(driver, TIMEOUT).until(
        EC.visibility_of_element_located((By.XPATH, "//form[.//input[@name='username'] and .//input[@name='password']]"))
    )
    user = form.find_element(By.NAME, "username")
    pw = form.find_element(By.NAME, "password")
    user.clear()
    user.send_keys(TENANT_ADMIN_USERNAME)
    pw.clear()
    pw.send_keys(TENANT_ADMIN_PASSWORD)
    form.find_element(By.CSS_SELECTOR, "button[type='submit'], input[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: "login.php" not in d.current_url.lower())


def super_login(driver):
    safe_get(driver, f"{BASE_URL}/super_admin_login.php")
    form = WebDriverWait(driver, TIMEOUT).until(
        EC.visibility_of_element_located((By.XPATH, "//form[.//input[@name='username'] and .//input[@name='password']]"))
    )
    user = form.find_element(By.NAME, "username")
    pw = form.find_element(By.NAME, "password")
    user.clear()
    user.send_keys(SUPER_USERNAME)
    pw.clear()
    pw.send_keys(SUPER_PASSWORD)
    form.find_element(By.CSS_SELECTOR, "button[type='submit'], input[type='submit']").click()
    WebDriverWait(driver, TIMEOUT).until(lambda d: "super_admin_login.php" not in d.current_url.lower())


def auth_open(driver, path, role):
    url = f"{BASE_URL}/{path.lstrip('/')}"
    safe_get(driver, url)
    lower = driver.current_url.lower()
    if role == "tenant" and "login.php" in lower and "super_admin_login.php" not in lower:
        tenant_login(driver)
        safe_get(driver, url)
    if role == "super" and "super_admin_login.php" in lower:
        super_login(driver)
        safe_get(driver, url)


def normalize_path(href, current_url=None):
    if not href:
        return None
    base_for_join = current_url or (BASE_URL + "/")
    full = urljoin(base_for_join, href)
    u = urlparse(full)
    base = urlparse(BASE_URL)
    if u.netloc != base.netloc:
        return None
    if not u.path.startswith(base.path):
        return None
    if any(x in full.lower() for x in ["logout.php", "javascript:", "mailto:", "tel:"]):
        return None
    rel = u.path[len(base.path):].lstrip("/")
    if not rel.endswith(".php"):
        return None
    query = f"?{u.query}" if u.query else ""
    return f"{rel}{query}"


def collect_links(driver):
    hrefs = driver.execute_script(
        """
        return Array.from(document.querySelectorAll('a[href]'))
          .map(a => a.getAttribute('href'))
          .filter(Boolean);
        """
    )
    links = []
    current = driver.current_url
    for href in hrefs:
        p = normalize_path(href, current)
        if p:
            links.append(p)
    seen = set()
    out = []
    for lnk in links:
        if lnk not in seen:
            seen.add(lnk)
            out.append(lnk)
    return out


def page_title(driver):
    t = (driver.title or "").strip()
    if t:
        return t
    h1 = driver.find_elements(By.TAG_NAME, "h1")
    return h1[0].text.strip() if h1 else ""


def test_scroll(driver):
    info = driver.execute_script(
        """
        const sc = document.scrollingElement || document.documentElement;
        return {
          viewport: window.innerHeight || 0,
          scrollHeight: sc ? sc.scrollHeight : 0,
          startY: window.scrollY || 0
        };
        """
    )
    can_scroll = info["scrollHeight"] > (info["viewport"] + 40)
    if not can_scroll:
        return {"has_scroll": False, "ok": True, "details": "No vertical scroll needed"}

    driver.execute_script("window.scrollTo(0, document.body.scrollHeight);")
    end_y = 0
    for _ in range(20):
        time.sleep(0.1)
        end_y = driver.execute_script("return window.scrollY || 0;")
        if end_y >= (info["scrollHeight"] - info["viewport"] - 20):
            break

    driver.execute_script("window.scrollTo(0, 0);")
    top_y = end_y
    for _ in range(30):
        time.sleep(0.1)
        top_y = driver.execute_script("return window.scrollY || 0;")
        if top_y <= 5:
            break
    ok = end_y > info["startY"] and abs(top_y - info["startY"]) <= 5
    return {
        "has_scroll": True,
        "ok": ok,
        "details": f"start={info['startY']} end={end_y} top={top_y} height={info['scrollHeight']}",
    }


def test_back(driver, current_path, role):
    links = collect_links(driver)
    target = None
    for l in links:
        if l != current_path:
            target = l
            break
    if not target:
        return {"ok": True, "details": "No secondary internal link found"}

    auth_open(driver, target, role)
    time.sleep(0.2)
    driver.back()
    wait_ready(driver)
    dismiss_alert_if_any(driver)
    cur = normalize_path(driver.current_url, driver.current_url)
    ok = cur == current_path
    return {"ok": ok, "details": f"target={target} back_to={cur}"}


def audit_role(driver, role, seeds):
    visited = {}
    q = deque(seeds)
    while q and len(visited) < MAX_PAGES:
        path = q.popleft()
        if path in visited:
            continue
        rec = {
            "role": role,
            "path": path,
            "url": f"{BASE_URL}/{path}",
            "title": "",
            "load_ok": False,
            "scroll_ok": None,
            "scroll_details": "",
            "back_ok": None,
            "back_details": "",
            "issues": [],
        }
        try:
            for attempt in range(2):
                try:
                    auth_open(driver, path, role)
                    break
                except TimeoutException:
                    if attempt == 1:
                        raise
            rec["load_ok"] = True
            current_lower = driver.current_url.lower()
            if path != "login.php" and "login.php" in current_lower and "super_admin_login.php" not in current_lower:
                rec["issues"].append("Redirected to tenant login page unexpectedly")
            if path != "super_admin_login.php" and "super_admin_login.php" in current_lower:
                rec["issues"].append("Redirected to super admin login page unexpectedly")
            rec["title"] = page_title(driver)
            if not rec["title"]:
                rec["issues"].append("Page title/h1 is missing")
            page_src_lower = driver.page_source.lower()
            if "404 not found" in rec["title"].lower() or "404 not found" in page_src_lower:
                rec["issues"].append("404 page is reachable from navigation link")
            sc = test_scroll(driver)
            rec["scroll_ok"] = sc["ok"]
            rec["scroll_details"] = sc["details"]
            if not sc["ok"]:
                rec["issues"].append("Scroll behavior not working as expected")
            bk = test_back(driver, path, role)
            rec["back_ok"] = bk["ok"]
            rec["back_details"] = bk["details"]
            if not bk["ok"]:
                rec["issues"].append("Browser back did not return to previous page")
            for lnk in collect_links(driver):
                if lnk not in visited and lnk not in q and len(visited) + len(q) < MAX_PAGES:
                    q.append(lnk)
        except TimeoutException as exc:
            rec["issues"].append(f"Timeout loading page: {exc}")
        except Exception as exc:
            rec["issues"].append(f"Unhandled error: {type(exc).__name__}: {exc}")
        visited[path] = rec
    return list(visited.values())


def write_report(results):
    by_issue = [r for r in results if r["issues"]]
    by_issue.sort(key=lambda r: len(r["issues"]), reverse=True)
    passed = sum(1 for r in results if not r["issues"])
    summary = {
        "tag": TAG,
        "base_url": BASE_URL,
        "pages_checked": len(results),
        "pages_passed": passed,
        "pages_with_issues": len(by_issue),
        "issues": by_issue,
        "results": results,
    }

    json_path = ARTIFACT_DIR / f"{TAG}_ux_report.json"
    md_path = ARTIFACT_DIR / f"{TAG}_ux_report.md"
    json_path.write_text(json.dumps(summary, ensure_ascii=False, indent=2), encoding="utf-8")

    lines = []
    lines.append(f"# UX Audit Report ({TAG})")
    lines.append("")
    lines.append(f"- Base URL: `{BASE_URL}`")
    lines.append(f"- Pages checked: **{len(results)}**")
    lines.append(f"- Passed: **{passed}**")
    lines.append(f"- With issues: **{len(by_issue)}**")
    lines.append("")
    lines.append("## Critical Findings")
    if not by_issue:
        lines.append("- No issues found.")
    else:
        for i, r in enumerate(by_issue, 1):
            lines.append(f"{i}. `{r['role']}` - `{r['path']}`")
            for issue in r["issues"]:
                lines.append(f"   - {issue}")
            lines.append(f"   - Scroll: `{r['scroll_details']}`")
            lines.append(f"   - Back: `{r['back_details']}`")
    lines.append("")
    lines.append("## Page Matrix")
    lines.append("| Role | Path | Load | Scroll | Back | Issues |")
    lines.append("|---|---|---|---|---|---|")
    for r in results:
        lines.append(
            f"| {r['role']} | `{r['path']}` | {'OK' if r['load_ok'] else 'FAIL'} | "
            f"{'OK' if r['scroll_ok'] else 'FAIL'} | {'OK' if r['back_ok'] else 'FAIL'} | {len(r['issues'])} |"
        )
    md_path.write_text("\n".join(lines), encoding="utf-8")
    return json_path, md_path, summary


def main():
    load_latest_meta_credentials()
    if not TENANT_ADMIN_USERNAME or not TENANT_ADMIN_PASSWORD:
        print("ERROR: tenant credentials are missing. Set TENANT_ADMIN_USERNAME/TENANT_ADMIN_PASSWORD.")
        return 3

    options = webdriver.EdgeOptions()
    options.use_chromium = True
    options.binary_location = EDGE_BINARY
    if HEADLESS:
        options.add_argument("--headless=new")
    options.add_argument("--disable-gpu")
    options.add_argument("--window-size=1600,1200")
    options.add_argument("--log-level=3")

    driver = webdriver.Edge(options=options)
    driver.set_page_load_timeout(TIMEOUT + 30)
    try:
        tenant_seeds = [
            "index.php",
            "modules/settings/institution.php",
            "modules/settings/financial_periods.php",
        ]
        super_seeds = [
            "super_admin/index.php",
            "super_admin/tenants.php",
            "modules/platform/annual_closing/index.php",
        ]
        results = []
        results.extend(audit_role(driver, "tenant", tenant_seeds))
        results.extend(audit_role(driver, "super", super_seeds))

        json_path, md_path, summary = write_report(results)
        print(f"REPORT_JSON={json_path}")
        print(f"REPORT_MD={md_path}")
        print(f"PAGES={summary['pages_checked']}")
        print(f"ISSUES={summary['pages_with_issues']}")
        return 0 if summary["pages_with_issues"] == 0 else 2
    finally:
        driver.quit()


if __name__ == "__main__":
    raise SystemExit(main())
