import { useState } from 'react';
import api from '../services/api';
import { Alert } from '../components/Alert';
import AppButton from '../components/ui/AppButton';
import AppCard from '../components/ui/AppCard';
import AppBadge from '../components/ui/AppBadge';
import { AppSpinner } from '../components';

export default function BackupPage() {
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(false);
  const [backups, setBackups] = useState([]);

  const handleBackup = async () => {
    setLoading(true);
    try {
      const res = await api.post('?action=backup', { action_type: 'create' });
      setAlert({ type: 'success', message: res.data.data?.message || 'تم إنشاء النسخة الاحتياطية' });
      const list = await api.get('?action=backup');
      setBackups(list.data.data || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل إنشاء النسخة' });
    } finally {
      setLoading(false);
    }
  };

  const handleRestore = async (backup) => {
    if (!confirm('هل أنت متأكد من استعادة هذا النسخة؟ سيتم استبدال البيانات الحالية.')) return;
    try {
      await api.post('?action=backup', { action_type: 'restore', id: backup.id });
      setAlert({ type: 'success', message: 'تم استعادة النسخة' });
    } catch (e) {
      setAlert({ type: 'error', message: e.response?.data?.error || 'فشل الاستعادة' });
    }
  };

  const handleDownload = async (backup) => {
    window.open(`/car_detailing_system/api/?action=backup&action_type=download&id=${backup.id}`, '_blank');
  };

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">النسخ الاحتياطي</h1>
        <AppButton type="button" onClick={handleBackup} disabled={loading}>
          {loading ? <><AppSpinner className="settings-spinner" />جاري النسخ...</> : <><i className="fas fa-database settings-spinner"></i>نسخ احتياطي الآن</>}
        </AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard title="النسخ الاحتياطية السابقة">
          <table className="table table-bordered table-sm">
            <thead><tr><th>التاريخ</th><th>الحجم</th><th>الحالة</th><th>إجراءات</th></tr></thead>
            <tbody>
              {backups.map((b) => (
                <tr key={b.id}><td>{b.created_at}</td><td>{b.size_mb} MB</td><td><AppBadge tone="success">مكتمل</AppBadge></td><td>
                  <div className="actions-group">
                    <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => handleDownload(b)}><i className="fas fa-download"></i></AppButton>
                    <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleRestore(b)}><i className="fas fa-undo"></i></AppButton>
                  </div>
                </td></tr>
              ))}
              {backups.length === 0 && <tr><td colSpan={4} className="app-empty-state">لا توجد نسخ احتياطية</td></tr>}
            </tbody>
          </table>
      </AppCard>
    </div>
  );
}





