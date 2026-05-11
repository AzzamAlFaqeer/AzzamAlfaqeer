import { useState, useEffect } from 'react';
import api from '../services/api';
import { Alert, DataTable, Modal, TextInput, TextAreaInput, SelectInput, NumberInput, PageLoader, AppSpinner } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
export default function PaymentsPage() {
  const [activeTab, setActiveTab] = useState('receipts');
  const [receipts, setReceipts] = useState([]);
  const [payments, setPayments] = useState([]);
  const [accounts, setAccounts] = useState([]);
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [showReverse, setShowReverse] = useState(false);
  const [reverseTarget, setReverseTarget] = useState(null);
  const [reverseReason, setReverseReason] = useState('');
  const [saving, setSaving] = useState(false);

  const paymentForm = useForm(
    { account_id: '', amount: '', date: new Date().toISOString().split('T')[0], payment_method: 'cash', person_name: '', reference_number: '', notes: '' },
    {
      account_id: [validators.required('الحساب')],
      amount: [validators.required('المبلغ'), validators.positive('المبلغ')],
      date: [validators.required('التاريخ'), validators.date()],
    }
  );

  useEffect(() => {
    const load = async () => {
      try {
        const res = await api.get('?action=payments');
        setReceipts(res.data.data?.receipts || []);
        setPayments(res.data.data?.payments || []);
        setAccounts(res.data.data?.accounts || []);
      } catch (e) {
        setAlert({ type: 'error', message: e.userMessage || 'فشل تحميل البيانات' });
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!paymentForm.validateAll()) return;
    setSaving(true);
    try {
      const action = activeTab === 'receipts' ? 'add_receipt' : 'add_payment';
      await api.post('?action=payments', { ...paymentForm.values, action });
      setAlert({ type: 'success', message: activeTab === 'receipts' ? 'تم إنشاء سند القبض' : 'تم إنشاء سند الصرف' });
      setShowForm(false);
      paymentForm.reset();
      const res = await api.get('?action=payments');
      setReceipts(res.data.data?.receipts || []);
      setPayments(res.data.data?.payments || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل الحفظ' });
    } finally {
      setSaving(false);
    }
  };

  const handleReverse = async () => {
    if (!reverseTarget || !reverseReason) return;
    try {
      const action = activeTab === 'receipts' ? 'reverse_receipt' : 'reverse_payment';
      await api.post('?action=payments', { action, voucher_id: reverseTarget, reason: reverseReason });
      setAlert({ type: 'success', message: 'تم عكس السند' });
      setShowReverse(false);
      setReverseTarget(null);
      setReverseReason('');
      const res = await api.get('?action=payments');
      setReceipts(res.data.data?.receipts || []);
      setPayments(res.data.data?.payments || []);
    } catch (e) {
      setAlert({ type: 'error', message: e.userMessage || e.response?.data?.error || 'فشل العكس' });
    }
  };

  const receiptColumns = [
    { key: 'receipt_number', label: 'رقم السند' },
    { key: 'receipt_date', label: 'التاريخ' },
    { key: 'account_name', label: 'الحساب' },
    { key: 'amount', label: 'المبلغ', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'payment_method', label: 'الطريقة', render: (v) => v === 'cash' ? 'نقداً' : 'شبكة' },
    { key: 'received_from_name', label: 'مستلم من' },
    { key: 'is_void', label: 'الحالة', render: (v) => v ? <AppBadge tone="danger">ملغي</AppBadge> : <AppBadge tone="success">نشط</AppBadge> },
    { key: 'actions', label: 'إجراءات', render: (_, row) => !row.is_void && (
      <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => { setReverseTarget(row.id); setShowReverse(true); }}>عكس</AppButton>
    ) },
  ];

  const paymentColumns = [
    { key: 'voucher_number', label: 'رقم السند' },
    { key: 'payment_date', label: 'التاريخ' },
    { key: 'account_name', label: 'الحساب' },
    { key: 'amount', label: 'المبلغ', render: (v) => `${Number(v).toFixed(2)} ر.س` },
    { key: 'payment_method', label: 'الطريقة', render: (v) => v === 'cash' ? 'نقداً' : 'شبكة' },
    { key: 'paid_to_name', label: 'مدفوع إلى' },
    { key: 'is_void', label: 'الحالة', render: (v) => v ? <AppBadge tone="danger">ملغي</AppBadge> : <AppBadge tone="success">نشط</AppBadge> },
    { key: 'actions', label: 'إجراءات', render: (_, row) => !row.is_void && (
      <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => { setReverseTarget(row.id); setShowReverse(true); }}>عكس</AppButton>
    ) },
  ];

  if (loading) return <PageLoader />;

  return (
    <div className="page-container">
      <div className="page-header page-header-row">
        <h1 className="page-title">القبض والصرف</h1>
        <AppButton type="button" onClick={() => setShowForm(true)}><i className="fas fa-plus settings-spinner"></i>سند جديد</AppButton>
      </div>
      {alert && <Alert type={alert.type} message={alert.message} onClose={() => setAlert(null)} />}
      <div className="settings-tabs">
        <AppButton variant={activeTab === 'receipts' ? 'primary' : 'ghost'} className="settings-tab" onClick={() => setActiveTab('receipts')}>
          سندات القبض
        </AppButton>
        <AppButton variant={activeTab === 'payments' ? 'primary' : 'ghost'} className="settings-tab" onClick={() => setActiveTab('payments')}>
          سندات الصرف
        </AppButton>
      </div>
      {activeTab === 'receipts' ? (
        <DataTable columns={receiptColumns} data={receipts} searchPlaceholder="بحث في سندات القبض..." />
      ) : (
        <DataTable columns={paymentColumns} data={payments} searchPlaceholder="بحث في سندات الصرف..." />
      )}
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title={activeTab === 'receipts' ? 'سند قبض جديد' : 'سند صرف جديد'}>
        <form onSubmit={handleSubmit}>
          <SelectInput
            label="الحساب"
            value={paymentForm.values.account_id}
            onChange={(e) => paymentForm.setValue('account_id', e.target.value)}
            error={paymentForm.touched.account_id && paymentForm.errors.account_id}
            options={accounts.map((a) => ({ value: a.id, label: `${a.account_name} (${a.account_code})` }))}
          />
          <NumberInput label="المبلغ" step="0.01" value={paymentForm.values.amount} onChange={(e) => paymentForm.setValue('amount', e.target.value)} error={paymentForm.touched.amount && paymentForm.errors.amount} />
          <TextInput label="التاريخ" type="date" value={paymentForm.values.date} onChange={(e) => paymentForm.setValue('date', e.target.value)} error={paymentForm.touched.date && paymentForm.errors.date} />
          <SelectInput
            label="طريقة الدفع"
            value={paymentForm.values.payment_method}
            onChange={(e) => paymentForm.setValue('payment_method', e.target.value)}
            options={[{ value: 'cash', label: 'نقداً' }, { value: 'network', label: 'شبكة' }]}
          />
          <TextInput label={activeTab === 'receipts' ? 'مستلم من' : 'مدفوع إلى'} value={paymentForm.values.person_name} onChange={(e) => paymentForm.setValue('person_name', e.target.value)} />
          <TextInput label="رقم المرجع" value={paymentForm.values.reference_number} onChange={(e) => paymentForm.setValue('reference_number', e.target.value)} />
          <TextAreaInput label="ملاحظات" value={paymentForm.values.notes} onChange={(e) => paymentForm.setValue('notes', e.target.value)} rows={2} />
          <div className="form-actions-end">
            <AppButton type="button" variant="secondary" onClick={() => setShowForm(false)}>إلغاء</AppButton>
            <AppButton type="submit" disabled={saving}>
              {saving ? <><AppSpinner className="settings-spinner" /> جاري الحفظ...</> : 'حفظ'}
            </AppButton>
          </div>
        </form>
      </Modal>
      <Modal isOpen={showReverse} onClose={() => setShowReverse(false)} title="عكس السند">
        <TextAreaInput label="سبب العكس" value={reverseReason} onChange={(e) => setReverseReason(e.target.value)} rows={3} />
        <div className="form-actions-end">
          <AppButton type="button" variant="secondary" onClick={() => setShowReverse(false)}>إلغاء</AppButton>
          <AppButton type="button" onClick={handleReverse} disabled={!reverseReason}>تأكيد العكس</AppButton>
        </div>
      </Modal>
    </div>
  );
}





