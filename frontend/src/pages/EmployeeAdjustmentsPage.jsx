import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, DataTable, Modal, PageLoader } from '../components';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function EmployeeAdjustmentsPage() {
  const [adjustments, setAdjustments] = useState([]);
  const [employees, setEmployees] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({
    employee_id: '',
    adjustment_type: 'advance',
    amount: '',
    date: new Date().toISOString().split('T')[0],
    notes: '',
  });

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=employee_adjustments');
        setAdjustments(res.data.data?.adjustments || []);
        setEmployees(res.data.data?.employees || []);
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
      await api.post('?action=employee_adjustments', { ...form, action_type: 'add' });
      setAlert({ type: 'success', message: 'تم إضافة السلف/الغرامة' });
      setShowForm(false);
      setForm({ employee_id: '', adjustment_type: 'advance', amount: '', date: new Date().toISOString().split('T')[0], notes: '' });
      const res = await api.get('?action=employee_adjustments');
      setAdjustments(res.data.data?.adjustments || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل الحفظ' });
    }
  };

  const columns = [
    { key: 'employee_name', label: 'الموظف' },
    { key: 'adjustment_type', label: 'النوع', render: (v) => v === 'advance' ? <AppBadge tone="warning">سلفة</AppBadge> : <AppBadge tone="danger">غرامة</AppBadge> },
    { key: 'amount', label: 'المبلغ', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'adjustment_date', label: 'التاريخ' },
    { key: 'notes', label: 'ملاحظات' },
  ];

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">السلف والغرامات</h1>
        <AppButton type="button" onClick={() => setShowForm(true)}><i className="fas fa-plus settings-spinner"></i>إضافة سلفة/غرامة</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <DataTable columns={columns} data={adjustments} searchPlaceholder="بحث..." />
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title="إضافة سلفة/غرامة">
        <form onSubmit={handleSubmit}>
          <div className="mb-3">
            <label className="app-input-wrapper">
              <span className="app-input-label">الموظف <span className="required-mark">*</span></span>
              <select className="app-input" value={form.employee_id} onChange={(e) => setForm({ ...form, employee_id: e.target.value })} required>
                <option value="">اختر الموظف...</option>
                {employees.map((emp) => <option key={emp.id} value={emp.id}>{emp.name}</option>)}
              </select>
            </label>
          </div>
          <div className="mb-3">
            <label className="app-input-wrapper">
              <span className="app-input-label">النوع</span>
              <select className="app-input" value={form.adjustment_type} onChange={(e) => setForm({ ...form, adjustment_type: e.target.value })}>
                <option value="advance">سلفة</option>
                <option value="penalty">غرامة</option>
              </select>
            </label>
          </div>
          <div className="mb-3">
            <AppInput type="number" label="المبلغ" value={form.amount} onChange={(e) => setForm({ ...form, amount: e.target.value })} min={0} step="0.01" required />
          </div>
          <div className="mb-3">
            <AppInput type="date" label="التاريخ" value={form.date} onChange={(e) => setForm({ ...form, date: e.target.value })} />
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






