import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppBadge from '../components/ui/AppBadge';
export default function BalanceSheetPage() {
  const [data, setData] = useState({ assets: [], liabilities: [], equity: [], total_assets: 0, total_liabilities: 0, total_equity: 0 });
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=report&type=balance_sheet');
        setData(res.data.data || { assets: [], liabilities: [], equity: [], total_assets: 0, total_liabilities: 0, total_equity: 0 });
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header">
        <h1 className="page-title">المركز المالي</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <div className="row g-3">
        <div className="col-md-6">
          <AppCard >
            <div className="card-header-row"><h3>الأصول</h3><AppBadge>أصول</AppBadge></div>
            <div className="app-card__body">
              <table className="table table-sm">
                <tbody>
                  {data.assets.map((a) => <tr key={a.id}><td>{a.account_name}</td><td className="text-end">{Number(a.balance).toFixed(2)}</td></tr>)}
                  <tr className="fw-bold"><td>إجمالي الأصول</td><td className="text-end">{Number(data.total_assets).toFixed(2)} ر.س</td></tr>
                </tbody>
              </table>
            </div>
          </AppCard>
        </div>
        <div className="col-md-6">
          <AppCard className="mb-3">
            <div className="card-header-row"><h3>الخصوم</h3><AppBadge tone="danger">خصوم</AppBadge></div>
            <div className="app-card__body">
              <table className="table table-sm">
                <tbody>
                  {data.liabilities.map((l) => <tr key={l.id}><td>{l.account_name}</td><td className="text-end">{Number(l.balance).toFixed(2)}</td></tr>)}
                  <tr className="fw-bold"><td>إجمالي الخصوم</td><td className="text-end">{Number(data.total_liabilities).toFixed(2)} ر.س</td></tr>
                </tbody>
              </table>
            </div>
          </AppCard>
          <AppCard >
            <div className="card-header-row"><h3>حقوق الملكية</h3><AppBadge tone="success">ملكية</AppBadge></div>
            <div className="app-card__body">
              <table className="table table-sm">
                <tbody>
                  {data.equity.map((e) => <tr key={e.id}><td>{e.account_name}</td><td className="text-end">{Number(e.balance).toFixed(2)}</td></tr>)}
                  <tr className="fw-bold"><td>إجمالي حقوق الملكية</td><td className="text-end">{Number(data.total_equity).toFixed(2)} ر.س</td></tr>
                </tbody>
              </table>
            </div>
          </AppCard>
        </div>
      </div>
    </div>
  );
}








