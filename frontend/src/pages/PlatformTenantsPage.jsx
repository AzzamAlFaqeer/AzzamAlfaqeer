import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, DataTable, Modal, PageLoader } from '../components';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function PlatformTenantsPage() {
  const [tenants, setTenants] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({ name: '', code: '', email: '', phone: '', plan: 'basic', is_active: 1 });

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=platform_tenants');
        setTenants(res.data.data || []);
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
      await api.post('?action=platform_tenants', { ...form, action_type: 'add' });
      setAlert({ type: 'success', message: 'تم إضافة المؤسسة' });
      setShowForm(false);
      const res = await api.get('?action=platform_tenants');
      setTenants(res.data.data || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل الحفظ' });
    }
  };

  const columns = [
    { key: 'name', label: 'اسم المؤسسة' },
    { key: 'code', label: 'الكود' },
    { key: 'email', label: 'البريد' },
    { key: 'phone', label: 'الهاتف' },
    { key: 'plan', label: 'الخطة' },
    { key: 'is_active', label: 'الحالة', render: (v) => v ? <AppBadge tone="success">نشط</AppBadge> : <AppBadge tone="danger">معطل</AppBadge> },
  ];

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">إدارة المؤسسات</h1>
        <AppButton type="button" onClick={() => setShowForm(true)}><i className="fas fa-plus settings-spinner"></i>إضافة مؤسسة</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <DataTable columns={columns} data={tenants} searchPlaceholder="بحث..." />
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title="إضافة مؤسسة جديدة">
        <form onSubmit={handleSubmit}>
          <div className="settings-form-grid">
            <AppInput label="اسم المؤسسة" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
            <AppInput label="الكود" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} required />
            <AppInput type="email" label="البريد الإلكتروني" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
            <AppInput label="الهاتف" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
            <label className="app-input-wrapper">
              <span className="app-input-label">الخطة</span>
              <select className="app-input" value={form.plan} onChange={(e) => setForm({ ...form, plan: e.target.value })}>
                <option value="basic">أساسية</option>
                <option value="premium">متقدمة</option>
                <option value="enterprise">مؤسسية</option>
              </select>
            </label>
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






