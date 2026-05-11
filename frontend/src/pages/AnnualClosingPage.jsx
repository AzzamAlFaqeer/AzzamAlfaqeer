import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, Modal, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function AnnualClosingPage() {
  const [closures, setClosures] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({ year: new Date().getFullYear().toString(), notes: '' });

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=annual_closing');
        setClosures(res.data.data || []);
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      await api.post('?action=annual_closing', { ...form, action_type: 'create' });
      setAlert({ type: 'success', message: 'تم إنشاء الإقفال السنوي' });
      setShowForm(false);
      const res = await api.get('?action=annual_closing');
      setClosures(res.data.data || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل الحفظ' });
    }
  };

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">الإقفال السنوي</h1>
        <AppButton type="button" onClick={() => setShowForm(true)}><i className="fas fa-plus settings-spinner"></i>إقفال جديد</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard>
          <div className="card-header-row"><h3>الإقفالات السنوية</h3></div>
          <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>السنة</th><th>تاريخ الإقفال</th><th>إجمالي الإيرادات</th><th>إجمالي المصروفات</th><th>صافي الربح</th><th>الحالة</th><th>ملاحظات</th></tr></thead>
            <tbody>
              {closures.map((c) => (
                <tr key={c.id}><td>{c.year}</td><td>{c.closing_date}</td><td>{Number(c.total_revenue).toFixed(2)}</td><td>{Number(c.total_expenses).toFixed(2)}</td><td><AppBadge tone={Number(c.net_profit) >= 0 ? 'success' : 'danger'}>{Number(c.net_profit).toFixed(2)}</AppBadge></td><td><AppBadge tone="success">مقفل</AppBadge></td><td>{c.notes}</td></tr>
              ))}
              {closures.length === 0 && <tr><td colSpan={7} className="app-empty-state">لا توجد إقفالات</td></tr>}
            </tbody>
          </table>
          </div>
      </AppCard>
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title="إقفال سنوي جديد">
        <form onSubmit={handleSubmit}>
          <div className="settings-form-grid">
            <AppInput label="السنة" value={form.year} onChange={(e) => setForm({ ...form, year: e.target.value })} required />
            <label className="app-input-wrapper">
              <span className="app-input-label">ملاحظات</span>
              <textarea className="app-input" rows={3} value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })}></textarea>
            </label>
          </div>
          <div className="form-actions-end">
            <AppButton type="button" variant="secondary" onClick={() => setShowForm(false)}>إلغاء</AppButton>
            <AppButton type="submit">إقفال</AppButton>
          </div>
        </form>
      </Modal>
    </div>
  );
}










