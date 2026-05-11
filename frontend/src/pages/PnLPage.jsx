import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function PnLPage() {
  const [data, setData] = useState({ revenue: 0, expenses: 0, payroll: 0, purchases: 0, net_profit: 0 });
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [dateFrom, setDateFrom] = useState(new Date().toISOString().slice(0, 7) + '-01');
  const [dateTo, setDateTo] = useState(new Date().toISOString().split('T')[0]);

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get(`?action=report&type=pnl&date_from=${dateFrom}&date_to=${dateTo}`);
        setData(res.data.data || { revenue: 0, expenses: 0, payroll: 0, purchases: 0, net_profit: 0 });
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
        <h1 className="page-title">الأرباح والخسائر</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard className="mb-3">
        <div className="settings-form-grid">
          <AppInput type="date" label="من تاريخ" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
          <AppInput type="date" label="إلى تاريخ" value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
        </div>
      </AppCard>
      <AppCard >
        <div className="app-card__body">
          <table className="table">
            <tbody>
              <tr><td className="fw-bold fs-5">الإيرادات</td><td className="text-end fw-bold fs-5">{Number(data.revenue).toFixed(2)} ر.س</td></tr>
              <tr><td className="ps-4">المصروفات التشغيلية</td><td className="text-end"><AppBadge tone="danger">-{Number(data.expenses).toFixed(2)} ر.س</AppBadge></td></tr>
              <tr><td className="ps-4">الرواتب والأجور</td><td className="text-end"><AppBadge tone="danger">-{Number(data.payroll).toFixed(2)} ر.س</AppBadge></td></tr>
              <tr><td className="ps-4">تكلفة المشتريات</td><td className="text-end"><AppBadge tone="danger">-{Number(data.purchases).toFixed(2)} ر.س</AppBadge></td></tr>
              <tr><td className="fw-bold fs-5">صافي الربح / الخسارة</td><td className="text-end fw-bold fs-5"><AppBadge tone={data.net_profit >= 0 ? 'success' : 'danger'}>{Number(data.net_profit).toFixed(2)} ر.س</AppBadge></td></tr>
            </tbody>
          </table>
        </div>
      </AppCard>
    </div>
  );
}








