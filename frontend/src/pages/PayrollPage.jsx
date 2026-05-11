import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, Modal, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function PayrollPage() {
  const [employees, setEmployees] = useState([]);
  const [history, setHistory] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [month, setMonth] = useState(new Date().toISOString().slice(0, 7));
  const [form, setForm] = useState({
    employee_id: '',
    gross_amount_override: '',
    actual_paid_amount: '',
    payment_method: 'cash',
    notes: '',
  });

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get(`?action=payroll&month=${month}`);
        setEmployees(res.data.data?.employees || []);
        setHistory(res.data.data?.history || []);
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, [month]);

  const handlePay = async (e) => {
    e.preventDefault();
    try {
      await api.post('?action=payroll', { ...form, action_type: 'pay_salary', month });
      setAlert({ type: 'success', message: 'تم صرف الراتب بنجاح' });
      setShowForm(false);
      setForm({ employee_id: '', gross_amount_override: '', actual_paid_amount: '', payment_method: 'cash', notes: '' });
      const res = await api.get(`?action=payroll&month=${month}`);
      setHistory(res.data.data?.history || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل صرف الراتب' });
    }
  };

  const handleReverse = async (payment) => {
    if (!confirm('هل أنت متأكد من عكس هذا الراتب؟')) return;
    try {
      await api.post('?action=payroll', { action_type: 'reverse_salary', salary_payment_id: payment.id, reason: 'عكس من صفحة الرواتب' });
      setAlert({ type: 'success', message: 'تم عكس الراتب' });
      const res = await api.get(`?action=payroll&month=${month}`);
      setHistory(res.data.data?.history || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل العكس' });
    }
  };

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">صرف الرواتب</h1>
        <AppButton onClick={() => setShowForm(true)}><i className="fas fa-plus settings-spinner"></i>صرف راتب</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard className="mb-3">
        <div className="input-month-max">
          <AppInput type="month" label="الشهر" value={month} onChange={(e) => setMonth(e.target.value)} />
        </div>
      </AppCard>
      <div className="row g-3 mb-3">
        {employees.map((emp) => (
          <div className="col-md-4" key={emp.id}>
            <AppCard className="h-100">
              <div className="app-card__body">
                <h6 className="card-title">{emp.name}</h6>
                <p className="app-text-muted mb-1">الراتب الأساسي: <strong>{Number(emp.base_salary).toFixed(2)} ر.س</strong></p>
                <p className="app-text-muted mb-1">العمولات: <strong>{Number(emp.total_commissions || 0).toFixed(2)} ر.س</strong></p>
                <p className="app-text-muted mb-1">السلف/الغرامات: <strong><AppBadge tone="danger">-{Number(emp.total_adjustments || 0).toFixed(2)} ر.س</AppBadge></strong></p>
                <hr />
                <p className="mb-0 fs-5 fw-bold">صافي الراتب: {Number(emp.net_salary || emp.base_salary).toFixed(2)} ر.س</p>
              </div>
            </AppCard>
          </div>
        ))}
      </div>
      <AppCard >
        <div className="card-header-row"><h3>سجل الرواتب</h3></div>
        <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>رقم السند</th><th>الموظف</th><th>الشهر</th><th>الراتب</th><th>العمولات</th><th>الخصومات</th><th>الصافي</th><th>المدفوع</th><th>الطريقة</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
              {history.map((h) => (
                <tr key={h.id}>
                  <td>{h.payroll_number}</td>
                  <td>{h.employee_name}</td>
                  <td>{h.month}</td>
                  <td>{Number(h.base_salary).toFixed(2)}</td>
                  <td>{Number(h.commissions || 0).toFixed(2)}</td>
                  <td><AppBadge tone="danger">-{Number(h.adjustments || 0).toFixed(2)}</AppBadge></td>
                  <td className="fw-bold">{Number(h.net_salary).toFixed(2)}</td>
                  <td>{Number(h.actual_paid_amount).toFixed(2)}</td>
                  <td>{h.payment_method === 'cash' ? 'نقداً' : 'شبكة'}</td>
                  <td>{h.is_void ? <AppBadge tone="danger">معكوس</AppBadge> : <AppBadge tone="success">مدفوع</AppBadge>}</td>
                  <td>{!h.is_void && <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleReverse(h)}>عكس</AppButton>}</td>
                </tr>
              ))}
              {history.length === 0 && <tr><td colSpan={11} className="app-empty-state">لا توجد سجلات لهذا الشهر</td></tr>}
            </tbody>
          </table>
        </div>
      </AppCard>
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title="صرف راتب">
        <form onSubmit={handlePay}>
          <div className="mb-3">
            <label className="app-input-wrapper">
              <span className="app-input-label">الموظف <span className="required-mark">*</span></span>
              <select className="app-input" value={form.employee_id} onChange={(e) => setForm({ ...form, employee_id: e.target.value })} required>
                <option value="">اختر الموظف...</option>
                {employees.map((emp) => <option key={emp.id} value={emp.id}>{emp.name} - {Number(emp.net_salary || emp.base_salary).toFixed(2)} ر.س</option>)}
              </select>
            </label>
          </div>
          <div className="mb-3">
            <AppInput type="number" label="المبلغ الفعلي المدفوع" value={form.actual_paid_amount} onChange={(e) => setForm({ ...form, actual_paid_amount: e.target.value })} min={0} step="0.01" />
          </div>
          <div className="mb-3">
            <label className="app-input-wrapper">
              <span className="app-input-label">طريقة الدفع</span>
              <select className="app-input" value={form.payment_method} onChange={(e) => setForm({ ...form, payment_method: e.target.value })}>
                <option value="cash">نقداً</option>
                <option value="network">شبكة</option>
              </select>
            </label>
          </div>
          <div className="mb-3">
            <label className="app-input-wrapper">
              <span className="app-input-label">ملاحظات</span>
              <textarea className="app-input" rows={2} value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })}></textarea>
            </label>
          </div>
          <div className="form-actions-end">
            <AppButton type="button" variant="secondary" onClick={() => setShowForm(false)}>إلغاء</AppButton>
            <AppButton type="submit">صرف</AppButton>
          </div>
        </form>
      </Modal>
    </div>
  );
}











