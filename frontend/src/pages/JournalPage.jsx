import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppInput from '../components/ui/AppInput';
export default function JournalPage() {
  const [entries, setEntries] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [dateFrom, setDateFrom] = useState(new Date().toISOString().slice(0, 7) + '-01');
  const [dateTo, setDateTo] = useState(new Date().toISOString().split('T')[0]);

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get(`?action=report&type=journal&date_from=${dateFrom}&date_to=${dateTo}`);
        setEntries(res.data.data || []);
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, [dateFrom, dateTo]);

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header">
        <h1 className="page-title">قيود اليومية</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard className="mb-3">
        <div className="settings-form-grid">
          <AppInput type="date" label="من تاريخ" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
          <AppInput type="date" label="إلى تاريخ" value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
        </div>
      </AppCard>
      <AppCard >
        <div className="app-card__body">
          <table className="table table-bordered table-sm">
            <thead><tr><th>رقم القيد</th><th>التاريخ</th><th>الحساب</th><th>مدين</th><th>دائن</th><th>البيان</th></tr></thead>
            <tbody>
              {entries.map((e) => (
                <tr key={e.id}><td>{e.entry_number}</td><td>{e.entry_date}</td><td>{e.account_name}</td><td>{Number(e.debit).toFixed(2)}</td><td>{Number(e.credit).toFixed(2)}</td><td>{e.description}</td></tr>
              ))}
              {entries.length === 0 && <tr><td colSpan={6} className="app-empty-state">لا توجد قيود</td></tr>}
            </tbody>
          </table>
        </div>
      </AppCard>
    </div>
  );
}












