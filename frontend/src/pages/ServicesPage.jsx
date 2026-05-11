import { useState, useEffect, useCallback } from 'react';
import { getServices, createService, updateService, deleteService } from '../services/api';
import { DataTable, Modal, TextInput, TextAreaInput, FormActions, SearchBar, Pagination, AlertContainer, NumberInput, SelectInput } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import './CommonPage.css';

function formatCurrency(n) {
  return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' ر.س';
}

export default function ServicesPage() {
  const [services, setServices] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [totalRecords, setTotalRecords] = useState(0);
  const [alerts, setAlerts] = useState([]);
  const [modalOpen, setModalOpen] = useState(false);
  const [editItem, setEditItem] = useState(null);
  const [departments, setDepartments] = useState([]);
  const [saving, setSaving] = useState(false);

  const serviceForm = useForm(
    { name: '', price: '', duration_minutes: '', department_id: '', notes: '' },
    {
      name: [validators.required('اسم الخدمة')],
      price: [validators.required('السعر'), validators.positive('السعر')],
      duration_minutes: [validators.min(1, 'المدة')],
    }
  );

  const fetchData = useCallback(async () => {
    setLoading(true);
    try {
      const { data } = await getServices({ search, page });
      if (data.success) { setServices(data.data); setTotalRecords(data.meta?.total || 0); }
    } catch { setAlerts((prev) => [...prev, { type: 'danger', message: 'فشل في تحميل البيانات' }]); }
    finally { setLoading(false); }
  }, [page, search]);

  const fetchDepartments = useCallback(async () => {
    try {
      const res = await fetch('/car_detailing_system/api/index.php?action=departments');
      const json = await res.json();
      if (json.success) setDepartments(json.data || []);
    } catch {
      // ignore departments loading errors
    }
  }, []);
  useEffect(() => {
    fetchData();
    fetchDepartments();
  }, [fetchData, fetchDepartments]);

  useEffect(() => {
    if (editItem) {
      serviceForm.setAllValues({ name: editItem.name || '', price: editItem.price || '', duration_minutes: editItem.duration_minutes || '', department_id: editItem.department_id || '', notes: editItem.notes || '' });
      setModalOpen(true);
    }
  }, [editItem, serviceForm]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!serviceForm.validateAll()) return;
    setSaving(true);
    try {
      if (editItem) { await updateService(editItem.id, serviceForm.values); setAlerts((prev) => [...prev, { type: 'success', message: 'تم تحديث الخدمة' }]); }
      else { await createService(serviceForm.values); setAlerts((prev) => [...prev, { type: 'success', message: 'تم إضافة الخدمة' }]); }
      setModalOpen(false); setEditItem(null);
      serviceForm.reset();
      fetchData();
    } catch (err) { setAlerts((prev) => [...prev, { type: 'danger', message: err.userMessage || err.response?.data?.error || 'حدث خطأ' }]); }
    finally { setSaving(false); }
  };

  const handleDelete = async (id, name) => {
    if (!window.confirm(`حذف الخدمة "${name}"؟`)) return;
    try { await deleteService(id); setAlerts((prev) => [...prev, { type: 'success', message: 'تم حذف الخدمة' }]); fetchData(); }
    catch { setAlerts((prev) => [...prev, { type: 'danger', message: 'فشل في الحذف' }]); }
  };

  const columns = [
    { key: 'name', label: 'الخدمة', sortable: true },
    { key: 'price', label: 'السعر', render: (r) => formatCurrency(r.price) },
    { key: 'duration_minutes', label: 'المدة (دقيقة)' },
    { key: 'department_name', label: 'القسم' },
    { key: 'notes', label: 'ملاحظات' },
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
        <SearchBar value={search} onChange={setSearch} placeholder="بحث باسم الخدمة" />
      </AppCard>
      <AppCard className="page-card">
        <div className="card-header-row">
          <h3>الخدمات ({totalRecords})</h3>
          <AppButton onClick={() => { setEditItem(null); serviceForm.reset(); setModalOpen(true); }}>
            <i className="fas fa-plus"></i> إضافة خدمة
          </AppButton>
        </div>
        <DataTable columns={columns} data={services} loading={loading} emptyMessage="لا توجد خدمات" actions={actions} />
        <Pagination currentPage={page} totalPages={Math.ceil(totalRecords / 15)} onPageChange={setPage} />
      </AppCard>
      <Modal isOpen={modalOpen} onClose={() => { setModalOpen(false); setEditItem(null); }} title={editItem ? 'تعديل خدمة' : 'إضافة خدمة'} size="lg">
        <form onSubmit={handleSubmit}>
          <div className="form-row">
            <TextInput label="اسم الخدمة" value={serviceForm.values.name} onChange={(e) => serviceForm.setValue('name', e.target.value)} error={serviceForm.touched.name && serviceForm.errors.name} required />
            <NumberInput label="السعر" step="0.01" value={serviceForm.values.price} onChange={(e) => serviceForm.setValue('price', e.target.value)} error={serviceForm.touched.price && serviceForm.errors.price} required />
          </div>
          <div className="form-row">
            <NumberInput label="المدة (بالدقائق)" value={serviceForm.values.duration_minutes} onChange={(e) => serviceForm.setValue('duration_minutes', e.target.value)} error={serviceForm.touched.duration_minutes && serviceForm.errors.duration_minutes} />
            <SelectInput label="القسم" value={serviceForm.values.department_id} onChange={(e) => serviceForm.setValue('department_id', e.target.value)} options={departments.map((d) => ({ value: d.id, label: d.name }))} />
          </div>
          <TextAreaInput label="ملاحظات" value={serviceForm.values.notes} onChange={(e) => serviceForm.setValue('notes', e.target.value)} rows={2} />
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





