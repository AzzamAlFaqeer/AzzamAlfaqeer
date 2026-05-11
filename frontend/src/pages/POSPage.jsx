import { useState, useEffect, useCallback } from 'react';
import api from '../services/api';
import { Alert, PageLoader, AppSpinner } from '../components';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function POSPage() {
  const [customers, setCustomers] = useState([]);
  const [services, setServices] = useState([]);
  const [employees, setEmployees] = useState([]);
  const [cart, setCart] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [form, setForm] = useState({
    customer_id: '',
    employee_id: '',
    car_name: '',
    car_type: '',
    car_model: '',
    plate_number: '',
    discount: 0,
    cash_paid: 0,
    network_paid: 0,
    notes: '',
  });

  useEffect(() => {
    const load = async () => {
      try {
        const [custRes, svcRes, empRes] = await Promise.all([
          api.get('?action=customers'),
          api.get('?action=services'),
          api.get('?action=employees'),
        ]);
        setCustomers(custRes.data.data || []);
        setServices(svcRes.data.data || []);
        setEmployees(empRes.data.data || []);
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const addToCart = useCallback((service) => {
    setCart((prev) => {
      const existing = prev.find((item) => item.id === service.id);
      if (existing) {
        return prev.map((item) =>
          item.id === service.id ? { ...item, qty: item.qty + 1 } : item
        );
      }
      return [...prev, { ...service, qty: 1 }];
    });
  }, []);

  const updateQty = useCallback((id, qty) => {
    if (qty < 1) return;
    setCart((prev) => prev.map((item) => (item.id === id ? { ...item, qty } : item)));
  }, []);

  const removeFromCart = useCallback((id) => {
    setCart((prev) => prev.filter((item) => item.id !== id));
  }, []);

  const subtotal = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
  const discount = parseFloat(form.discount) || 0;
  const total = Math.max(0, subtotal - discount);
  const cashPaid = parseFloat(form.cash_paid) || 0;
  const networkPaid = parseFloat(form.network_paid) || 0;
  const remaining = Math.max(0, total - cashPaid - networkPaid);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!form.customer_id) {
      setAlert({ type: 'warning', message: 'يرجى اختيار العميل' });
      return;
    }
    if (!form.plate_number) {
      setAlert({ type: 'warning', message: 'يرجى إدخال رقم اللوحة' });
      return;
    }
    if (cart.length === 0) {
      setAlert({ type: 'warning', message: 'يرجى إضافة خدمة واحدة على الأقل' });
      return;
    }
    setSubmitting(true);
    try {
      await api.post('?action=pos_checkout', {
        ...form,
        items: cart.map((item) => ({
          service_id: item.id,
          name: item.name,
          price: item.price,
          qty: item.qty,
          total: item.price * item.qty,
        })),
        total,
        remaining_credit: remaining,
      });
      setAlert({ type: 'success', message: 'تم حفظ الفاتورة بنجاح' });
      setCart([]);
      setForm((prev) => ({ ...prev, discount: 0, cash_paid: 0, network_paid: 0, notes: '', plate_number: '' }));
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل حفظ الفاتورة' });
    } finally {
      setSubmitting(false);
    }
  };

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header">
        <h1 className="page-title">نقطة البيع</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <form onSubmit={handleSubmit}>
        <div className="row g-3">
          <div className="col-lg-8">
            <AppCard className="mb-3">
              <div className="card-header-row"><h3>بيانات الفاتورة</h3></div>
              <div className="app-card__body">
                <div className="row g-2">
                  <div className="col-md-6">
                    <label className="app-input-wrapper">
                      <span className="app-input-label">العميل <span className="required-mark">*</span></span>
                      <select className="app-input" value={form.customer_id} onChange={(e) => setForm({ ...form, customer_id: e.target.value })} required>
                        <option value="">اختر العميل...</option>
                        {customers.map((c) => (
                          <option key={c.id} value={c.id}>{c.name} - {c.phone}</option>
                        ))}
                      </select>
                    </label>
                  </div>
                  <div className="col-md-6">
                    <label className="app-input-wrapper">
                      <span className="app-input-label">الموظف المنفذ</span>
                      <select className="app-input" value={form.employee_id} onChange={(e) => setForm({ ...form, employee_id: e.target.value })}>
                        <option value="">اختر الموظف...</option>
                        {employees.map((emp) => (
                          <option key={emp.id} value={emp.id}>{emp.name}</option>
                        ))}
                      </select>
                    </label>
                  </div>
                  <div className="col-md-3">
                    <AppInput label="اسم السيارة" value={form.car_name} onChange={(e) => setForm({ ...form, car_name: e.target.value })} placeholder="تويوتا" />
                  </div>
                  <div className="col-md-3">
                    <AppInput label="نوع السيارة" value={form.car_type} onChange={(e) => setForm({ ...form, car_type: e.target.value })} placeholder="سيدان" />
                  </div>
                  <div className="col-md-3">
                    <AppInput label="الموديل" value={form.car_model} onChange={(e) => setForm({ ...form, car_model: e.target.value })} placeholder="كامري 2020" />
                  </div>
                  <div className="col-md-3">
                    <AppInput label={<><span>رقم اللوحة </span><span className="required-mark">*</span></>} value={form.plate_number} onChange={(e) => setForm({ ...form, plate_number: e.target.value })} required placeholder="1234 ABC" />
                  </div>
                </div>
              </div>
            </AppCard>
            <AppCard className="mb-3">
              <div className="card-header-row"><h3>إضافة الخدمات</h3></div>
              <div className="app-card__body">
                <div className="row g-2 mb-3">
                  <div className="col-md-6">
                    <select className="app-input" onChange={(e) => {
                      const svc = services.find((s) => s.id == e.target.value);
                      if (svc) addToCart(svc);
                      e.target.value = '';
                    }}>
                      <option value="">اختر خدمة...</option>
                      {services.map((s) => (
                        <option key={s.id} value={s.id}>{s.name} - {Number(s.price).toFixed(2)} ر.س</option>
                      ))}
                    </select>
                  </div>
                </div>
                <table className="table table-bordered table-sm">
                  <thead>
                    <tr>
                      <th>الخدمة</th>
                      <th>السعر</th>
                      <th>الكمية</th>
                      <th>الإجمالي</th>
                      <th></th>
                    </tr>
                  </thead>
                  <tbody>
                    {cart.map((item) => (
                      <tr key={item.id}>
                        <td>{item.name}</td>
                        <td>{Number(item.price).toFixed(2)}</td>
                        <td>
                          <input type="number" className="app-input input-qty-sm" value={item.qty} min={1} onChange={(e) => updateQty(item.id, parseInt(e.target.value) || 1)} />
                        </td>
                        <td>{(item.price * item.qty).toFixed(2)}</td>
                        <td><AppButton type="button" className="btn-sm" onClick={() => removeFromCart(item.id)}><i className="fas fa-times"></i></AppButton></td>
                      </tr>
                    ))}
                    {cart.length === 0 && <tr><td colSpan={5} className="app-empty-state">لا توجد خدمات مضافة</td></tr>}
                  </tbody>
                </table>
              </div>
            </AppCard>
          </div>
          <div className="col-lg-4">
            <AppCard className="sticky-top sticky-summary-card">
              <div className="card-header-row"><h3>ملخص الفاتورة</h3></div>
              <div className="app-card__body">
                <div className="summary-line summary-line--sm"><span>المجموع الفرعي:</span><span>{subtotal.toFixed(2)} ر.س</span></div>
                <div className="mb-2">
                  <AppInput type="number" label="الخصم" value={form.discount} onChange={(e) => setForm({ ...form, discount: e.target.value })} min={0} step="0.01" />
                </div>
                <hr />
                <div className="summary-line summary-line--lg summary-line--strong"><span>الإجمالي:</span><span>{total.toFixed(2)} ر.س</span></div>
                <div className="mb-2">
                  <AppInput type="number" label="مدفوع نقداً" value={form.cash_paid} onChange={(e) => setForm({ ...form, cash_paid: e.target.value })} min={0} step="0.01" />
                </div>
                <div className="mb-2">
                  <AppInput type="number" label="مدفوع شبكة" value={form.network_paid} onChange={(e) => setForm({ ...form, network_paid: e.target.value })} min={0} step="0.01" />
                </div>
                <hr />
                <div className="summary-line summary-line--strong">
                  <span>المتبقي:</span>
                  <AppBadge tone={remaining > 0 ? 'danger' : 'success'}>{remaining.toFixed(2)} ر.س</AppBadge>
                </div>
                <div className="mb-3">
                  <label className="app-input-wrapper">
                    <span className="app-input-label">ملاحظات</span>
                    <textarea className="app-input" rows={2} value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })}></textarea>
                  </label>
                </div>
                <AppButton type="submit" className="w-100" disabled={submitting}>
                  {submitting ? <><AppSpinner className="settings-spinner" />جاري الحفظ...</> : 'حفظ الفاتورة'}
                </AppButton>
              </div>
            </AppCard>
          </div>
        </div>
      </form>
    </div>
  );
}












