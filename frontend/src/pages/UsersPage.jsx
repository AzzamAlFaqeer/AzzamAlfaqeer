import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, DataTable, Modal, TextInput, SelectInput, CheckboxInput, PageLoader } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
const MODULE_LABELS = {
  invoices: 'الفواتير',
  payments: 'القبض والصرف',
  customers: 'العملاء',
  services: 'الخدمات',
  products: 'المنتجات',
  purchases: 'المشتريات',
  suppliers: 'الموردون',
  inventory_issues: 'الصرف المخزني',
  employees: 'الموظفون',
  expenses: 'المصروفات',
  reports: 'التقارير',
  users: 'المستخدمون والصلاحيات',
};

export default function UsersPage() {
  const [users, setUsers] = useState([]);
  const [employees, setEmployees] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [showPermissions, setShowPermissions] = useState(false);
  const [editingUser, setEditingUser] = useState(null);
  const [permissions, setPermissions] = useState({});
  const [permissionUserId, setPermissionUserId] = useState(null);
  const [passwordReset, setPasswordReset] = useState(false);
  const [saving, setSaving] = useState(false);

  const ROLE_OPTIONS = [
    { value: 'admin', label: 'مدير' },
    { value: 'accountant', label: 'محاسب' },
    { value: 'employee', label: 'موظف' },
  ];

  const userForm = useForm(
    { username: '', full_name: '', password: '', role: 'employee', is_active: 1, linked_employee_id: '' },
    {
      username: [validators.required('اسم المستخدم')],
    }
  );

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=users');
        setUsers(res.data.data?.users || []);
        setEmployees(res.data.data?.employees || []);
      } catch (e) {
        setAlert({ type: 'error', message: e.userMessage || 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const openForm = (user = null) => {
    setEditingUser(user);
    if (user) {
      userForm.setAllValues({ username: user.username || '', full_name: user.full_name || '', password: '', role: user.role || 'employee', is_active: user.is_active ? 1 : 0, linked_employee_id: user.employee_id || '' });
    } else {
      userForm.reset();
    }
    setPasswordReset(false);
    setShowForm(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!editingUser) {
      userForm.validateAll();
      const passErr = !userForm.values.password ? 'كلمة المرور مطلوبة' : null;
      if (passErr || userForm.hasErrors) {
        if (passErr) setAlert({ type: 'danger', message: passErr });
        return;
      }
    } else if (userForm.validateAll() === false) {
      return;
    }
    setSaving(true);
    try {
      const payload = { ...userForm.values, action_type: editingUser ? 'edit' : 'add', id: editingUser?.id };
      if (!editingUser || passwordReset) {
        payload.password = userForm.values.password;
      }
      await api.post('?action=users', payload);
      setAlert({ type: 'success', message: editingUser ? 'تم تحديث المستخدم' : 'تم إضافة المستخدم' });
      setShowForm(false);
      const res = await api.get('?action=users');
      setUsers(res.data.data?.users || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل الحفظ' });
    } finally {
      setSaving(false);
    }
  };

  const handleToggleActive = async (user) => {
    try {
      await api.post('?action=users', { action_type: 'toggle_active', id: user.id });
      setAlert({ type: 'success', message: 'تم تحديث حالة المستخدم' });
      const res = await api.get('?action=users');
      setUsers(res.data.data?.users || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل التحديث' });
    }
  };

  const handleDelete = async (user) => {
    if (!confirm('هل أنت متأكد من حذف المستخدم؟')) return;
    try {
      await api.post('?action=users', { action_type: 'delete', id: user.id });
      setAlert({ type: 'success', message: 'تم حذف المستخدم' });
      const res = await api.get('?action=users');
      setUsers(res.data.data?.users || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل الحذف' });
    }
  };

  const openPermissions = async (user) => {
    setPermissionUserId(user.id);
    try {
      const res = await api.get(`?action=users&type=permissions&user_id=${user.id}`);
      const allowed = res.data.data?.permissions || [];
      const perms = {};
      Object.keys(MODULE_LABELS).forEach((key) => { perms[key] = allowed.includes(key); });
      setPermissions(perms);
    } catch {
      const perms = {};
      Object.keys(MODULE_LABELS).forEach((key) => { perms[key] = false; });
      setPermissions(perms);
    }
    setShowPermissions(true);
  };

  const handleSavePermissions = async () => {
    try {
      const allowed = Object.keys(permissions).filter((key) => permissions[key]);
      await api.post('?action=users', { action_type: 'save_permissions', user_id: permissionUserId, permissions: allowed });
      setAlert({ type: 'success', message: 'تم حفظ الصلاحيات' });
      setShowPermissions(false);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل حفظ الصلاحيات' });
    }
  };

  const columns = [
    { key: 'username', label: 'اسم المستخدم' },
    { key: 'full_name', label: 'الاسم الكامل' },
    { key: 'role', label: 'الدور', render: (v) => {
      const labels = { super_admin: 'مدير المنصة', admin: 'مدير', accountant: 'محاسب', employee: 'موظف' };
      return <AppBadge>{labels[v] || v}</AppBadge>;
    }},
    { key: 'is_active', label: 'الحالة', render: (v) => v ? <AppBadge tone="success">نشط</AppBadge> : <AppBadge tone="danger">معطل</AppBadge> },
    { key: 'actions', label: 'إجراءات', render: (_, row) => (
      <div className="actions-group">
        <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => openForm(row)} title="تعديل"><i className="fas fa-edit"></i></AppButton>
        <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => openPermissions(row)} title="الصلاحيات"><i className="fas fa-key"></i></AppButton>
        <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleToggleActive(row)} title={row.is_active ? 'تعطيل' : 'تفعيل'}>
          <i className={`fas ${row.is_active ? 'fa-ban' : 'fa-check'}`}></i>
        </AppButton>
        <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleDelete(row)} title="حذف"><i className="fas fa-trash"></i></AppButton>
      </div>
    ) },
  ];

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">المستخدمون والصلاحيات</h1>
        <AppButton onClick={() => openForm()}><i className="fas fa-plus settings-spinner"></i>إضافة مستخدم</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <DataTable columns={columns} data={users} searchPlaceholder="بحث في المستخدمين..." />
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title={editingUser ? 'تعديل المستخدم' : 'إضافة مستخدم جديد'}>
        <form onSubmit={handleSubmit}>
          <TextInput label="اسم المستخدم" value={userForm.values.username} onChange={(e) => userForm.setValue('username', e.target.value)} error={userForm.touched.username && userForm.errors.username} required />
          <TextInput label="الاسم الكامل" value={userForm.values.full_name} onChange={(e) => userForm.setValue('full_name', e.target.value)} />
          <TextInput label={editingUser ? 'كلمة المرور الجديدة (اتركه فارغاً إذا لم ترد التغيير)' : 'كلمة المرور'} type="password" value={userForm.values.password} onChange={(e) => userForm.setValue('password', e.target.value)} required={!editingUser} />
          <SelectInput label="الدور" value={userForm.values.role} onChange={(e) => userForm.setValue('role', e.target.value)} options={ROLE_OPTIONS} />
          <SelectInput
            label="ربط بموظف"
            value={userForm.values.linked_employee_id}
            onChange={(e) => userForm.setValue('linked_employee_id', e.target.value)}
            options={employees.map((emp) => ({ value: emp.id, label: emp.name }))}
          />
          <CheckboxInput label="نشط" checked={!!userForm.values.is_active} onChange={(e) => userForm.setValue('is_active', e.target.checked ? 1 : 0)} />
          <div className="form-actions-end">
            <AppButton type="button" variant="secondary" onClick={() => setShowForm(false)}>إلغاء</AppButton>
            <AppButton type="submit" disabled={saving}>
              {saving ? <><i className="fas fa-spinner fa-spin settings-spinner"></i> جاري الحفظ...</> : 'حفظ'}
            </AppButton>
          </div>
        </form>
      </Modal>
      <Modal isOpen={showPermissions} onClose={() => setShowPermissions(false)} title="صلاحيات المستخدم">
        <div className="row g-2 mb-3">
          {Object.entries(MODULE_LABELS).map(([key, label]) => (
            <div className="col-md-6" key={key}>
              <div className="form-check">
                <input className="form-check-input" type="checkbox" id={`perm_${key}`} checked={!!permissions[key]} onChange={(e) => setPermissions({ ...permissions, [key]: e.target.checked })} />
                <label className="form-check-label" htmlFor={`perm_${key}`}>{label}</label>
              </div>
            </div>
          ))}
        </div>
        <div className="form-actions-end">
          <AppButton variant="secondary" onClick={() => setShowPermissions(false)}>إلغاء</AppButton>
          <AppButton onClick={handleSavePermissions}>حفظ الصلاحيات</AppButton>
        </div>
      </Modal>
    </div>
  );
}






