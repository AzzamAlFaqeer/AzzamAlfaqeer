import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, DataTable, Modal, TextInput, TextAreaInput, SelectInput, NumberInput, PageLoader } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
export default function FixedAssetsPage() {
  const [assets, setAssets] = useState([]);
  const [categories, setCategories] = useState([]);
  const [employees, setEmployees] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [editingAsset, setEditingAsset] = useState(null);
  const [saving, setSaving] = useState(false);

  const assetForm = useForm(
    { asset_code: '', asset_name: '', asset_type: '', category_id: '', serial_number: '', manufacturer: '', model: '', purchase_date: '', purchase_cost: 0, salvage_value: 0, useful_life_months: 60, depreciation_method: 'straight_line', depreciation_rate: '', location: '', custodian_id: '', notes: '' },
    {
      asset_name: [validators.required('اسم الأصل')],
      asset_type: [validators.required('النوع')],
      purchase_date: [validators.required('تاريخ الشراء'), validators.date()],
      purchase_cost: [validators.min(0, 'تكلفة الشراء')],
    }
  );

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=fixed_assets');
        setAssets(res.data.data?.assets || []);
        setCategories(res.data.data?.categories || []);
        setEmployees(res.data.data?.employees || []);
      } catch (e) {
        setAlert({ type: 'error', message: e.userMessage || 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const openForm = (asset = null) => {
    setEditingAsset(asset);
    if (asset) {
      assetForm.setAllValues({
        asset_code: asset.asset_code || '',
        asset_name: asset.asset_name || '',
        asset_type: asset.asset_type || '',
        category_id: asset.category_id || '',
        serial_number: asset.serial_number || '',
        manufacturer: asset.manufacturer || '',
        model: asset.model || '',
        purchase_date: asset.purchase_date || '',
        purchase_cost: asset.purchase_cost || 0,
        salvage_value: asset.salvage_value || 0,
        useful_life_months: asset.useful_life_months || 60,
        depreciation_method: asset.depreciation_method || 'straight_line',
        depreciation_rate: asset.depreciation_rate || '',
        location: asset.location || '',
        custodian_id: asset.custodian_id || '',
        notes: asset.notes || '',
      });
    } else {
      assetForm.reset();
    }
    setShowForm(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!assetForm.validateAll()) return;
    setSaving(true);
    try {
      await api.post('?action=fixed_assets', { ...assetForm.values, action_type: editingAsset ? 'edit' : 'add', id: editingAsset?.id });
      setAlert({ type: 'success', message: editingAsset ? 'تم تحديث الأصل' : 'تم إضافة الأصل' });
      setShowForm(false);
      const res = await api.get('?action=fixed_assets');
      setAssets(res.data.data?.assets || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل الحفظ' });
    } finally {
      setSaving(false);
    }
  };

  const handleDepreciation = async (asset) => {
    try {
      await api.post('?action=fixed_assets', { action_type: 'depreciate', id: asset.id });
      setAlert({ type: 'success', message: 'تم حساب الاستهلاك' });
      const res = await api.get('?action=fixed_assets');
      setAssets(res.data.data?.assets || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل حساب الاستهلاك' });
    }
  };

  const handleDispose = async (asset) => {
    if (!confirm('هل أنت متأكد من التصرف في هذا الأصل؟')) return;
    try {
      await api.post('?action=fixed_assets', { action_type: 'dispose', id: asset.id });
      setAlert({ type: 'success', message: 'تم التصرف في الأصل' });
      const res = await api.get('?action=fixed_assets');
      setAssets(res.data.data?.assets || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل التصرف' });
    }
  };

  const columns = [
    { key: 'asset_code', label: 'كود الأصل' },
    { key: 'asset_name', label: 'اسم الأصل' },
    { key: 'asset_type', label: 'النوع' },
    { key: 'purchase_date', label: 'تاريخ الشراء' },
    { key: 'purchase_cost', label: 'تكلفة الشراء', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'accumulated_depreciation', label: 'مجمع الاستهلاك', render: (v) => `${Number(v || 0).toFixed(2)} ر.س` },
    { key: 'net_book_value', label: 'القيمة الدفترية', render: (v) => `${Number(v || 0).toFixed(2)} ر.س` },
    { key: 'is_active', label: 'الحالة', render: (v) => v ? <AppBadge tone="success">نشط</AppBadge> : <AppBadge tone="danger">غير نشط</AppBadge> },
    { key: 'disposed', label: 'التصرف', render: (v) => v ? <AppBadge tone="warning">مُتصرف</AppBadge> : '' },
    { key: 'actions', label: 'إجراءات', render: (_, row) => (
      <div className="actions-group">
        <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => openForm(row)}><i className="fas fa-edit"></i></AppButton>
        {!row.disposed && <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleDepreciation(row)} title="حساب الاستهلاك"><i className="fas fa-calculator"></i></AppButton>}
        {!row.disposed && <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleDispose(row)} title="تصرف"><i className="fas fa-trash-alt"></i></AppButton>}
      </div>
    ) },
  ];

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">الأصول الثابتة</h1>
        <AppButton type="button" onClick={() => openForm()}><i className="fas fa-plus settings-spinner"></i>إضافة أصل</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <DataTable columns={columns} data={assets} searchPlaceholder="بحث في الأصول..." />
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title={editingAsset ? 'تعديل الأصل' : 'إضافة أصل جديد'} size="lg">
        <form onSubmit={handleSubmit}>
          <div className="row g-2">
            <div className="col-md-6 mb-3">
              <TextInput label="كود الأصل" value={assetForm.values.asset_code} onChange={(e) => assetForm.setValue('asset_code', e.target.value)} hint="يُولد تلقائياً إن تُرك فارغاً" />
            </div>
            <div className="col-md-6 mb-3">
              <TextInput label="اسم الأصل" value={assetForm.values.asset_name} onChange={(e) => assetForm.setValue('asset_name', e.target.value)} error={assetForm.touched.asset_name && assetForm.errors.asset_name} />
            </div>
            <div className="col-md-4 mb-3">
              <TextInput label="النوع" value={assetForm.values.asset_type} onChange={(e) => assetForm.setValue('asset_type', e.target.value)} error={assetForm.touched.asset_type && assetForm.errors.asset_type} />
            </div>
            <div className="col-md-4 mb-3">
              <SelectInput label="الفئة" value={assetForm.values.category_id} onChange={(e) => assetForm.setValue('category_id', e.target.value)} options={categories.map((c) => ({ value: c.id, label: c.name }))} />
            </div>
            <div className="col-md-4 mb-3">
              <SelectInput label="المسؤول" value={assetForm.values.custodian_id} onChange={(e) => assetForm.setValue('custodian_id', e.target.value)} options={employees.map((emp) => ({ value: emp.id, label: emp.name }))} />
            </div>
            <div className="col-md-4 mb-3">
              <TextInput label="الرقم التسلسلي" value={assetForm.values.serial_number} onChange={(e) => assetForm.setValue('serial_number', e.target.value)} />
            </div>
            <div className="col-md-4 mb-3">
              <TextInput label="الشركة المصنعة" value={assetForm.values.manufacturer} onChange={(e) => assetForm.setValue('manufacturer', e.target.value)} />
            </div>
            <div className="col-md-4 mb-3">
              <TextInput label="الموديل" value={assetForm.values.model} onChange={(e) => assetForm.setValue('model', e.target.value)} />
            </div>
            <div className="col-md-4 mb-3">
              <TextInput label="تاريخ الشراء" type="date" value={assetForm.values.purchase_date} onChange={(e) => assetForm.setValue('purchase_date', e.target.value)} error={assetForm.touched.purchase_date && assetForm.errors.purchase_date} />
            </div>
            <div className="col-md-4 mb-3">
              <NumberInput label="تكلفة الشراء" step="0.01" value={assetForm.values.purchase_cost} onChange={(e) => assetForm.setValue('purchase_cost', e.target.value)} error={assetForm.touched.purchase_cost && assetForm.errors.purchase_cost} />
            </div>
            <div className="col-md-4 mb-3">
              <NumberInput label="القيمة التخريدية" step="0.01" value={assetForm.values.salvage_value} onChange={(e) => assetForm.setValue('salvage_value', e.target.value)} />
            </div>
            <div className="col-md-4 mb-3">
              <NumberInput label="العمر الافتراضي (أشهر)" value={assetForm.values.useful_life_months} onChange={(e) => assetForm.setValue('useful_life_months', e.target.value)} />
            </div>
            <div className="col-md-4 mb-3">
              <SelectInput label="طريقة الاستهلاك" value={assetForm.values.depreciation_method} onChange={(e) => assetForm.setValue('depreciation_method', e.target.value)} options={[{ value: 'straight_line', label: 'القسط الثابت' }, { value: 'declining_balance', label: 'القسط المتناقص' }]} />
            </div>
            <div className="col-md-4 mb-3">
              <NumberInput label="معدل الاستهلاك (%)" step="0.01" value={assetForm.values.depreciation_rate} onChange={(e) => assetForm.setValue('depreciation_rate', e.target.value)} hint="تُحسب تلقائياً للقسط الثابت" />
            </div>
            <div className="col-md-4 mb-3">
              <TextInput label="الموقع" value={assetForm.values.location} onChange={(e) => assetForm.setValue('location', e.target.value)} />
            </div>
            <div className="col-12 mb-3">
              <TextAreaInput label="ملاحظات" value={assetForm.values.notes} onChange={(e) => assetForm.setValue('notes', e.target.value)} rows={2} />
            </div>
          </div>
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





