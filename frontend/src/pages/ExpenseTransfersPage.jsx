import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, DataTable, Modal, PageLoader } from '../components';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function ExpenseTransfersPage() {
  const [transfers, setTransfers] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({
    amount: '',
    transfer_date: new Date().toISOString().split('T')[0],
    from_branch: '',
    to_branch: '',
    notes: '',
  });

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=expense_transfers');
        setTransfers(res.data.data || []);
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
      await api.post('?action=expense_transfers', { ...form, action_type: 'add' });
      setAlert({ type: 'success', message: 'تم إضافة التحويل' });
      setShowForm(false);
      setForm({ amount: '', transfer_date: new Date().toISOString().split('T')[0], from_branch: '', to_branch: '', notes: '' });
      const res = await api.get('?action=expense_transfers');
      setTransfers(res.data.data || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل الحفظ' });
    }
  };

  const columns = [
    { key: 'transfer_number', label: 'رقم التحويل' },
    { key: 'transfer_date', label: 'التاريخ' },
    { key: 'amount', label: 'المبلغ', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'from_branch', label: 'من' },
    { key: 'to_branch', label: 'إلى' },
    { key: 'notes', label: 'ملاحظات' },
    { key: 'status', label: 'الحالة', render: (v) => {
      const labels = { pending: 'قيد الانتظار', completed: 'مكتمل', cancelled: 'ملغي' };
      const tones = { pending: 'warning', completed: 'success', cancelled: 'danger' };
      return <AppBadge tone={tones[v] || 'default'}>{labels[v] || v}</AppBadge>;
    }},
  ];

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">توريد الكاش</h1>
        <AppButton type="button" onClick={() => setShowForm(true)}><i className="fas fa-plus settings-spinner"></i>تحويل جديد</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <DataTable columns={columns} data={transfers} searchPlaceholder="بحث في التحويلات..." />
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title="تحويل كاش جديد">
        <form onSubmit={handleSubmit}>
          <div className="mb-3">
            <AppInput type="number" label={<><span>المبلغ </span><span className="required-mark">*</span></>} value={form.amount} onChange={(e) => setForm({ ...form, amount: e.target.value })} min={0} step="0.01" required />
          </div>
          <div className="mb-3">
            <AppInput type="date" label="التاريخ" value={form.transfer_date} onChange={(e) => setForm({ ...form, transfer_date: e.target.value })} />
          </div>
          <div className="mb-3">
            <AppInput label="من فرع" value={form.from_branch} onChange={(e) => setForm({ ...form, from_branch: e.target.value })} placeholder="الفرع الرئيسي" />
          </div>
          <div className="mb-3">
            <AppInput label="إلى فرع" value={form.to_branch} onChange={(e) => setForm({ ...form, to_branch: e.target.value })} placeholder="حساب البنك" />
          </div>
          <div className="mb-3">
            <label className="app-input-wrapper">
              <span className="app-input-label">ملاحظات</span>
              <textarea className="app-input" rows={2} value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })}></textarea>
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






