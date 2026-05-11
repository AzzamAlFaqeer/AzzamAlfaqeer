import { useState, useEffect, useCallback } from 'react';
import api from '../services/api';
import { Alert, DataTable, TextInput, TextAreaInput, SelectInput, NumberInput, PageLoader, AppSpinner } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
export default function PurchasesPage() {
  const [activeTab, setActiveTab] = useState('list');
  const [purchases, setPurchases] = useState([]);
  const [suppliers, setSuppliers] = useState([]);
  const [products, setProducts] = useState([]);
  const [cart, setCart] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);

  const purchaseForm = useForm(
    { supplier_id: '', paper_invoice_number: '', purchase_date: new Date().toISOString().split('T')[0], received_date: new Date().toISOString().split('T')[0], payment_method: 'cash', cash_paid: 0, network_paid: 0, notes: '' },
    {
      supplier_id: [validators.required('المورد')],
      purchase_date: [validators.required('تاريخ الشراء'), validators.date()],
    }
  );

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=purchases');
        setPurchases(res.data.data?.purchases || []);
        setSuppliers(res.data.data?.suppliers || []);
        setProducts(res.data.data?.products || []);
      } catch (e) {
        setAlert({ type: 'error', message: e.userMessage || 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const addToCart = useCallback((product) => {
    setCart((prev) => {
      const existing = prev.find((item) => item.id === product.id);
      if (existing) {
        return prev.map((item) =>
          item.id === product.id ? { ...item, qty: item.qty + 1 } : item
        );
      }
      return [...prev, { ...product, qty: 1, unit_cost: product.last_price || product.cost_price || product.sell_price || 0 }];
    });
  }, []);

  const updateCartField = useCallback((id, field, value) => {
    setCart((prev) => prev.map((item) => (item.id === id ? { ...item, [field]: value } : item)));
  }, []);

  const removeFromCart = useCallback((id) => {
    setCart((prev) => prev.filter((item) => item.id !== id));
  }, []);

  const totalAmount = cart.reduce((sum, item) => sum + (item.unit_cost || 0) * item.qty, 0);
  const cashPaid = parseFloat(purchaseForm.values.cash_paid) || 0;
  const networkPaid = parseFloat(purchaseForm.values.network_paid) || 0;
  const remaining = Math.max(0, totalAmount - cashPaid - networkPaid);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!purchaseForm.validateAll()) return;
    if (cart.length === 0) {
      setAlert({ type: 'warning', message: 'يرجى إضافة منتج واحد على الأقل' });
      return;
    }
    setSubmitting(true);
    try {
      await api.post('?action=purchases', {
        ...purchaseForm.values,
        action_type: 'add',
        items: cart.map((item) => ({
          product_id: item.id,
          name: item.name,
          quantity: item.qty,
          unit_cost: item.unit_cost,
          total: (item.unit_cost || 0) * item.qty,
        })),
        total_amount: totalAmount,
        remaining_amount: remaining,
      });
      setAlert({ type: 'success', message: 'تم حفظ فاتورة الشراء' });
      setCart([]);
      purchaseForm.reset();
      const res = await api.get('?action=purchases');
      setPurchases(res.data.data?.purchases || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل حفظ فاتورة الشراء' });
    } finally {
      setSubmitting(false);
    }
  };

  const handleVoid = async (purchase) => {
    if (!confirm('هل أنت متأكد من إلغاء فاتورة الشراء؟')) return;
    try {
      await api.post('?action=purchases', { action_type: 'void', id: purchase.id });
      setAlert({ type: 'success', message: 'تم إلغاء فاتورة الشراء' });
      const res = await api.get('?action=purchases');
      setPurchases(res.data.data?.purchases || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل الإلغاء' });
    }
  };

  const columns = [
    { key: 'purchase_number', label: 'رقم الفاتورة' },
    { key: 'purchase_date', label: 'التاريخ' },
    { key: 'supplier_name', label: 'المورد' },
    { key: 'total_amount', label: 'الإجمالي', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'cash_paid', label: 'نقداً', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'network_paid', label: 'شبكة', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'remaining_amount', label: 'المتبقي', render: (v) => `${Number(v || 0).toFixed(2)} ر.س` },
    { key: 'is_void', label: 'الحالة', render: (v) => v ? <AppBadge tone="danger">ملغي</AppBadge> : <AppBadge tone="success">نشط</AppBadge> },
    { key: 'actions', label: 'إجراءات', render: (_, row) => !row.is_void && (
      <div className="actions-group">
        <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleVoid(row)}><i className="fas fa-ban"></i></AppButton>
      </div>
    ) },
  ];

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">المشتريات</h1>
        <AppButton onClick={() => setActiveTab(activeTab === 'add' ? 'list' : 'add')}>
          <i className={`fas ${activeTab === 'add' ? 'fa-list' : 'fa-plus'} settings-spinner`}></i>
          {activeTab === 'add' ? 'عرض الفواتير' : 'إضافة فاتورة شراء'}
        </AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      {activeTab === 'add' ? (
        <form onSubmit={handleSubmit}>
          <div className="row g-3">
            <div className="col-lg-8">
              <AppCard className="mb-3">
                <div className="card-header-row"><h3>بيانات فاتورة الشراء</h3></div>
                <div className="app-card__body">
                  <div className="row g-2">
                    <div className="col-md-6">
                      <SelectInput label="المورد" value={purchaseForm.values.supplier_id} onChange={(e) => purchaseForm.setValue('supplier_id', e.target.value)} error={purchaseForm.touched.supplier_id && purchaseForm.errors.supplier_id} options={suppliers.map((s) => ({ value: s.id, label: s.name }))} />
                    </div>
                    <div className="col-md-6">
                      <TextInput label="رقم الفاتورة الورقية" value={purchaseForm.values.paper_invoice_number} onChange={(e) => purchaseForm.setValue('paper_invoice_number', e.target.value)} />
                    </div>
                    <div className="col-md-4">
                      <TextInput label="تاريخ الشراء" type="date" value={purchaseForm.values.purchase_date} onChange={(e) => purchaseForm.setValue('purchase_date', e.target.value)} error={purchaseForm.touched.purchase_date && purchaseForm.errors.purchase_date} />
                    </div>
                    <div className="col-md-4">
                      <TextInput label="تاريخ الاستلام" type="date" value={purchaseForm.values.received_date} onChange={(e) => purchaseForm.setValue('received_date', e.target.value)} />
                    </div>
                    <div className="col-md-4">
                      <SelectInput label="طريقة الدفع" value={purchaseForm.values.payment_method} onChange={(e) => purchaseForm.setValue('payment_method', e.target.value)} options={[{ value: 'cash', label: 'نقداً' }, { value: 'network', label: 'شبكة' }, { value: 'credit', label: 'آجل' }]} />
                    </div>
                  </div>
                </div>
              </AppCard>
              <AppCard className="mb-3">
                <div className="card-header-row"><h3>إضافة المنتجات</h3></div>
                <div className="app-card__body">
                  <div className="row g-2 mb-3">
                    <div className="col-md-6">
                      <select className="app-input" onChange={(e) => {
                        const p = products.find((pr) => pr.id == e.target.value);
                        if (p) addToCart(p);
                        e.target.value = '';
                      }}>
                        <option value="">اختر منتجاً...</option>
                        {products.map((p) => (
                          <option key={p.id} value={p.id}>{p.name} - المخزون: {p.current_stock || 0}</option>
                        ))}
                      </select>
                    </div>
                  </div>
                  <table className="table table-bordered table-sm">
                    <thead>
                      <tr>
                        <th>المنتج</th>
                        <th>الكمية</th>
                        <th>تكلفة الوحدة</th>
                        <th>الإجمالي</th>
                        <th></th>
                      </tr>
                    </thead>
                    <tbody>
                      {cart.map((item) => (
                        <tr key={item.id}>
                          <td>{item.name}</td>
                          <td><input type="number" className="app-input input-qty-md" value={item.qty} min={1} onChange={(e) => updateCartField(item.id, 'qty', parseInt(e.target.value) || 1)} /></td>
                          <td><input type="number" className="app-input input-cost-md" value={item.unit_cost} min={0} step="0.01" onChange={(e) => updateCartField(item.id, 'unit_cost', parseFloat(e.target.value) || 0)} /></td>
                          <td>{((item.unit_cost || 0) * item.qty).toFixed(2)}</td>
                          <td><AppButton type="button" className="btn-sm" onClick={() => removeFromCart(item.id)}><i className="fas fa-times"></i></AppButton></td>
                        </tr>
                      ))}
                      {cart.length === 0 && <tr><td colSpan={5} className="app-empty-state">لا توجد منتجات مضافة</td></tr>}
                    </tbody>
                  </table>
                </div>
              </AppCard>
            </div>
            <div className="col-lg-4">
              <AppCard className="sticky-top sticky-summary-card">
                <div className="card-header-row"><h3>ملخص فاتورة الشراء</h3></div>
                <div className="app-card__body">
                  <div className="summary-line summary-line--sm"><span>الإجمالي:</span><span>{totalAmount.toFixed(2)} ر.س</span></div>
                  <div className="mb-2">
                    <NumberInput label="مدفوع نقداً" step="0.01" value={purchaseForm.values.cash_paid} onChange={(e) => purchaseForm.setValue('cash_paid', e.target.value)} />
                  </div>
                  <div className="mb-2">
                    <NumberInput label="مدفوع شبكة" step="0.01" value={purchaseForm.values.network_paid} onChange={(e) => purchaseForm.setValue('network_paid', e.target.value)} />
                  </div>
                  <hr />
                  <div className="summary-line summary-line--strong">
                    <span>المتبقي للمورد:</span><AppBadge tone={remaining > 0 ? 'danger' : 'success'}>{remaining.toFixed(2)} ر.س</AppBadge>
                  </div>
                  <div className="mb-3">
                    <TextAreaInput label="ملاحظات" value={purchaseForm.values.notes} onChange={(e) => purchaseForm.setValue('notes', e.target.value)} rows={2} />
                  </div>
                  <AppButton type="submit" className="w-100" disabled={submitting}>
                    {submitting ? <><AppSpinner className="settings-spinner" />جاري الحفظ...</> : 'حفظ فاتورة الشراء'}
                  </AppButton>
                </div>
              </AppCard>
            </div>
          </div>
        </form>
      ) : (
        <DataTable columns={columns} data={purchases} searchPlaceholder="بحث في فواتير الشراء..." />
      )}
    </div>
  );
}











