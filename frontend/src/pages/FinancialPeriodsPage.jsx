import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, Modal, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function FinancialPeriodsPage() {
  const [periods, setPeriods] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({ name: '', start_date: '', end_date: '', is_closed: 0 });

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=financial_periods');
        setPeriods(res.data.data || []);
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
      await api.post('?action=financial_periods', { ...form, action_type: 'add' });
      setAlert({ type: 'success', message: 'تم إضافة الفترة' });
      setShowForm(false);
      const res = await api.get('?action=financial_periods');
      setPeriods(res.data.data || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل الحفظ' });
    }
  };

  const handleClose = async (period) => {
    if (!confirm('هل أنت متأكد من إغلاق هذه الفترة؟')) return;
    try {
      await api.post('?action=financial_periods', { action_type: 'close', id: period.id });
      setAlert({ type: 'success', message: 'تم إغلاق الفترة' });
      const res = await api.get('?action=financial_periods');
      setPeriods(res.data.data || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل الإغلاق' });
    }
  };

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">إعدادات السنة المالية</h1>
        <AppButton type="button" onClick={() => setShowForm(true)}><i className="fas fa-plus settings-spinner"></i>إضافة فترة</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard>
          <div className="card-header-row"><h3>الفترات المالية</h3></div>
          <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>اسم الفترة</th><th>تاريخ البداية</th><th>تاريخ النهاية</th><th>الحالة</th><th>إجراءات</th></tr></thead>
            <tbody>
              {periods.map((p) => (
                <tr key={p.id}><td>{p.name}</td><td>{p.start_date}</td><td>{p.end_date}</td><td>{p.is_closed ? <AppBadge tone="danger">مغلقة</AppBadge> : <AppBadge tone="success">مفتوحة</AppBadge>}</td><td>{!p.is_closed && <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleClose(p)}>إغلاق</AppButton>}</td></tr>
              ))}
              {periods.length === 0 && <tr><td colSpan={5} className="app-empty-state">لا توجد فترات</td></tr>}
            </tbody>
          </table>
          </div>
      </AppCard>
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title="إضافة فترة مالية">
        <form onSubmit={handleSubmit}>
          <div className="settings-form-grid">
            <AppInput label="اسم الفترة" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
            <AppInput type="date" label="تاريخ البداية" value={form.start_date} onChange={(e) => setForm({ ...form, start_date: e.target.value })} required />
            <AppInput type="date" label="تاريخ النهاية" value={form.end_date} onChange={(e) => setForm({ ...form, end_date: e.target.value })} required />
          </div>
          <div className="form-actions-end">
            <AppButton type="button" variant="secondary" onClick={() => setShowForm(false)}>إلغاء</AppButton>
            <AppButton type="submit">حفظ</AppButton>
          </div>
        </form>
      </Modal>
    </div>
  );
}










