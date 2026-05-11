import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function CustomerCreditPage() {
  const [customers, setCustomers] = useState([]);
  const [invoices, setInvoices] = useState([]);
  const [totalCredit, setTotalCredit] = useState(0);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get(`?action=customer_credit&date_from=${dateFrom}&date_to=${dateTo}`);
        setCustomers(res.data.data?.customers || []);
        setInvoices(res.data.data?.invoices || []);
        setTotalCredit(res.data.data?.total_credit || 0);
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
        <h1 className="page-title">ذمم العملاء</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard className="mb-3">
          <div className="settings-form-grid">
            <AppInput type="date" label="من تاريخ" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
            <AppInput type="date" label="إلى تاريخ" value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
          </div>
      </AppCard>
      <AppCard className="mb-3">
        <div className="card-header-row">
          <h3>ملخص الذمم</h3>
          <AppBadge tone="danger">{Number(totalCredit).toFixed(2)} ر.س</AppBadge>
        </div>
        <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>العميل</th><th>الهاتف</th><th>اللوحات</th><th>إجمالي الذمة</th><th>عدد الفواتير</th><th>آخر معاملة</th></tr></thead>
            <tbody>
              {customers.map((c) => (
                <tr key={c.id}><td>{c.name}</td><td>{c.phone}</td><td>{c.plates || '-'}</td><td><AppBadge tone="danger">{Number(c.total_due).toFixed(2)} ر.س</AppBadge></td><td>{c.invoices_count}</td><td>{c.last_transaction}</td></tr>
              ))}
              {customers.length === 0 && <tr><td colSpan={6} className="app-empty-state">لا توجد ذمم</td></tr>}
            </tbody>
          </table>
        </div>
      </AppCard>
      <AppCard>
          <div className="card-header-row"><h3>تفاصيل الفواتير الآجلة</h3></div>
          <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>العميل</th><th>السيارة</th><th>اللوحة</th><th>الخدمة</th><th>الإجمالي</th><th>المتبقي</th><th>أيام التأخير</th></tr></thead>
            <tbody>
              {invoices.map((inv, i) => (
                <tr key={`${inv.id}-${i}`}><td>{inv.invoice_number}</td><td>{inv.invoice_date}</td><td>{inv.customer_name}</td><td>{inv.car_name || '-'}</td><td>{inv.plate_number || '-'}</td><td>{inv.service_name || '-'}</td><td>{Number(inv.service_price).toFixed(2)}</td><td><AppBadge tone="danger">{Number(inv.remaining_credit).toFixed(2)}</AppBadge></td><td>{inv.overdue_days > 0 ? <AppBadge tone="warning">{inv.overdue_days} يوم</AppBadge> : '-'}</td></tr>
              ))}
              {invoices.length === 0 && <tr><td colSpan={9} className="app-empty-state">لا توجد فواتير آجلة</td></tr>}
            </tbody>
          </table>
          </div>
      </AppCard>
    </div>
  );
}












