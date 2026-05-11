import { useState, useEffect, useCallback } from 'react';
import { Link } from 'react-router-dom';
import { getEmployees, createEmployee, updateEmployee, deleteEmployee } from '../services/api';
import { DataTable, Modal, TextInput, TextAreaInput, FormActions, SearchBar, Pagination, AlertContainer, NumberInput } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import './CommonPage.css';

function formatCurrency(n) {
  return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' ر.س';
}

export default function EmployeesPage() {
  const [employees, setEmployees] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [totalRecords, setTotalRecords] = useState(0);
  const [alerts, setAlerts] = useState([]);
  const [modalOpen, setModalOpen] = useState(false);
  const [editItem, setEditItem] = useState(null);
  const [saving, setSaving] = useState(false);

  const employeeForm = useForm(
    { name: '', phone: '', position: '', base_salary: '', commission_rate: '0', notes: '' },
    {
      name: [validators.required('اسم الموظف')],
      phone: [validators.required('الجوال'), validators.phone()],
      base_salary: [validators.required('الراتب الأساسي'), validators.positive('الراتب الأساسي')],
      commission_rate: [validators.min(0, 'نسبة العمولة'), validators.max(100, 'نسبة العمولة')],
    }
  );

  const fetchData = useCallback(async () => {
    setLoading(true);
    try {
      const { data } = await getEmployees({ search, page });
      if (data.success) { setEmployees(data.data); setTotalRecords(data.meta?.total || 0); }
    } catch { setAlerts((prev) => [...prev, { type: 'danger', message: 'فشل في تحميل البيانات' }]); }
    finally { setLoading(false); }
  }, [page, search]);
  useEffect(() => { fetchData(); }, [fetchData]);
  useEffect(() => {
    if (editItem) {
      employeeForm.setAllValues({ name: editItem.name || '', phone: editItem.phone || '', position: editItem.position || '', base_salary: editItem.base_salary || '', commission_rate: editItem.commission_rate || '0', notes: editItem.notes || '' });
      setModalOpen(true);
    }
  }, [editItem, employeeForm]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!employeeForm.validateAll()) return;
    setSaving(true);
    try {
      if (editItem) { await updateEmployee(editItem.id, employeeForm.values); setAlerts((prev) => [...prev, { type: 'success', message: 'تم تحديث الموظف' }]); }
      else { await createEmployee(employeeForm.values); setAlerts((prev) => [...prev, { type: 'success', message: 'تم إضافة الموظف' }]); }
      setModalOpen(false); setEditItem(null);
      employeeForm.reset();
      fetchData();
    } catch (err) { setAlerts((prev) => [...prev, { type: 'danger', message: err.userMessage || err.response?.data?.error || 'حدث خطأ' }]); }
    finally { setSaving(false); }
  };

  const handleDelete = async (id, name) => {
    if (!window.confirm(`حذف الموظف "${name}"؟`)) return;
    try { await deleteEmployee(id); setAlerts((prev) => [...prev, { type: 'success', message: 'تم حذف الموظف' }]); fetchData(); }
    catch { setAlerts((prev) => [...prev, { type: 'danger', message: 'فشل في الحذف' }]); }
  };

  const columns = [
    { key: 'name', label: 'الاسم', sortable: true },
    { key: 'phone', label: 'الجوال' },
    { key: 'position', label: 'المنصب' },
    { key: 'base_salary', label: 'الراتب الأساسي', render: (r) => formatCurrency(r.base_salary) },
    { key: 'commission_rate', label: 'نسبة العمولة (%)' },
  ];

  const actions = (row) => (
    <div className="actions-group">
      <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => setEditItem(row)}><i className="fas fa-edit"></i> تعديل</AppButton>
      <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleDelete(row.id, row.name)}><i className="fas fa-trash"></i> حذف</AppButton>
      <AppButton as={Link} to={`/employees/view/${row.id}`} variant="ghost" className="btn-sm"><i className="fas fa-eye"></i> عرض</AppButton>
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
          <h3>الموظفون ({totalRecords})</h3>
          <AppButton onClick={() => { setEditItem(null); employeeForm.reset(); setModalOpen(true); }}>
            <i className="fas fa-plus"></i> إضافة موظف
          </AppButton>
        </div>
        <DataTable columns={columns} data={employees} loading={loading} emptyMessage="لا يوجد موظفون" actions={actions} />
        <Pagination currentPage={page} totalPages={Math.ceil(totalRecords / 15)} onPageChange={setPage} />
      </AppCard>
      <Modal isOpen={modalOpen} onClose={() => { setModalOpen(false); setEditItem(null); }} title={editItem ? 'تعديل موظف' : 'إضافة موظف'} size="lg">
        <form onSubmit={handleSubmit}>
          <div className="form-row">
            <TextInput label="الاسم" value={employeeForm.values.name} onChange={(e) => employeeForm.setValue('name', e.target.value)} error={employeeForm.touched.name && employeeForm.errors.name} required />
            <TextInput label="الجوال" value={employeeForm.values.phone} onChange={(e) => employeeForm.setValue('phone', e.target.value)} error={employeeForm.touched.phone && employeeForm.errors.phone} required />
          </div>
          <div className="form-row">
            <TextInput label="المنصب" value={employeeForm.values.position} onChange={(e) => employeeForm.setValue('position', e.target.value)} />
            <NumberInput label="الراتب الأساسي" step="0.01" value={employeeForm.values.base_salary} onChange={(e) => employeeForm.setValue('base_salary', e.target.value)} error={employeeForm.touched.base_salary && employeeForm.errors.base_salary} required />
          </div>
          <NumberInput label="نسبة العمولة (%)" step="0.1" value={employeeForm.values.commission_rate} onChange={(e) => employeeForm.setValue('commission_rate', e.target.value)} error={employeeForm.touched.commission_rate && employeeForm.errors.commission_rate} />
          <TextAreaInput label="ملاحظات" value={employeeForm.values.notes} onChange={(e) => employeeForm.setValue('notes', e.target.value)} rows={2} />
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





