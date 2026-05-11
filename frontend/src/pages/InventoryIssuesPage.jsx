import { useState, useEffect, useCallback } from 'react';
import api from '../services/api';
import { Alert, DataTable, Modal, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function InventoryIssuesPage() {
  const [products, setProducts] = useState([]);
  const [issues, setIssues] = useState([]);
  const [summary, setSummary] = useState([]);
  const [stats, setStats] = useState({ main_value: 0, consumption_value: 0, low_stock_count: 0 });
  const [cart, setCart] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({
    issue_date: new Date().toISOString().split('T')[0],
    notes: '',
  });

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=inventory_issues');
        setProducts(res.data.data?.products || []);
        setIssues(res.data.data?.issues || []);
        setSummary(res.data.data?.summary || []);
        setStats(res.data.data?.stats || { main_value: 0, consumption_value: 0, low_stock_count: 0 });
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const addToCart = useCallback((product) => {
    setCart((prev) => {
      const existing = prev.find((item) => item.id === product.id);
      if (existing) return prev;
      return [...prev, { ...product, qty: 1 }];
    });
  }, []);

  const updateQty = useCallback((id, qty) => {
    if (qty < 1) return;
    setCart((prev) => prev.map((item) => (item.id === id ? { ...item, qty } : item)));
  }, []);

  const removeFromCart = useCallback((id) => {
    setCart((prev) => prev.filter((item) => item.id !== id));
  }, []);

  const totalCost = cart.reduce((sum, item) => sum + (item.avg_cost || 0) * item.qty, 0);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (cart.length === 0) {
      setAlert({ type: 'warning', message: 'يرجى إضافة منتج واحد على الأقل' });
      return;
    }
    try {
      await api.post('?action=inventory_issues', {
        ...form,
        action_type: 'add',
        items: cart.map((item) => ({
          product_id: item.id,
          quantity: item.qty,
          total_cost: (item.avg_cost || 0) * item.qty,
        })),
      });
      setAlert({ type: 'success', message: 'تم حفظ أمر الصرف' });
      setCart([]);
      setShowForm(false);
      const res = await api.get('?action=inventory_issues');
      setIssues(res.data.data?.issues || []);
      setSummary(res.data.data?.summary || []);
      setStats(res.data.data?.stats || { main_value: 0, consumption_value: 0, low_stock_count: 0 });
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل الحفظ' });
    }
  };

  const issueColumns = [
    { key: 'issue_number', label: 'رقم الأمر' },
    { key: 'issue_date', label: 'التاريخ' },
    { key: 'items_count', label: 'عدد المنتجات' },
    { key: 'total_cost', label: 'التكلفة', render: (v) => `${Number(v || 0).toFixed(2)} ر.س` },
    { key: 'created_by_name', label: 'أنشأه' },
  ];

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">الصرف المخزني</h1>
        <AppButton onClick={() => setShowForm(true)}><i className="fas fa-plus settings-spinner"></i>أمر صرف جديد</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <div className="row g-3 mb-4">
        <div className="col-md-4"><AppCard ><div className="app-card__body"><div className="app-text-muted mb-2">قيمة المخزون الرئيسي</div><div className="fs-3 fw-bold">{Number(stats.main_value).toFixed(2)} ر.س</div></div></AppCard></div>
        <div className="col-md-4"><AppCard ><div className="app-card__body"><div className="app-text-muted mb-2">قيمة مخزون الاستهلاك</div><div className="fs-3 fw-bold"><AppBadge tone="default">{Number(stats.consumption_value).toFixed(2)} ر.س</AppBadge></div></div></AppCard></div>
        <div className="col-md-4"><AppCard ><div className="app-card__body"><div className="app-text-muted mb-2">منتجات تحت حد التنبيه</div><div className="fs-3 fw-bold"><AppBadge tone="warning">{stats.low_stock_count}</AppBadge></div></div></AppCard></div>
      </div>
      <AppCard className="mb-3">
        <div className="card-header-row"><h3>ملخص الصرف حسب المنتج</h3></div>
        <div className="app-card__body">
          <table className="table table-sm table-bordered">
            <thead><tr><th>المنتج</th><th>الوحدة</th><th>الكمية المصروفة</th><th>التكلفة</th></tr></thead>
            <tbody>
              {summary.map((s) => (
                <tr key={s.id}><td>{s.name}</td><td>{s.unit}</td><td>{s.issued_qty}</td><td>{Number(s.issued_cost).toFixed(2)} ر.س</td></tr>
              ))}
              {summary.length === 0 && <tr><td colSpan={4} className="app-empty-state">لا توجد بيانات</td></tr>}
            </tbody>
          </table>
        </div>
      </AppCard>
      <DataTable columns={issueColumns} data={issues} searchPlaceholder="بحث في أوامر الصرف..." />
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title="أمر صرف مخزني جديد">
        <form onSubmit={handleSubmit}>
          <div className="mb-3">
            <AppInput type="date" label="التاريخ" value={form.issue_date} onChange={(e) => setForm({ ...form, issue_date: e.target.value })} />
          </div>
          <div className="mb-3">
            <label className="app-input-wrapper">
              <span className="app-input-label">إضافة المنتجات</span>
              <select className="app-input" onChange={(e) => {
                const p = products.find((pr) => pr.id == e.target.value);
                if (p) addToCart(p);
                e.target.value = '';
              }}>
                <option value="">اختر منتجاً...</option>
                {products.map((p) => (
                  <option key={p.id} value={p.id}>{p.name} - المخزون: {p.current_stock || 0} - التكلفة: {(p.avg_cost || 0).toFixed(2)} ر.س</option>
                ))}
              </select>
            </label>
          </div>
          <table className="table table-bordered table-sm mb-3">
            <thead><tr><th>المنتج</th><th>المخزون</th><th>الكمية</th><th>التكلفة</th><th></th></tr></thead>
            <tbody>
              {cart.map((item) => (
                <tr key={item.id}>
                  <td>{item.name}</td>
                  <td>{item.current_stock || 0}</td>
                  <td><input type="number" className="app-input input-qty-md" value={item.qty} min={1} max={item.current_stock || 9999} onChange={(e) => updateQty(item.id, parseInt(e.target.value) || 1)} /></td>
                  <td>{((item.avg_cost || 0) * item.qty).toFixed(2)} ر.س</td>
                  <td><AppButton type="button" className="btn-sm" onClick={() => removeFromCart(item.id)}><i className="fas fa-times"></i></AppButton></td>
                </tr>
              ))}
              {cart.length === 0 && <tr><td colSpan={5} className="app-empty-state">لم تتم إضافة منتجات</td></tr>}
            </tbody>
          </table>
          <div className="summary-line summary-line--strong">
            <span>إجمالي التكلفة:</span><span>{totalCost.toFixed(2)} ر.س</span>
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











