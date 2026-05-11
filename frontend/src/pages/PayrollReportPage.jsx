import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function PayrollReportPage() {
  const [report, setReport] = useState([]);
  const [totals, setTotals] = useState({ base_salary: 0, commissions: 0, advances: 0, penalties: 0, net: 0, paid: 0 });
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [month, setMonth] = useState(new Date().toISOString().slice(0, 7));

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get(`?action=payroll_report&month=${month}`);
        const data = res.data.data || [];
        setReport(data);
        const t = { base_salary: 0, commissions: 0, advances: 0, penalties: 0, net: 0, paid: 0 };
        data.forEach((r) => {
          t.base_salary += Number(r.base_salary || 0);
          t.commissions += Number(r.commissions || 0);
          t.advances += Number(r.advances || 0);
          t.penalties += Number(r.penalties || 0);
          t.net += Number(r.net_salary || 0);
          t.paid += Number(r.actual_paid || 0);
        });
        setTotals(t);
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, [month]);

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header">
        <h1 className="page-title">تقرير الرواتب والعمولات</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard className="section-spacing-md">
        <div className="input-month-max">
          <AppInput type="month" label="الشهر" value={month} onChange={(e) => setMonth(e.target.value)} />
        </div>
      </AppCard>
      <div className="stats-grid stats-grid--6 section-spacing-md">
        <AppCard><div className="app-card__body"><div className="app-text-muted">الرواتب</div><div className="metric-value">{totals.base_salary.toFixed(2)}</div></div></AppCard>
        <AppCard><div className="app-card__body"><div className="app-text-muted">العمولات</div><div className="metric-value"><AppBadge tone="success">{totals.commissions.toFixed(2)}</AppBadge></div></div></AppCard>
        <AppCard><div className="app-card__body"><div className="app-text-muted">السلف</div><div className="metric-value"><AppBadge tone="warning">{totals.advances.toFixed(2)}</AppBadge></div></div></AppCard>
        <AppCard><div className="app-card__body"><div className="app-text-muted">الغرامات</div><div className="metric-value"><AppBadge tone="danger">{totals.penalties.toFixed(2)}</AppBadge></div></div></AppCard>
        <AppCard><div className="app-card__body"><div className="app-text-muted">الصافي</div><div className="metric-value metric-value--md">{totals.net.toFixed(2)}</div></div></AppCard>
        <AppCard><div className="app-card__body"><div className="app-text-muted">المدفوع</div><div className="metric-value metric-value--md"><AppBadge tone="success">{totals.paid.toFixed(2)}</AppBadge></div></div></AppCard>
      </div>
      <AppCard >
        <div className="card-header-row"><h3>تفاصيل الرواتب</h3></div>
        <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>الموظف</th><th>الراتب الأساسي</th><th>العمولات</th><th>السلف</th><th>الغرامات</th><th>الصافي</th><th>المدفوع</th><th>المتبقي</th></tr></thead>
            <tbody>
              {report.map((r, i) => (
                <tr key={i}><td>{r.employee_name}</td><td>{Number(r.base_salary).toFixed(2)}</td><td>{Number(r.commissions).toFixed(2)}</td><td><AppBadge tone="warning">-{Number(r.advances).toFixed(2)}</AppBadge></td><td><AppBadge tone="danger">-{Number(r.penalties).toFixed(2)}</AppBadge></td><td className="metric-value">{Number(r.net_salary).toFixed(2)}</td><td>{Number(r.actual_paid).toFixed(2)}</td><td>{Number(r.net_salary) - Number(r.actual_paid) > 0 ? <AppBadge tone="danger">{(Number(r.net_salary) - Number(r.actual_paid)).toFixed(2)}</AppBadge> : <AppBadge tone="success">{(Number(r.net_salary) - Number(r.actual_paid)).toFixed(2)}</AppBadge>}</td></tr>
              ))}
              {report.length === 0 && <tr><td colSpan={8} className="app-empty-state">لا توجد بيانات</td></tr>}
            </tbody>
          </table>
        </div>
      </AppCard>
    </div>
  );
}












