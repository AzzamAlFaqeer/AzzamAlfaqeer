import { useState, useEffect, useCallback } from 'react';
import { getExpenses, createExpense, updateExpense, deleteExpense } from '../services/api';
import { DataTable, Modal, TextInput, TextAreaInput, FormActions, SelectInput, SearchBar, Pagination, AlertContainer, NumberInput } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import './CommonPage.css';

function formatCurrency(n) {
  return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' ر.س';
}

export default function ExpensesPage() {
  const [expenses, setExpenses] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');
  const [page, setPage] = useState(1);
  const [totalRecords, setTotalRecords] = useState(0);
  const [alerts, setAlerts] = useState([]);
  const [modalOpen, setModalOpen] = useState(false);
  const [editItem, setEditItem] = useState(null);
  const [saving, setSaving] = useState(false);

  const expenseForm = useForm(
    { category: '', description: '', amount: '', expense_date: new Date().toISOString().split('T')[0], notes: '' },
    {
      category: [validators.required('التصنيف')],
      amount: [validators.required('المبلغ'), validators.positive('المبلغ')],
      description: [validators.required('الوصف')],
      expense_date: [validators.required('التاريخ'), validators.date()],
    }
  );

  const categories = [
    { value: 'rent', label: 'إيجار' },
    { value: 'utilities', label: 'فواتير' },
    { value: 'supplies', label: 'مستلزمات' },
    { value: 'maintenance', label: 'صيانة' },
    { value: 'transport', label: 'نقل' },
    { value: 'marketing', label: 'تسويق' },
    { value: 'other', label: 'أخرى' },
  ];

  const fetchData = useCallback(async () => {
    setLoading(true);
    try {
      const { data } = await getExpenses({ search, date_from: dateFrom, date_to: dateTo, page });
      if (data.success) { setExpenses(data.data); setTotalRecords(data.meta?.total || 0); }
    } catch { setAlerts(prev => [...prev, { type: 'danger', message: 'فشل في تحميل البيانات' }]); }
    finally { setLoading(false); }
  }, [dateFrom, dateTo, page, search]);
  useEffect(() => { fetchData(); }, [fetchData]);
  useEffect(() => {
    if (editItem) {
      expenseForm.setAllValues({ category: editItem.category || '', description: editItem.description || '', amount: editItem.amount || '', expense_date: editItem.expense_date?.split('T')[0] || new Date().toISOString().split('T')[0], notes: editItem.notes || '' });
      setModalOpen(true);
    }
  }, [editItem, expenseForm]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!expenseForm.validateAll()) return;
    setSaving(true);
    try {
      if (editItem) { await updateExpense(editItem.id, expenseForm.values); setAlerts(prev => [...prev, { type: 'success', message: 'تم تحديث المصروف' }]); }
      else { await createExpense(expenseForm.values); setAlerts(prev => [...prev, { type: 'success', message: 'تم إضافة المصروف' }]); }
      setModalOpen(false); setEditItem(null);
      expenseForm.reset();
      fetchData();
    } catch (err) { setAlerts(prev => [...prev, { type: 'danger', message: err.userMessage || err.response?.data?.error || 'حدث خطأ' }]); }
    finally { setSaving(false); }
  };

  const handleDelete = async (id) => {
    if (!window.confirm('حذف هذا المصروف؟')) return;
    try { await deleteExpense(id); setAlerts(prev => [...prev, { type: 'success', message: 'تم حذف المصروف' }]); fetchData(); }
    catch { setAlerts(prev => [...prev, { type: 'danger', message: 'فشل في الحذف' }]); }
  };

  const columns = [
    { key: 'expense_date', label: 'التاريخ', sortable: true, render: (r) => r.expense_date?.split('T')[0] || '-' },
    { key: 'category', label: 'التصنيف' },
    { key: 'description', label: 'الوصف', sortable: true },
    { key: 'amount', label: 'المبلغ', render: (r) => formatCurrency(r.amount) },
    { key: 'notes', label: 'ملاحظات' },
  ];

  const actions = (row) => (
    <div className="actions-group">
      <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => setEditItem(row)}><i className="fas fa-edit"></i> تعديل</AppButton>
      <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleDelete(row.id)}><i className="fas fa-trash"></i> حذف</AppButton>
    </div>
  );

  return (
    <div className="container-fluid common-page">
      <AlertContainer alerts={alerts} onDismiss={(i) => setAlerts(prev => prev.filter((_, idx) => idx !== i))} />
      <AppCard className="page-card">
        <SearchBar value={search} onChange={setSearch} placeholder="بحث بالوصف أو التصنيف" />
        <div className="filter-row filter-row--wrap">
          <label className="filter-label">من:</label>
          <input type="date" className="app-input input-month-max" value={dateFrom} onChange={(e) => { setDateFrom(e.target.value); setPage(1); }} />
          <label className="filter-label">إلى:</label>
          <input type="date" className="app-input input-month-max" value={dateTo} onChange={(e) => { setDateTo(e.target.value); setPage(1); }} />
        </div>
      </AppCard>
      <AppCard className="page-card">
        <div className="card-header-row">
          <h3>المصروفات ({totalRecords})</h3>
          <AppButton onClick={() => { setEditItem(null); expenseForm.reset(); setModalOpen(true); }}>
            <i className="fas fa-plus"></i> إضافة مصروف
          </AppButton>
        </div>
        <DataTable columns={columns} data={expenses} loading={loading} emptyMessage="لا توجد مصروفات" actions={actions} />
        <Pagination currentPage={page} totalPages={Math.ceil(totalRecords / 15)} onPageChange={setPage} />
      </AppCard>
      <Modal isOpen={modalOpen} onClose={() => { setModalOpen(false); setEditItem(null); }} title={editItem ? 'تعديل مصروف' : 'إضافة مصروف'} size="lg">
        <form onSubmit={handleSubmit}>
          <div className="form-row">
            <SelectInput label="التصنيف" value={expenseForm.values.category} onChange={(e) => expenseForm.setValue('category', e.target.value)} options={categories} error={expenseForm.touched.category && expenseForm.errors.category} />
            <NumberInput label="المبلغ" step="0.01" value={expenseForm.values.amount} onChange={(e) => expenseForm.setValue('amount', e.target.value)} error={expenseForm.touched.amount && expenseForm.errors.amount} />
          </div>
          <div className="form-row">
            <TextInput label="التاريخ" type="date" value={expenseForm.values.expense_date} onChange={(e) => expenseForm.setValue('expense_date', e.target.value)} error={expenseForm.touched.expense_date && expenseForm.errors.expense_date} />
            <TextInput label="الوصف" value={expenseForm.values.description} onChange={(e) => expenseForm.setValue('description', e.target.value)} error={expenseForm.touched.description && expenseForm.errors.description} />
          </div>
          <TextAreaInput label="ملاحظات" value={expenseForm.values.notes} onChange={(e) => expenseForm.setValue('notes', e.target.value)} rows={2} />
          <FormActions>
            <AppButton type="button" variant="secondary" onClick={() => { setModalOpen(false); setEditItem(null); }}>إلغاء</AppButton>
            <AppButton type="submit" disabled={saving}>
              {saving ? <><i className="fas fa-spinner fa-spin"></i> جاري الحفظ...</> : 'حفظ'}
            </AppButton>
          </FormActions>
        </form>
      </Modal>
    </div>
  );
}






