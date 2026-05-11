import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppBadge from '../components/ui/AppBadge';
export default function ChartOfAccountsPage() {
  const [accounts, setAccounts] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [filter, setFilter] = useState('');

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=report&type=chart_of_accounts');
        setAccounts(res.data.data || []);
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const filtered = filter ? accounts.filter((a) => a.account_name.includes(filter) || a.account_code.includes(filter)) : accounts;
  const typeLabels = { asset: 'أصول', liability: 'خصوم', equity: 'حقوق ملكية', revenue: 'إيرادات', expense: 'مصروفات' };
  const typeTones = { asset: 'default', liability: 'danger', equity: 'default', revenue: 'success', expense: 'warning' };

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">الشجرة المحاسبية</h1>
        <input className="app-input input-search-max" value={filter} onChange={(e) => setFilter(e.target.value)} placeholder="بحث..." />
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard >
        <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>كود الحساب</th><th>اسم الحساب</th><th>النوع</th><th>الحالة</th></tr></thead>
            <tbody>
              {filtered.map((a) => (
                <tr key={a.id} style={{ paddingRight: `${(parseInt(a.account_code) - 1000) * 20}px` }}>
                  <td>{a.account_code}</td><td>{a.account_name}</td>
                  <td><AppBadge tone={typeTones[a.account_type] || 'default'}>{typeLabels[a.account_type] || a.account_type}</AppBadge></td>
                  <td>{a.is_active ? <AppBadge tone="success">نشط</AppBadge> : <AppBadge tone="danger">معطل</AppBadge>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </AppCard>
    </div>
  );
}








