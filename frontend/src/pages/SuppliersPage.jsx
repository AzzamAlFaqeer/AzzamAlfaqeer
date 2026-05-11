import { useState, useEffect, useCallback } from 'react';
import { Link } from 'react-router-dom';
import { getSuppliers, createSupplier, updateSupplier, deleteSupplier } from '../services/api';
import { DataTable, Modal, TextInput, TextAreaInput, FormActions, SearchBar, Pagination, AlertContainer } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import './CommonPage.css';

function formatCurrency(n) {
  return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' ر.س';
}

export default function SuppliersPage() {
  const [suppliers, setSuppliers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [totalRecords, setTotalRecords] = useState(0);
  const [alerts, setAlerts] = useState([]);
  const [modalOpen, setModalOpen] = useState(false);
  const [editItem, setEditItem] = useState(null);
  const [saving, setSaving] = useState(false);

  const supplierForm = useForm(
    { name: '', phone: '', email: '', address: '', notes: '' },
    {
      name: [validators.required('اسم المورد')],
      phone: [validators.required('الجوال'), validators.phone()],
      email: [validators.email()],
    }
  );

  const fetchData = useCallback(async () => {
    setLoading(true);
    try {
      const { data } = await getSuppliers({ search, page });
      if (data.success) { setSuppliers(data.data); setTotalRecords(data.meta?.total || 0); }
    } catch { setAlerts((prev) => [...prev, { type: 'danger', message: 'فشل في تحميل البيانات' }]); }
    finally { setLoading(false); }
  }, [page, search]);
  useEffect(() => { fetchData(); }, [fetchData]);
  useEffect(() => {
    if (editItem) {
      supplierForm.setAllValues({ name: editItem.name || '', phone: editItem.phone || '', email: editItem.email || '', address: editItem.address || '', notes: editItem.notes || '' });
      setModalOpen(true);
    }
  }, [editItem, supplierForm]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!supplierForm.validateAll()) return;
    setSaving(true);
    try {
      if (editItem) { await updateSupplier(editItem.id, supplierForm.values); setAlerts((prev) => [...prev, { type: 'success', message: 'تم تحديث المورد' }]); }
      else { await createSupplier(supplierForm.values); setAlerts((prev) => [...prev, { type: 'success', message: 'تم إضافة المورد' }]); }
      setModalOpen(false); setEditItem(null);
      supplierForm.reset();
      fetchData();
    } catch (err) { setAlerts((prev) => [...prev, { type: 'danger', message: err.userMessage || err.response?.data?.error || 'حدث خطأ' }]); }
    finally { setSaving(false); }
  };

  const handleDelete = async (id, name) => {
    if (!window.confirm(`حذف المورد "${name}"؟`)) return;
    try { await deleteSupplier(id); setAlerts((prev) => [...prev, { type: 'success', message: 'تم حذف المورد' }]); fetchData(); }
    catch { setAlerts((prev) => [...prev, { type: 'danger', message: 'فشل في الحذف' }]); }
  };

  const columns = [
    { key: 'name', label: 'المورد', sortable: true },
    { key: 'phone', label: 'الجوال' },
    { key: 'email', label: 'البريد الإلكتروني' },
    { key: 'total_due', label: 'الذمة', render: (r) => Number(r.total_due) > 0 ? <AppBadge tone="danger">{formatCurrency(r.total_due)}</AppBadge> : formatCurrency(0) },
    { key: 'address', label: 'العنوان' },
  ];

  const actions = (row) => (
    <div className="actions-group">
      <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => setEditItem(row)}><i className="fas fa-edit"></i> تعديل</AppButton>
      <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleDelete(row.id, row.name)}><i className="fas fa-trash"></i> حذف</AppButton>
      <AppButton as={Link} to={`/suppliers/view/${row.id}`} variant="ghost" className="btn-sm"><i className="fas fa-eye"></i> عرض</AppButton>
    </div>
  );

  return (
    <div className="container-fluid common-page">
      <AlertContainer alerts={alerts} onDismiss={(i) => setAlerts((prev) => prev.filter((_, idx) => idx !== i))} />
      <AppCard className="page-card">
        <SearchBar value={search} onChange={setSearch} placeholder="بحث بالاسم أو الجوال" />
      </AppCard>
      <AppCard className="page-card">
        <div className="card-header-row">
          <h3>الموردون ({totalRecords})</h3>
          <AppButton onClick={() => { setEditItem(null); supplierForm.reset(); setModalOpen(true); }}>
            <i className="fas fa-plus"></i> إضافة مورد
          </AppButton>
        </div>
        <DataTable columns={columns} data={suppliers} loading={loading} emptyMessage="لا يوجد موردون" actions={actions} />
        <Pagination currentPage={page} totalPages={Math.ceil(totalRecords / 15)} onPageChange={setPage} />
      </AppCard>
      <Modal isOpen={modalOpen} onClose={() => { setModalOpen(false); setEditItem(null); }} title={editItem ? 'تعديل مورد' : 'إضافة مورد'} size="lg">
        <form onSubmit={handleSubmit}>
          <div className="form-row">
            <TextInput label="اسم المورد" value={supplierForm.values.name} onChange={(e) => supplierForm.setValue('name', e.target.value)} error={supplierForm.touched.name && supplierForm.errors.name} required />
            <TextInput label="الجوال" value={supplierForm.values.phone} onChange={(e) => supplierForm.setValue('phone', e.target.value)} error={supplierForm.touched.phone && supplierForm.errors.phone} required />
          </div>
          <TextInput label="البريد الإلكتروني" type="email" value={supplierForm.values.email} onChange={(e) => supplierForm.setValue('email', e.target.value)} error={supplierForm.touched.email && supplierForm.errors.email} />
          <TextAreaInput label="العنوان" value={supplierForm.values.address} onChange={(e) => supplierForm.setValue('address', e.target.value)} rows={2} />
          <TextAreaInput label="ملاحظات" value={supplierForm.values.notes} onChange={(e) => supplierForm.setValue('notes', e.target.value)} rows={2} />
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





