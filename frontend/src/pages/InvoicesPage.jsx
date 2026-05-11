import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { getInvoices } from '../services/api';
import { DataTable, SearchBar, Pagination, AlertContainer } from '../components';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import './CommonPage.css';

function formatCurrency(n) {
  return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' ر.س';
}

export default function InvoicesPage() {
  const [invoices, setInvoices] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [page, setPage] = useState(1);
  const [totalRecords, setTotalRecords] = useState(0);
  const [alerts, setAlerts] = useState([]);

  useEffect(() => {
    const fetch = async () => {
      setLoading(true);
      try {
        const { data } = await getInvoices({ search, status, page });
        if (data.success) {
          setInvoices(data.data);
          setTotalRecords(data.meta?.total || 0);
        }
      } catch (err) {
        setAlerts(prev => [...prev, { type: 'danger', message: err.userMessage || 'فشل في تحميل الفواتير' }]);
      } finally {
        setLoading(false);
      }
    };
    fetch();
  }, [search, status, page]);

  const columns = [
    { key: 'invoice_number', label: 'رقم الفاتورة', sortable: true },
    {
      key: 'customer_name', label: 'العميل',
      render: (row) => row.customer_name || 'عميل غير محدد',
    },
    {
      key: 'invoice_date', label: 'التاريخ', sortable: true,
      render: (row) => row.invoice_date ? new Date(row.invoice_date).toLocaleDateString('ar') : '-',
    },
    { key: 'total_amount', label: 'الإجمالي', sortable: true, render: (row) => formatCurrency(row.total_amount) },
    {
      key: 'paid', label: 'المدفوع',
      render: (row) => formatCurrency(Number(row.cash_paid || 0) + Number(row.network_paid || 0)),
    },
    {
      key: 'remaining_credit', label: 'المتبقي',
      render: (row) => (
        Number(row.remaining_credit) > 0
          ? <AppBadge tone="danger">{formatCurrency(row.remaining_credit)}</AppBadge>
          : <AppBadge tone="success">{formatCurrency(row.remaining_credit)}</AppBadge>
      ),
    },
    {
      key: 'status', label: 'الحالة',
      render: (row) => {
        const map = { paid: ['مدفوعة', 'success'], partial: ['جزئية', 'warning'], unpaid: ['آجلة', 'danger'] };
        const [label, tone] = map[row.status] || [row.status, 'default'];
        return <AppBadge tone={tone}>{label}</AppBadge>;
      },
    },
  ];

  const actions = (row) => (
    <div className="actions-group">
      <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => window.open(`/car_detailing_system/modules/invoices/print.php?id=${row.id}`, '_blank')}>
        <i className="fas fa-print"></i> طباعة
      </AppButton>
    </div>
  );

  const dismissAlert = (i) => setAlerts(prev => prev.filter((_, idx) => idx !== i));

  return (
    <div className="container-fluid common-page">
      <AlertContainer alerts={alerts} onDismiss={dismissAlert} />
      <AppCard className="page-card">
        <SearchBar value={search} onChange={setSearch} placeholder="بحث برقم الفاتورة أو اسم العميل" />
        <div className="filter-row">
          <label className="filter-label">الحالة:</label>
          <select className="app-input input-month-max" value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}>
            <option value="">الكل</option>
            <option value="paid">مدفوعة</option>
            <option value="partial">جزئية</option>
            <option value="unpaid">آجلة</option>
          </select>
          <Link to="/pos" className="filter-row-push-end">
            <AppButton variant="secondary"><i className="fas fa-cash-register"></i> نقطة البيع</AppButton>
          </Link>
        </div>
      </AppCard>
      <AppCard className="page-card">
        <div className="card-header-row">
          <h3>الفواتير ({totalRecords})</h3>
          <AppButton disabled title="قريباً">
            <i className="fas fa-plus"></i> إضافة فاتورة
          </AppButton>
        </div>
        <DataTable columns={columns} data={invoices} loading={loading} emptyMessage="لا توجد فواتير" actions={actions} />
        <Pagination currentPage={page} totalPages={Math.ceil(totalRecords / 15)} onPageChange={setPage} />
      </AppCard>
    </div>
  );
}

