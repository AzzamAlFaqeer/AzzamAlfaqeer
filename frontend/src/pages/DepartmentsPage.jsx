import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, DataTable, Modal, TextInput, TextAreaInput, CheckboxInput, PageLoader } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
export default function DepartmentsPage() {
  const [departments, setDepartments] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [editing, setEditing] = useState(null);
  const [saving, setSaving] = useState(false);

  const deptForm = useForm(
    { name: '', name_en: '', description: '', is_active: 1 },
    {
      name: [validators.required('اسم القسم')],
    }
  );

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=departments');
        setDepartments(res.data.data || []);
      } catch (e) {
        setAlert({ type: 'error', message: e.userMessage || 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const openForm = (dept = null) => {
    setEditing(dept);
    if (dept) {
      deptForm.setAllValues({ name: dept.name || '', name_en: dept.name_en || '', description: dept.description || '', is_active: dept.is_active ? 1 : 0 });
    } else {
      deptForm.reset();
    }
    setShowForm(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!deptForm.validateAll()) return;
    setSaving(true);
    try {
      await api.post('?action=departments', { ...deptForm.values, action_type: editing ? 'edit' : 'add', id: editing?.id });
      setAlert({ type: 'success', message: editing ? 'تم تعديل القسم' : 'تم إضافة القسم' });
      setShowForm(false);
      const res = await api.get('?action=departments');
      setDepartments(res.data.data || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل الحفظ' });
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (dept) => {
    if (!confirm('هل أنت متأكد من حذف القسم؟')) return;
    try {
      await api.post('?action=departments', { action_type: 'delete', id: dept.id });
      setAlert({ type: 'success', message: 'تم حذف القسم' });
      const res = await api.get('?action=departments');
      setDepartments(res.data.data || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل الحذف' });
    }
  };

  const columns = [
    { key: 'name', label: 'اسم القسم' },
    { key: 'name_en', label: 'الاسم بالإنجليزي' },
    { key: 'description', label: 'الوصف' },
    { key: 'is_active', label: 'الحالة', render: (v) => v ? <AppBadge tone="success">نشط</AppBadge> : <AppBadge tone="danger">معطل</AppBadge> },
    { key: 'actions', label: 'إجراءات', render: (_, row) => (
      <div className="actions-group">
        <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => openForm(row)}><i className="fas fa-edit"></i></AppButton>
        <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleDelete(row)}><i className="fas fa-trash"></i></AppButton>
      </div>
    ) },
  ];

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">أقسام الخدمات</h1>
        <AppButton type="button" onClick={() => openForm()}><i className="fas fa-plus settings-spinner"></i>إضافة قسم</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <DataTable columns={columns} data={departments} searchPlaceholder="بحث في الأقسام..." />
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title={editing ? 'تعديل القسم' : 'إضافة قسم جديد'}>
        <form onSubmit={handleSubmit}>
          <TextInput label="اسم القسم" value={deptForm.values.name} onChange={(e) => deptForm.setValue('name', e.target.value)} error={deptForm.touched.name && deptForm.errors.name} required />
          <TextInput label="الاسم بالإنجليزي" value={deptForm.values.name_en} onChange={(e) => deptForm.setValue('name_en', e.target.value)} />
          <TextAreaInput label="الوصف" value={deptForm.values.description} onChange={(e) => deptForm.setValue('description', e.target.value)} rows={2} />
          <CheckboxInput label="نشط" checked={!!deptForm.values.is_active} onChange={(e) => deptForm.setValue('is_active', e.target.checked ? 1 : 0)} />
          <div className="form-actions-end">
            <AppButton type="button" variant="secondary" onClick={() => setShowForm(false)}>إلغاء</AppButton>
            <AppButton type="submit" disabled={saving}>
              {saving ? <><i className="fas fa-spinner fa-spin settings-spinner"></i> جاري الحفظ...</> : 'حفظ'}
            </AppButton>
          </div>
        </form>
      </Modal>
    </div>
  );
}





