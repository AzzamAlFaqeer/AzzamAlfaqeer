import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppBadge from '../components/ui/AppBadge';
import StatCard from '../components/StatCard';
export default function SuperAdminDashboardPage() {
  const [stats, setStats] = useState({ total_tenants: 0, active_tenants: 0, total_users: 0, total_revenue: 0 });
  const [tenants, setTenants] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=super_admin');
        setStats(res.data.data?.stats || {});
        setTenants(res.data.data?.tenants || []);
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
        <h1 className="page-title">لوحة تحكم مدير المنصة</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <div className="row g-3 mb-4">
        <div className="col-md-3"><StatCard icon="fa-building" label="إجمالي المؤسسات" value={stats.total_tenants} color="primary" /></div>
        <div className="col-md-3"><StatCard icon="fa-check-circle" label="المؤسسات النشطة" value={stats.active_tenants} color="success" /></div>
        <div className="col-md-3"><StatCard icon="fa-users" label="إجمالي المستخدمين" value={stats.total_users} color="info" /></div>
        <div className="col-md-3"><StatCard icon="fa-money-bill" label="إجمالي الإيرادات" value={`${Number(stats.total_revenue || 0).toFixed(2)} ر.س`} color="warning" /></div>
      </div>
      <AppCard>
          <div className="card-header-row"><h3>المؤسسات</h3></div>
          <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>اسم المؤسسة</th><th>الكود</th><th>الخطة</th><th>الحالة</th><th>تاريخ الإنشاء</th></tr></thead>
            <tbody>
              {tenants.map((t) => (
                <tr key={t.id}><td>{t.name}</td><td>{t.code}</td><td>{t.plan}</td><td>{t.is_active ? <AppBadge tone="success">نشط</AppBadge> : <AppBadge tone="danger">معطل</AppBadge>}</td><td>{t.created_at}</td></tr>
              ))}
              {tenants.length === 0 && <tr><td colSpan={5} className="app-empty-state">لا توجد مؤسسات</td></tr>}
            </tbody>
          </table>
          </div>
      </AppCard>
    </div>
  );
}











