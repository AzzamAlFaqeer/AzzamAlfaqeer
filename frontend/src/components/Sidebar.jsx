import { useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';

function NavItem({ icon, label, href, to, active, hasSubmenu, expanded, onToggle, children, external }) {
  if (hasSubmenu) {
    return (
      <li className="nav-item">
        <button className={`nav-link nav-link-btn ${active ? 'active' : ''}`} onClick={onToggle}>
          <i className={`fas ${icon}`}></i>
          <span>{label}</span>
          <i className={`fas fa-chevron-down nav-caret ${expanded ? 'rotated' : ''}`}></i>
        </button>
        <ul className={`collapse ${expanded ? 'show' : ''}`}>
          {children}
        </ul>
      </li>
    );
  }
  const linkProps = to ? { to } : external ? { href, target: '_self' } : { href };
  const Comp = to ? Link : 'a';
  return (
    <li className="nav-item">
      <Comp className={`nav-link ${active ? 'active' : ''}`} {...linkProps}>
        <i className={`fas ${icon}`}></i>
        <span>{label}</span>
      </Comp>
    </li>
  );
}

function SubItem({ icon, label, href, to, active, external }) {
  const linkProps = to ? { to } : external ? { href, target: '_self' } : { href };
  const Comp = to ? Link : 'a';
  return (
    <li className="nav-item">
      <Comp className={`nav-link ps-4 ${active ? 'active' : ''}`} {...linkProps}>
        <i className={`fas ${icon}`}></i>
        <span>{label}</span>
      </Comp>
    </li>
  );
}

export default function Sidebar({ config, isOpen }) {
  const location = useLocation();
  const path = location.pathname;
  const { user, logout } = useAuth();
  const [expandedMenus, setExpandedMenus] = useState({});

  if (!config) return null;

  const isAdmin = config.is_admin;
  const isSuperAdmin = config.is_super_admin;

  const toggleMenu = (key) => {
    setExpandedMenus((prev) => ({ ...prev, [key]: !prev[key] }));
  };

  const isActive = (patterns) => patterns.some((p) => path.includes(p));

  return (
    <aside className={`sidebar ${isOpen ? 'active' : ''}`} id="sidebar">
      <div className="sidebar-panel">
        <div className="sidebar-brand">
          <div className="brand-mark">
            <i className="fas fa-car-side"></i>
          </div>
          <div className="brand-copy">
            <div className="brand-title">إدارة محل التلميع</div>
            <div className="brand-subtitle">تشغيل ومحاسبة وتقارير بشكل واضح</div>
          </div>
        </div>

        <nav className="sidebar-nav">
          <ul className="nav flex-column">
            <NavItem
              icon="fa-home"
              label="الرئيسية"
              to="/"
              active={path === '/' || path === ''}
            />

            {isSuperAdmin && config.has_platform && (
              <>
                <NavItem
                  icon="fa-tachometer-alt"
                  label="لوحة التحكم"
                  to="/super-admin"
                  active={isActive(['/super-admin'])}
                />
                <NavItem
                  icon="fa-building"
                  label="المؤسسات"
                  to="/platform/tenants"
                  active={isActive(['/platform/tenants'])}
                />
                <NavItem
                  icon="fa-file-contract"
                  label="الإقفال السنوي"
                  to="/super-admin/annual-closing"
                  active={isActive(['/annual-closing'])}
                />
              </>
            )}

            {!isSuperAdmin && config.has_invoices && (
              <>
                <NavItem
                  icon="fa-cash-register"
                  label="نقطة البيع"
                  to="/pos"
                  active={isActive(['/pos'])}
                />
                <NavItem
                  icon="fa-file-invoice"
                  label="الفواتير"
                  to="/invoices"
                  active={isActive(['/invoices'])}
                />
              </>
            )}

            {config.has_customers && (
              <NavItem
                icon="fa-users"
                label="العملاء"
                hasSubmenu
                expanded={expandedMenus.customers}
                onToggle={() => toggleMenu('customers')}
                active={isActive(['/customers'])}
              >
                <SubItem icon="fa-address-book" label="إدارة العملاء" to="/customers" active={isActive(['/customers'])} />
                <SubItem icon="fa-hand-holding-dollar" label="الذمم" to="/customer-credit" active={isActive(['/customer-credit'])} />
                {config.has_invoices && (
                  <SubItem icon="fa-file-lines" label="كشوف الحساب" to="/customer-statements" active={isActive(['/customer-statements'])} />
                )}
              </NavItem>
            )}

            {config.has_services && (
              <>
                <NavItem
                  icon="fa-concierge-bell"
                  label="الخدمات"
                  to="/services"
                  active={isActive(['/services'])}
                />
                <NavItem
                  icon="fa-layer-group"
                  label="أقسام الخدمات"
                  to="/departments"
                  active={isActive(['/departments'])}
                />
              </>
            )}

            {(config.has_products || config.has_purchases || config.has_suppliers) && (
              <NavItem
                icon="fa-boxes"
                label="المخزون والمشتريات"
                hasSubmenu
                expanded={expandedMenus.inventory}
                onToggle={() => toggleMenu('inventory')}
                active={isActive(['/products', '/purchases', '/suppliers'])}
              >
                {config.has_products && (
                  <SubItem icon="fa-box-open" label="المنتجات" to="/products" active={isActive(['/products'])} />
                )}
                {config.has_products && (
                  <SubItem icon="fa-right-left" label="الصرف المخزني" to="/inventory-issues" active={isActive(['/inventory-issues'])} />
                )}
                {config.has_purchases && (
                  <SubItem icon="fa-cart-plus" label="المشتريات" to="/purchases" active={isActive(['/purchases'])} />
                )}
                {config.has_suppliers && (
                  <SubItem icon="fa-truck" label="الموردون" to="/suppliers" active={isActive(['/suppliers'])} />
                )}
              </NavItem>
            )}

            {config.has_employees && (
              <NavItem
                icon="fa-user-tie"
                label="الموظفون"
                hasSubmenu
                expanded={expandedMenus.employees}
                onToggle={() => toggleMenu('employees')}
                active={isActive(['/employees'])}
              >
                <SubItem icon="fa-id-badge" label="إدارة الموظفين" to="/employees" active={isActive(['/employees'])} />
                <SubItem icon="fa-list-check" label="السلف والغرامات" to="/employee-adjustments" active={isActive(['/employee-adjustments'])} />
                <SubItem icon="fa-money-check-dollar" label="صرف الرواتب" to="/payroll" active={isActive(['/payroll'])} />
                <SubItem icon="fa-chart-line" label="تقارير الرواتب" to="/payroll-report" active={isActive(['/payroll-report'])} />
              </NavItem>
            )}

            {isAdmin && config.has_users && (
              <NavItem
                icon="fa-user-shield"
                label="المستخدمون والصلاحيات"
                to="/users"
                active={isActive(['/users'])}
              />
            )}

            {config.has_expenses && (
              <NavItem
                icon="fa-receipt"
                label="المصروفات"
                hasSubmenu
                expanded={expandedMenus.expenses}
                onToggle={() => toggleMenu('expenses')}
                active={isActive(['/expenses'])}
              >
                <SubItem icon="fa-file-invoice-dollar" label="إدارة المصروفات" to="/expenses" active={isActive(['/expenses'])} />
                <SubItem icon="fa-money-bill-transfer" label="توريد الكاش للشبكة" to="/expense-transfers" active={isActive(['/expense-transfers'])} />
              </NavItem>
            )}

            {isAdmin && config.has_payments && (
              <NavItem
                icon="fa-money-check-dollar"
                label="القبض والصرف"
                to="/payments"
                active={isActive(['/payments'])}
              />
            )}

            {config.has_invoices && (
              <NavItem
                icon="fa-chart-column"
                label="التقارير"
                hasSubmenu
                expanded={expandedMenus.reports}
                onToggle={() => toggleMenu('reports')}
                active={isActive(['/reports'])}
              >
                <SubItem icon="fa-gauge-high" label="مركز التقارير" to="/reports" active={isActive(['/reports'])} />
                <SubItem icon="fa-calendar-day" label="الإيرادات" to="/reports/daily" active={isActive(['/reports/daily'])} />
                <SubItem icon="fa-sack-dollar" label="الأرباح والخسائر" to="/reports/pnl" active={isActive(['/reports/pnl'])} />
                {config.has_employees && (
                  <SubItem icon="fa-money-check-dollar" label="الرواتب والعمولات" to="/payroll-report" active={isActive(['/payroll-report'])} />
                )}
                {config.has_fixed_assets && (
                  <SubItem icon="fa-industry" label="الأصول الثابتة" to="/fixed-assets" active={isActive(['/fixed-assets'])} />
                )}
                {isAdmin && (
                  <>
                    <SubItem icon="fa-book" label="قيود اليومية" to="/reports/journal" active={isActive(['/reports/journal'])} />
                    <SubItem icon="fa-book-open" label="دفتر الأستاذ" to="/reports/ledger" active={isActive(['/reports/ledger'])} />
                    <SubItem icon="fa-scale-balanced" label="ميزان المراجعة" to="/reports/trial-balance" active={isActive(['/reports/trial-balance'])} />
                    <SubItem icon="fa-sitemap" label="الشجرة المحاسبية" to="/reports/chart-of-accounts" active={isActive(['/reports/chart-of-accounts'])} />
                    <SubItem icon="fa-building-columns" label="المركز المالي" to="/reports/balance-sheet" active={isActive(['/reports/balance-sheet'])} />
                  </>
                )}
                {(config.has_invoices || config.has_expenses) && (
                  <SubItem icon="fa-money-bill-trend-up" label="التدفقات النقدية" to="/reports/cash-flow" active={isActive(['/reports/cash-flow'])} />
                )}
              </NavItem>
            )}

            <NavItem
              icon="fa-sliders"
              label="الإعدادات والمساعدة"
              hasSubmenu
              expanded={expandedMenus.settings}
              onToggle={() => toggleMenu('settings')}
              active={isActive(['/settings/', '/help/', '/platform/'])}
            >
              {isAdmin && config.has_institution_settings && (
                <>
                  <SubItem icon="fa-building" label="بيانات المؤسسة" to="/settings" active={isActive(['/settings'])} />
                  <SubItem icon="fa-calendar-days" label="إعدادات السنة المالية" to="/settings/financial-periods" active={isActive(['/settings/financial-periods'])} />
                </>
              )}
              {isAdmin && config.has_backups && (
                <SubItem icon="fa-database" label="النسخ الاحتياطي" to="/settings/backup" active={isActive(['/settings/backup'])} />
              )}
              <SubItem icon="fa-palette" label="المظهر والثيمات" to="/settings/themes" active={isActive(['/settings/themes'])} />
              {isSuperAdmin && config.has_platform && (
                <SubItem icon="fa-building-circle-check" label="إدارة المؤسسات" to="/platform/tenants" active={isActive(['/platform/tenants'])} />
              )}
              <SubItem icon="fa-circle-info" label="دليل النظام" to="/help/guide" active={isActive(['/help/guide'])} />
              <SubItem icon="fa-code" label="معلومات المبرمج" to="/help/developer" active={isActive(['/help/developer'])} />
            </NavItem>

            <li className="nav-item mt-2">
              <button className="nav-link nav-link-logout app-text-danger border-0 bg-transparent w-100 text-start" onClick={logout}>
                <i className="fas fa-sign-out-alt"></i>
                <span>تسجيل الخروج</span>
              </button>
            </li>
          </ul>
        </nav>

        <div className="sidebar-user">
          <div className="sidebar-user-avatar">
            <i className="fas fa-user"></i>
          </div>
          <div className="sidebar-user-info">
            <strong>{user?.full_name || 'مستخدم'}</strong>
            <span>{user?.role || ''}</span>
          </div>
        </div>
      </div>
    </aside>
  );
}
