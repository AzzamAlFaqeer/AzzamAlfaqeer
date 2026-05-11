import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function DailyRevenuePage() {
  const [invoices, setInvoices] = useState([]);
  const [stats, setStats] = useState({ total_revenue: 0, total_cash: 0, total_network: 0, total_credit: 0, invoice_count: 0 });
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [dateFrom, setDateFrom] = useState(new Date().toISOString().slice(0, 7) + '-01');
  const [dateTo, setDateTo] = useState(new Date().toISOString().split('T')[0]);

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get(`?action=report&type=daily&date_from=${dateFrom}&date_to=${dateTo}`);
        setInvoices(res.data.data?.invoices || []);
        setStats({ total_revenue: res.data.data?.total_revenue || 0, total_cash: 0, total_network: 0, total_credit: 0, invoice_count: 0 });
        if (res.data.data?.invoices) {
          const inv = res.data.data.invoices;
          setStats({
            total_revenue: inv.reduce((s, i) => s + Number(i.total_amount), 0),
            total_cash: inv.reduce((s, i) => s + Number(i.cash_paid || 0), 0),
            total_network: inv.reduce((s, i) => s + Number(i.network_paid || 0), 0),
            total_credit: inv.reduce((s, i) => s + Number(i.remaining_credit || 0), 0),
            invoice_count: inv.length,
          });
        }
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, [dateFrom, dateTo]);

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header">
        <h1 className="page-title">تقرير الإيرادات اليومية</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard className="section-spacing-md">
        <div className="settings-form-grid">
          <AppInput type="date" label="من تاريخ" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
          <AppInput type="date" label="إلى تاريخ" value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
        </div>
      </AppCard>
      <div className="stats-grid stats-grid--4 section-spacing-md">
        <AppCard><div className="app-card__body"><div className="app-text-muted metric-label">عدد الفواتير</div><div className="metric-value metric-value--lg">{stats.invoice_count}</div></div></AppCard>
        <AppCard><div className="app-card__body"><div className="app-text-muted metric-label">إجمالي الإيرادات</div><div className="metric-value metric-value--lg"><AppBadge>{Number(stats.total_revenue).toFixed(2)} ر.س</AppBadge></div></div></AppCard>
        <AppCard><div className="app-card__body"><div className="app-text-muted metric-label">نقداً</div><div className="metric-value metric-value--lg"><AppBadge tone="success">{Number(stats.total_cash).toFixed(2)} ر.س</AppBadge></div></div></AppCard>
        <AppCard><div className="app-card__body"><div className="app-text-muted metric-label">شبكة</div><div className="metric-value metric-value--lg"><AppBadge tone="default">{Number(stats.total_network).toFixed(2)} ر.س</AppBadge></div></div></AppCard>
      </div>
      <AppCard >
        <div className="card-header-row"><h3>تفاصيل الفواتير</h3></div>
        <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>العميل</th><th>الإجمالي</th><th>نقداً</th><th>شبكة</th><th>آجل</th><th>الحالة</th></tr></thead>
            <tbody>
              {invoices.map((inv) => (
                <tr key={inv.id}>
                  <td>{inv.invoice_number}</td><td>{inv.invoice_date}</td><td>{inv.customer_name || '-'}</td>
                  <td>{Number(inv.total_amount).toFixed(2)}</td><td>{Number(inv.cash_paid).toFixed(2)}</td>
                  <td>{Number(inv.network_paid).toFixed(2)}</td><td>{Number(inv.remaining_credit) > 0 ? <AppBadge tone="danger">{Number(inv.remaining_credit).toFixed(2)}</AppBadge> : Number(inv.remaining_credit).toFixed(2)}</td>
                  <td>{inv.status === 'paid' ? <AppBadge tone="success">مدفوع</AppBadge> : inv.status === 'partial' ? <AppBadge tone="warning">جزئي</AppBadge> : <AppBadge tone="danger">آجل</AppBadge>}</td>
                </tr>
              ))}
              {invoices.length === 0 && <tr><td colSpan={8} className="app-empty-state">لا توجد فواتير</td></tr>}
            </tbody>
          </table>
        </div>
      </AppCard>
    </div>
  );
}












