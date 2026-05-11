import { useState, useEffect, useCallback } from 'react';
import { getProducts, createProduct, updateProduct, deleteProduct } from '../services/api';
import { DataTable, Modal, TextInput, TextAreaInput, FormActions, SearchBar, Pagination, AlertContainer, NumberInput } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import './CommonPage.css';

function formatCurrency(n) {
  return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' ر.س';
}

export default function ProductsPage() {
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [totalRecords, setTotalRecords] = useState(0);
  const [alerts, setAlerts] = useState([]);
  const [modalOpen, setModalOpen] = useState(false);
  const [editItem, setEditItem] = useState(null);
  const [saving, setSaving] = useState(false);

  const productForm = useForm(
    { name: '', sku: '', cost_price: '', sell_price: '', min_stock: '', current_stock: '0', unit: '', notes: '' },
    {
      name: [validators.required('اسم المنتج')],
      cost_price: [validators.required('سعر التكلفة'), validators.positive('سعر التكلفة')],
      sell_price: [validators.required('سعر البيع'), validators.positive('سعر البيع')],
      min_stock: [validators.min(0, 'الحد الأدنى')],
    }
  );

  const fetchData = useCallback(async () => {
    setLoading(true);
    try {
      const { data } = await getProducts({ search, page });
      if (data.success) { setProducts(data.data); setTotalRecords(data.meta?.total || 0); }
    } catch { setAlerts((prev) => [...prev, { type: 'danger', message: 'فشل في تحميل البيانات' }]); }
    finally { setLoading(false); }
  }, [page, search]);
  useEffect(() => { fetchData(); }, [fetchData]);
  useEffect(() => {
    if (editItem) {
      productForm.setAllValues({ name: editItem.name || '', sku: editItem.sku || '', cost_price: editItem.cost_price || '', sell_price: editItem.sell_price || '', min_stock: editItem.min_stock || '', current_stock: editItem.current_stock || '0', unit: editItem.unit || '', notes: editItem.notes || '' });
      setModalOpen(true);
    }
  }, [editItem, productForm]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!productForm.validateAll()) return;
    setSaving(true);
    try {
      if (editItem) { await updateProduct(editItem.id, productForm.values); setAlerts((prev) => [...prev, { type: 'success', message: 'تم تحديث المنتج' }]); }
      else { await createProduct(productForm.values); setAlerts((prev) => [...prev, { type: 'success', message: 'تم إضافة المنتج' }]); }
      setModalOpen(false); setEditItem(null);
      productForm.reset();
      fetchData();
    } catch (err) { setAlerts((prev) => [...prev, { type: 'danger', message: err.userMessage || err.response?.data?.error || 'حدث خطأ' }]); }
    finally { setSaving(false); }
  };

  const handleDelete = async (id, name) => {
    if (!window.confirm(`حذف المنتج "${name}"؟`)) return;
    try { await deleteProduct(id); setAlerts((prev) => [...prev, { type: 'success', message: 'تم حذف المنتج' }]); fetchData(); }
    catch { setAlerts((prev) => [...prev, { type: 'danger', message: 'فشل في الحذف' }]); }
  };

  const columns = [
    { key: 'name', label: 'المنتج', sortable: true },
    { key: 'sku', label: 'الرمز' },
    { key: 'cost_price', label: 'سعر التكلفة', render: (r) => formatCurrency(r.cost_price) },
    { key: 'sell_price', label: 'سعر البيع', render: (r) => formatCurrency(r.sell_price) },
    {
      key: 'current_stock', label: 'المخزون', render: (r) => {
        const isLow = Number(r.current_stock) <= Number(r.min_stock);
        return <span className={isLow ? 'low-stock' : ''}>{Number(r.current_stock || 0).toFixed(3)} {r.unit}</span>;
      }
    },
    { key: 'min_stock', label: 'الحد الأدنى', render: (r) => `${Number(r.min_stock || 0).toFixed(3)} ${r.unit}` },
  ];

  const actions = (row) => (
    <div className="actions-group">
      <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => setEditItem(row)}><i className="fas fa-edit"></i> تعديل</AppButton>
      <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleDelete(row.id, row.name)}><i className="fas fa-trash"></i> حذف</AppButton>
    </div>
  );

  return (
    <div className="container-fluid common-page">
      <AlertContainer alerts={alerts} onDismiss={(i) => setAlerts((prev) => prev.filter((_, idx) => idx !== i))} />
      <AppCard className="page-card">
        <SearchBar value={search} onChange={setSearch} placeholder="بحث بالاسم أو الرمز" />
      </AppCard>
      <AppCard className="page-card">
        <div className="card-header-row">
          <h3>المنتجات ({totalRecords})</h3>
          <AppButton onClick={() => { setEditItem(null); productForm.reset(); setModalOpen(true); }}>
            <i className="fas fa-plus"></i> إضافة منتج
          </AppButton>
        </div>
        <DataTable columns={columns} data={products} loading={loading} emptyMessage="لا توجد منتجات" actions={actions} />
        <Pagination currentPage={page} totalPages={Math.ceil(totalRecords / 15)} onPageChange={setPage} />
      </AppCard>
      <Modal isOpen={modalOpen} onClose={() => { setModalOpen(false); setEditItem(null); }} title={editItem ? 'تعديل منتج' : 'إضافة منتج'} size="lg">
        <form onSubmit={handleSubmit}>
          <div className="form-row">
            <TextInput label="اسم المنتج" value={productForm.values.name} onChange={(e) => productForm.setValue('name', e.target.value)} error={productForm.touched.name && productForm.errors.name} required />
            <TextInput label="الرمز (SKU)" value={productForm.values.sku} onChange={(e) => productForm.setValue('sku', e.target.value)} />
          </div>
          <div className="form-row">
            <NumberInput label="سعر التكلفة" step="0.01" value={productForm.values.cost_price} onChange={(e) => productForm.setValue('cost_price', e.target.value)} error={productForm.touched.cost_price && productForm.errors.cost_price} required />
            <NumberInput label="سعر البيع" step="0.01" value={productForm.values.sell_price} onChange={(e) => productForm.setValue('sell_price', e.target.value)} error={productForm.touched.sell_price && productForm.errors.sell_price} required />
          </div>
          <div className="form-row">
            <NumberInput label="الحد الأدنى" step="0.001" value={productForm.values.min_stock} onChange={(e) => productForm.setValue('min_stock', e.target.value)} error={productForm.touched.min_stock && productForm.errors.min_stock} />
            <TextInput label="الوحدة" value={productForm.values.unit} onChange={(e) => productForm.setValue('unit', e.target.value)} placeholder="قطعة / لتر / كجم" />
          </div>
          <TextAreaInput label="ملاحظات" value={productForm.values.notes} onChange={(e) => productForm.setValue('notes', e.target.value)} rows={2} />
          <FormActions>
            <AppButton type="button" variant="secondary" onClick={() => { setModalOpen(false); setEditItem(null); }}>إلغاء</AppButton>
            <AppButton type="submit" disabled={saving}>
              {saving ? <><i className="fas fa-spinner fa-spin"></i> جاري الحفظ...</> : 'حفظ'}
            </AppButton>
          </FormActions>
        </form>
      </Modal>
    </div>
  );
}





