import { useState } from 'react';
import { Link, useLocation } from 'react-router-dom';

const PAGE_TITLES = {
  '/': 'الرئيسية',
  '/pos': 'نقطة البيع',
  '/invoices': 'الفواتير',
  '/customers': 'العملاء',
  '/customer-credit': 'ذمم العملاء',
  '/customer-statements': 'كشوف الحساب',
  '/services': 'الخدمات',
  '/departments': 'أقسام الخدمات',
  '/products': 'المنتجات',
  '/inventory-issues': 'الصرف المخزني',
  '/purchases': 'المشتريات',
  '/suppliers': 'الموردون',
  '/employees': 'الموظفون',
  '/employee-adjustments': 'السلف والغرامات',
  '/payroll': 'صرف الرواتب',
  '/payroll-report': 'تقرير الرواتب',
  '/users': 'المستخدمون والصلاحيات',
  '/expenses': 'المصروفات',
  '/expense-transfers': 'توريد الكاش',
  '/payments': 'القبض والصرف',
  '/reports': 'التقارير',
  '/reports/daily': 'تقرير الإيرادات',
  '/reports/pnl': 'الأرباح والخسائر',
  '/reports/journal': 'قيود اليومية',
  '/reports/ledger': 'دفتر الأستاذ',
  '/reports/trial-balance': 'ميزان المراجعة',
  '/reports/chart-of-accounts': 'الشجرة المحاسبية',
  '/reports/balance-sheet': 'المركز المالي',
  '/reports/cash-flow': 'التدفقات النقدية',
  '/fixed-assets': 'الأصول الثابتة',
  '/settings': 'الإعدادات',
  '/settings/backup': 'النسخ الاحتياطي',
  '/settings/financial-periods': 'إعدادات السنة المالية',
  '/settings/themes': 'إعدادات المظهر',
  '/help/guide': 'دليل النظام',
  '/help/developer': 'معلومات المبرمج',
  '/platform/tenants': 'إدارة المؤسسات',
  '/super-admin': 'لوحة تحكم مدير المنصة',
  '/super-admin/annual-closing': 'الإقفال السنوي',
};

export default function Header({ user, onToggleSidebar, onLogout }) {
  const [dropdownOpen, setDropdownOpen] = useState(false);
  const location = useLocation();
  const today = new Date().toISOString().split('T')[0];
  const tenantName = user?.tenant_name || '';
  const fullName = user?.full_name || 'مستخدم';
  const role = user?.role || 'user';
  const pageTitle = PAGE_TITLES[location.pathname] || 'الرئيسية';

  return (
    <header className="page-header">
      <div className="page-header__main">
        <button
          className="sidebar-toggle d-lg-none"
          type="button"
          onClick={onToggleSidebar}
          aria-label="فتح القائمة"
        >
          <i className="fas fa-bars"></i>
        </button>
        <div className="page-header__titles">
          <div className="page-header__eyebrow">
            لوحة عمل احترافية{tenantName ? ` | ${tenantName}` : ''}
          </div>
          <h1 className="page-title">{pageTitle}</h1>
        </div>
      </div>

      <div className="page-header__meta">
        <div className="header-date">
          <i className="fas fa-calendar-alt"></i>
          <span>{today}</span>
        </div>

        <div className="dropdown app-dropdown-wrap">
          <button
            className="user-menu"
            type="button"
            onClick={() => setDropdownOpen(!dropdownOpen)}
            aria-expanded={dropdownOpen}
          >
            <span className="user-avatar">
              <i className="fas fa-user"></i>
            </span>
            <span className="user-meta">
              <strong>{fullName}</strong>
              <small>{role}{tenantName ? ` | ${tenantName}` : ''}</small>
            </span>
            <i className={`fas fa-chevron-down user-caret ${dropdownOpen ? 'rotated' : ''}`}></i>
          </button>

          {dropdownOpen && (
            <ul className="dropdown-menu dropdown-menu-end app-dropdown app-dropdown-menu-open">
              <li>
                <Link className="dropdown-item" to="/">
                  <i className="fas fa-house"></i> الرئيسية
                </Link>
              </li>
              <li>
                <button className="dropdown-item app-text-danger" onClick={() => { setDropdownOpen(false); onLogout(); }}>
                  <i className="fas fa-sign-out-alt"></i> تسجيل الخروج
                </button>
              </li>
            </ul>
          )}
        </div>
      </div>
    </header>
  );
}
