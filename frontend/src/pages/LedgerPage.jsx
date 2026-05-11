import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppInput from '../components/ui/AppInput';
export default function LedgerPage() {
  const [accounts, setAccounts] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [selectedAccount, setSelectedAccount] = useState('');
  const [dateFrom, setDateFrom] = useState(new Date().toISOString().slice(0, 7) + '-01');
  const [dateTo, setDateTo] = useState(new Date().toISOString().split('T')[0]);
  const [entries, setEntries] = useState([]);
  const [balance, setBalance] = useState(0);

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=report&type=ledger_accounts');
        setAccounts(res.data.data || []);
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const fetchEntries = async () => {
    if (!selectedAccount) return;
    try {
      const res = await api.get(`?action=report&type=ledger&account_id=${selectedAccount}&date_from=${dateFrom}&date_to=${dateTo}`);
      setEntries(res.data.data?.entries || []);
      setBalance(res.data.data?.balance || 0);
    } catch {
      setAlert({ type: 'error', message: 'فشل تحميل البيانات' });
    }
  };

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header">
        <h1 className="page-title">دفتر الأستاذ</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard className="mb-3">
        <div className="settings-form-grid settings-form-grid--3">
            <label className="app-input-wrapper">
              <span className="app-input-label">الحساب</span>
              <select className="app-input" value={selectedAccount} onChange={(e) => setSelectedAccount(e.target.value)}>
                <option value="">اختر الحساب...</option>
                {accounts.map((a) => <option key={a.id} value={a.id}>{a.account_name} ({a.account_code})</option>)}
              </select>
            </label>
            <AppInput type="date" label="من تاريخ" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
            <AppInput type="date" label="إلى تاريخ" value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
        </div>
        <div className="settings-actions">
          <AppButton onClick={fetchEntries}>عرض</AppButton>
        </div>
      </AppCard>
      {entries.length > 0 && (
        <AppCard >
          <div className="card-header-row"><h3>الرصيد: <span className="fw-bold">{Number(balance).toFixed(2)} ر.س</span></h3></div>
          <div className="app-card__body">
            <table className="table table-bordered table-sm">
              <thead><tr><th>التاريخ</th><th>رقم القيد</th><th>البيان</th><th>مدين</th><th>دائن</th><th>الرصيد</th></tr></thead>
              <tbody>
                {entries.map((e) => (
                  <tr key={e.id}><td>{e.entry_date}</td><td>{e.entry_number}</td><td>{e.description}</td><td>{Number(e.debit).toFixed(2)}</td><td>{Number(e.credit).toFixed(2)}</td><td>{Number(e.balance).toFixed(2)}</td></tr>
                ))}
              </tbody>
            </table>
          </div>
        </AppCard>
      )}
    </div>
  );
}








