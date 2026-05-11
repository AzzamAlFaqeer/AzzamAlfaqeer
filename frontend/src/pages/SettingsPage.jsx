import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader, AppSpinner } from '../components';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppInput from '../components/ui/AppInput';
import ThemeSettingsPage from './settings/ThemeSettingsPage';
export default function SettingsPage() {
  const [activeTab, setActiveTab] = useState('institution');
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [institution, setInstitution] = useState({
    shop_name_ar: '',
    shop_name_en: '',
    address_ar: '',
    address_en: '',
    phone: '',
    email: '',
    commercial_register: '',
    tax_number: '',
    period_type: 'monthly',
    accounting_period_type: 'monthly',
    fiscal_year_start_month: 1,
    allow_open_periods: 0,
    require_period_closure: 0,
  });

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=settings&type=institution');
        if (res.data.data) {
          setInstitution((prev) => ({ ...prev, ...res.data.data }));
        }
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل الإعدادات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const handleSave = async () => {
    setSaving(true);
    try {
      await api.post('?action=settings&type=institution', institution);
      setAlert({ type: 'success', message: 'تم حفظ الإعدادات' });
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل الحفظ' });
    } finally {
      setSaving(false);
    }
  };

  if (loading) return <PageLoader />;

  return (
    <div className="page-container app-page">
      <div className="page-header">
        <h1 className="page-title">الإعدادات</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <div className="settings-tabs">
        <AppButton variant={activeTab === 'institution' ? 'primary' : 'ghost'} onClick={() => setActiveTab('institution')} className="settings-tab">
          بيانات المؤسسة
        </AppButton>
        <AppButton variant={activeTab === 'fiscal' ? 'primary' : 'ghost'} onClick={() => setActiveTab('fiscal')} className="settings-tab">
          السنة المالية
        </AppButton>
        <AppButton variant={activeTab === 'theme' ? 'primary' : 'ghost'} onClick={() => setActiveTab('theme')} className="settings-tab">
          المظهر
        </AppButton>
      </div>
      {activeTab === 'institution' && (
        <AppCard className="settings-card">
          <div className="settings-form-grid">
            <AppInput label="اسم المؤسسة (عربي)" value={institution.shop_name_ar} onChange={(e) => setInstitution({ ...institution, shop_name_ar: e.target.value })} />
            <AppInput label="اسم المؤسسة (إنجليزي)" value={institution.shop_name_en} onChange={(e) => setInstitution({ ...institution, shop_name_en: e.target.value })} />
            <AppInput label="العنوان (عربي)" value={institution.address_ar} onChange={(e) => setInstitution({ ...institution, address_ar: e.target.value })} />
            <AppInput label="العنوان (إنجليزي)" value={institution.address_en} onChange={(e) => setInstitution({ ...institution, address_en: e.target.value })} />
            <AppInput label="الهاتف" value={institution.phone} onChange={(e) => setInstitution({ ...institution, phone: e.target.value })} />
            <AppInput type="email" label="البريد الإلكتروني" value={institution.email} onChange={(e) => setInstitution({ ...institution, email: e.target.value })} />
            <AppInput label="السجل التجاري" value={institution.commercial_register} onChange={(e) => setInstitution({ ...institution, commercial_register: e.target.value })} />
            <AppInput label="الرقم الضريبي" value={institution.tax_number} onChange={(e) => setInstitution({ ...institution, tax_number: e.target.value })} />
          </div>
          <div className="settings-actions">
            <AppButton onClick={handleSave} disabled={saving}>
              {saving ? <><AppSpinner className="settings-spinner" />جاري الحفظ...</> : 'حفظ الإعدادات'}
            </AppButton>
          </div>
        </AppCard>
      )}
      {activeTab === 'fiscal' && (
        <AppCard className="settings-card">
          <div className="settings-form-grid settings-form-grid--3">
            <label className="app-input-wrapper">
              <span className="app-input-label">نوع الفترة المحاسبية</span>
              <select className="app-input" value={institution.period_type} onChange={(e) => setInstitution({ ...institution, period_type: e.target.value })}>
                <option value="monthly">شهري</option>
                <option value="quarterly">ربع سنوي</option>
                <option value="semi_annually">نصف سنوي</option>
                <option value="annually">سنوي</option>
              </select>
            </label>
            <label className="app-input-wrapper">
              <span className="app-input-label">نوع فترة المحاسبة</span>
              <select className="app-input" value={institution.accounting_period_type} onChange={(e) => setInstitution({ ...institution, accounting_period_type: e.target.value })}>
                <option value="monthly">شهري</option>
                <option value="quarterly">ربع سنوي</option>
                <option value="semi_annually">نصف سنوي</option>
                <option value="annually">سنوي</option>
              </select>
            </label>
            <label className="app-input-wrapper">
              <span className="app-input-label">شهر بداية السنة المالية</span>
              <select className="app-input" value={institution.fiscal_year_start_month} onChange={(e) => setInstitution({ ...institution, fiscal_year_start_month: e.target.value })}>
                {[...Array(12)].map((_, i) => (
                  <option key={i + 1} value={i + 1}>{new Date(0, i).toLocaleString('ar', { month: 'long' })}</option>
                ))}
              </select>
            </label>
          </div>
          <div className="settings-switches">
            <label className="settings-switch">
              <input type="checkbox" checked={!!institution.allow_open_periods} onChange={(e) => setInstitution({ ...institution, allow_open_periods: e.target.checked ? 1 : 0 })} />
              <span>السماح بالفترات المفتوحة</span>
            </label>
            <label className="settings-switch">
              <input type="checkbox" checked={!!institution.require_period_closure} onChange={(e) => setInstitution({ ...institution, require_period_closure: e.target.checked ? 1 : 0 })} />
              <span>إلزام إغلاق الفترات</span>
            </label>
          </div>
          <div className="settings-actions">
            <AppButton onClick={handleSave} disabled={saving}>
              {saving ? <><AppSpinner className="settings-spinner" />جاري الحفظ...</> : 'حفظ الإعدادات'}
            </AppButton>
          </div>
        </AppCard>
      )}
      {activeTab === 'theme' && <ThemeSettingsPage />}
    </div>
  );
}








