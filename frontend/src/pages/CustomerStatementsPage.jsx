import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, DataTable, PageLoader } from '../components';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import AppInput from '../components/ui/AppInput';
export default function CustomerStatementsPage() {
  const [customers, setCustomers] = useState([]);
  const [statement, setStatement] = useState(null);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [selectedCustomer, setSelectedCustomer] = useState('');
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=customers');
        setCustomers(res.data.data || []);
      } catch {
        setAlert({ type: 'error', message: 'فشل تحميل العملاء' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const fetchStatement = async () => {
    if (!selectedCustomer) return;
    try {
      const res = await api.get(`?action=customer_statement&id=${selectedCustomer}&date_from=${dateFrom}&date_to=${dateTo}`);
      setStatement(res.data.data);
    } catch {
      setAlert({ type: 'error', message: 'فشل تحميل كشف الحساب' });
    }
  };

  const invColumns = [
    { key: 'invoice_number', label: 'رقم الفاتورة' },
    { key: 'invoice_date', label: 'التاريخ' },
    { key: 'total_amount', label: 'الإجمالي', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'cash_paid', label: 'نقداً', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'network_paid', label: 'شبكة', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'remaining_credit', label: 'المتبقي', render: (v) => `${Number(v).toFixed(2)} ر.س` },
  ];

  const payColumns = [
    { key: 'payment_date', label: 'التاريخ' },
    { key: 'amount', label: 'المبلغ', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'payment_method', label: 'الطريقة', render: (v) => v === 'cash' ? 'نقداً' : 'شبكة' },
    { key: 'notes', label: 'ملاحظات' },
  ];

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header">
        <h1 className="page-title">كشوف الحساب</h1>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <AppCard className="mb-3">
          <div className="settings-form-grid settings-form-grid--3">
            <label className="app-input-wrapper">
              <span className="app-input-label">العميل</span>
              <select className="app-input" value={selectedCustomer} onChange={(e) => setSelectedCustomer(e.target.value)}>
                <option value="">اختر العميل...</option>
                {customers.map((c) => <option key={c.id} value={c.id}>{c.name} - {c.phone}</option>)}
              </select>
            </label>
            <AppInput type="date" label="من تاريخ" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
            <AppInput type="date" label="إلى تاريخ" value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
          </div>
          <div className="settings-actions">
            <AppButton type="button" onClick={fetchStatement}><i className="fas fa-search settings-spinner"></i>عرض</AppButton>
          </div>
      </AppCard>
      {statement && (
        <>
          <AppCard title="بيانات العميل" className="mb-3">
              <div className="row">
                <div className="col-md-4"><strong>الاسم:</strong> {statement.customer?.name}</div>
                <div className="col-md-4"><strong>الهاتف:</strong> {statement.customer?.phone}</div>
                <div className="col-md-4"><strong>إجمالي الذمة:</strong> <AppBadge tone="danger">{Number(statement.customer?.total_due || 0).toFixed(2)} ر.س</AppBadge></div>
              </div>
          </AppCard>
          <AppCard title="الفواتير" className="mb-3">
              <DataTable columns={invColumns} data={statement.invoices || []} />
          </AppCard>
          <AppCard title="المدفوعات">
              <DataTable columns={payColumns} data={statement.payments || []} />
          </AppCard>
        </>
      )}
    </div>
  );
}







