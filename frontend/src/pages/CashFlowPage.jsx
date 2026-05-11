import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function CashFlowPage() {
  const [data, setData] = useState({ operating: 0, investing: 0, financing: 0, net_cash_flow: 0, details: [] });
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [dateFrom, setDateFrom] = useState(new Date().toISOString().slice(0, 7) + '-01');
  const [dateTo, setDateTo] = useState(new Date().toISOString().split('T')[0]);

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get(`?action=report&type=cash_flow&date_from=${dateFrom}&date_to=${dateTo}`);
        setData(res.data.data || { operating: 0, investing: 0, financing: 0, net_cash_flow: 0, details: [] });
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
        <h1 className="page-title">التدفقات النقدية</h1>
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
              <tr><td className="fw-bold">الأنشطة التشغيلية</td><td className="text-end fw-bold">{Number(data.operating).toFixed(2)} ر.س</td></tr>
              <tr><td className="fw-bold">الأنشطة الاستثمارية</td><td className="text-end fw-bold">{Number(data.investing).toFixed(2)} ر.س</td></tr>
              <tr><td className="fw-bold">الأنشطة التمويلية</td><td className="text-end fw-bold">{Number(data.financing).toFixed(2)} ر.س</td></tr>
              <tr><td className="fw-bold fs-5">صافي التدفق النقدي</td><td className="text-end fw-bold fs-5"><AppBadge tone={data.net_cash_flow >= 0 ? 'success' : 'danger'}>{Number(data.net_cash_flow).toFixed(2)} ر.س</AppBadge></td></tr>
            </tbody>
          </table>
        </div>
      </AppCard>
      {data.details && data.details.length > 0 && (
        <AppCard className="mt-3">
          <div className="card-header-row"><h3>التفاصيل</h3></div>
          <div className="app-card__body">
            <table className="table table-bordered table-sm">
              <thead><tr><th>الوصف</th><th>المبلغ</th><th>النوع</th></tr></thead>
              <tbody>
                {data.details.map((d, i) => <tr key={i}><td>{d.description}</td><td>{Number(d.amount).toFixed(2)}</td><td>{d.category}</td></tr>)}
              </tbody>
            </table>
          </div>
        </AppCard>
      )}
    </div>
  );
}








