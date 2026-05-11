import { Link } from 'react-router-dom';
import './ReportsPage.css';

const reportCards = [
  { icon: 'fa-chart-line', title: 'تقرير الإيرادات', desc: 'متابعة الفواتير والمقبوضات وصافي التشغيل', route: '/reports/daily', badge: 'تشغيلي', color: 'revenue' },
  { icon: 'fa-sack-dollar', title: 'الأرباح والخسائر', desc: 'الإيرادات والتكاليف والمصروفات وصافي الربح', route: '/reports/pnl', badge: 'مالي', color: 'profit' },
  { icon: 'fa-hand-holding-dollar', title: 'تقرير الذمم', desc: 'العملاء المدينين والفواتير الآجلة وأعمار الذمم', route: '/customer-credit', badge: 'تحصيل', color: 'credit' },
  { icon: 'fa-users', title: 'دفتر تحصيل العملاء', desc: 'تقرير ageing للعملاء مع تصنيف الأيام', route: '/reports/daily', badge: 'تحصيل', color: 'ar' },
  { icon: 'fa-truck', title: 'دفتر ذمم الموردين', desc: 'تقرير ذمم الموردين مع أعمار الذمم', route: '/suppliers', badge: 'تحصيل', color: 'ap' },
  { icon: 'fa-file-lines', title: 'كشف الحساب', desc: 'كشف تفصيلي لحركة العملاء والموردين', route: '/customer-statements', badge: 'تحليلي', color: 'statement' },
  { icon: 'fa-book', title: 'قيود اليومية', desc: 'القيود المحاسبية الأصلية والعكسية', route: '/reports/journal', badge: 'محاسبي', color: 'journal' },
  { icon: 'fa-pen-to-square', title: 'قيد يدوي', desc: 'إدخال قيد يومية يدوي وترحيله', route: '/reports/journal', badge: 'محاسبي', color: 'manual' },
  { icon: 'fa-book-open', title: 'دفتر الأستاذ', desc: 'حركة كل حساب مع الرصيد الافتتاحي والجارٍ', route: '/reports/ledger', badge: 'أستاذ', color: 'ledger' },
  { icon: 'fa-books', title: 'دفتر الأستاذ العام', desc: 'جميع الحسابات في صفحة واحدة مع أرصدتها', route: '/reports/ledger', badge: 'محاسبي', color: 'gl' },
  { icon: 'fa-scale-balanced', title: 'ميزان المراجعة', desc: 'الأرصدة الافتتاحية والحركة والفروقات', route: '/reports/trial-balance', badge: 'مراجعة', color: 'trial' },
  { icon: 'fa-sitemap', title: 'شجرة الحسابات', desc: 'دليل الحسابات مرتب حسب طبيعة الحساب', route: '/reports/chart-of-accounts', badge: 'دليل', color: 'coa' },
  { icon: 'fa-building-columns', title: 'قائمة المركز المالي', desc: 'الأصول والخصوم وحقوق الملكية', route: '/reports/balance-sheet', badge: 'مالي', color: 'balance' },
  { icon: 'fa-calendar', title: 'الفترات المحاسبية', desc: 'إدارة الفترات وإقفال نهاية الشهر', route: '/settings/financial-periods', badge: 'محاسبي', color: 'periods' },
  { icon: 'fa-money-bill-trend-up', title: 'قائمة التدفقات النقدية', desc: 'الرصيد الافتتاحي والتدفقات وصافي الحركة', route: '/reports/cash-flow', badge: 'تدفقات', color: 'cashflow' },
  { icon: 'fa-money-check-dollar', title: 'الرواتب والعمولات', desc: 'مستحقات الموظفين والعمولات والسلف', route: '/payroll-report', badge: 'موظفون', color: 'payroll' },
  { icon: 'fa-user-shield', title: 'سجل التدقيق', desc: 'مراجعة شاملة لكل العمليات', route: '/reports', badge: 'مراجعة', color: 'audit' },
  { icon: 'fa-chart-column', title: 'تقرير الأصول الثابتة', desc: 'التكلفة ومجمع الإهلاك والرصد الدفتري', route: '/fixed-assets', badge: 'أصول', color: 'assets' },
];

export default function ReportsPage() {
  return (
    <div className="container-fluid reports-page">
      <div className="page-card">
        <div className="reports-header">
          <h2>مركز التقارير الشامل</h2>
          <p>جميع التقارير المالية والتشغيلية في مكان واحد مع وصول سريع.</p>
        </div>
        <div className="reports-grid">
          {reportCards.map((report, idx) => (
            <Link className={`report-card report-card--${report.color}`} key={idx} to={report.route}>
              <div className="report-card__icon"><i className={`fas ${report.icon}`}></i></div>
              <div className="report-card__content">
                <h4>{report.title}</h4>
                <p>{report.desc}</p>
              </div>
              <div className="report-card__badge">{report.badge}</div>
            </Link>
          ))}
        </div>
      </div>
    </div>
  );
}
