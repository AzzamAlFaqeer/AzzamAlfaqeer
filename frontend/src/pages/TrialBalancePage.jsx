import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppBadge from '../components/ui/AppBadge';
export default function TrialBalancePage() {
  const [accounts, setAccounts] = useState([]);
  const [totals, setTotals] = useState({ debit: 0, credit: 0 });
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=report&type=trial_balance');
        setAccounts(res.data.data?.accounts || []);
        setTotals(res.data.data?.totals || { debit: 0, credit: 0 });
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
        <h1 className="page-title">ميزان المراجعة</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard >
        <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>كود الحساب</th><th>اسم الحساب</th><th>مدين</th><th>دائن</th></tr></thead>
            <tbody>
              {accounts.map((a) => (
                <tr key={a.id}><td>{a.account_code}</td><td>{a.account_name}</td><td>{Number(a.debit).toFixed(2)}</td><td>{Number(a.credit).toFixed(2)}</td></tr>
              ))}
              <tr className="fw-bold"><td colSpan={2}>الإجمالي</td><td><AppBadge tone="success">{Number(totals.debit).toFixed(2)}</AppBadge></td><td><AppBadge>{Number(totals.credit).toFixed(2)}</AppBadge></td></tr>
              {accounts.length === 0 && <tr><td colSpan={4} className="app-empty-state">لا توجد بيانات</td></tr>}
            </tbody>
          </table>
        </div>
      </AppCard>
    </div>
  );
}












