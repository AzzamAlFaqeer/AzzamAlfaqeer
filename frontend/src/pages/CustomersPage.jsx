import { useState, useEffect, useCallback } from 'react';
import { getCustomers, createCustomer, updateCustomer, deleteCustomer, addCustomerCar, getCustomer } from '../services/api';
import { DataTable, Modal, TextInput, SelectInput, TextAreaInput, FormActions, SearchBar, Pagination, AlertContainer } from '../components';
import { useForm } from '../hooks/useForm';
import { validators } from '../utils/validation';
import AppCard from '../components/ui/AppCard';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import './CustomersPage.css';

export default function CustomersPage() {
  const [customers, setCustomers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [totalRecords, setTotalRecords] = useState(0);
  const [perPage] = useState(15);
  const [alerts, setAlerts] = useState([]);
  const [modalOpen, setModalOpen] = useState(false);
  const [carModalOpen, setCarModalOpen] = useState(false);
  const [viewModalOpen, setViewModalOpen] = useState(false);
  const [editCustomer, setEditCustomer] = useState(null);
  const [viewCustomer, setViewCustomer] = useState(null);
  const [allCustomers, setAllCustomers] = useState([]);
  const [saving, setSaving] = useState(false);

  const customerForm = useForm(
    { name: '', phone: '', alt_phone: '', customer_type: 'regular', address: '', notes: '' },
    {
      name: [validators.required('اسم العميل')],
      phone: [validators.required('الجوال'), validators.phone()],
      alt_phone: [validators.phone()],
    }
  );

  const carForm = useForm(
    { customer_id: '', plate_number: '', car_name: '', car_type: '', car_model: '', car_color: '', year: '', car_notes: '' },
    {
      customer_id: [validators.required('العميل')],
      plate_number: [validators.required('رقم اللوحة')],
      car_type: [validators.required('نوع السيارة')],
    }
  );

  const fetchCustomers = useCallback(async () => {
    setLoading(true);
    try {
      const { data } = await getCustomers({ search, page });
      if (data.success) {
        setCustomers(data.data);
        setTotalRecords(data.meta?.total || 0);
      }
    } catch {
      setAlerts(prev => [...prev, { type: 'danger', message: 'فشل في تحميل البيانات' }]);
    } finally {
      setLoading(false);
    }
  }, [page, search]);

  const fetchAllCustomers = useCallback(async () => {
    try {
      const { data } = await getCustomers({ page: 1 });
      if (data.success) setAllCustomers(data.data);
    } catch { /* ignore */ }
  }, []);
  useEffect(() => {
    fetchCustomers();
    fetchAllCustomers();
  }, [fetchAllCustomers, fetchCustomers]);

  useEffect(() => {
    if (editCustomer) {
      customerForm.setAllValues({
        name: editCustomer.name || '',
        phone: editCustomer.phone || '',
        alt_phone: editCustomer.alt_phone || '',
        customer_type: editCustomer.customer_type || 'regular',
        address: editCustomer.address || '',
        notes: editCustomer.notes || '',
      });
      setModalOpen(true);
    }
  }, [customerForm, editCustomer]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!customerForm.validateAll()) return;
    setSaving(true);
    try {
      if (editCustomer) {
        await updateCustomer(editCustomer.id, customerForm.values);
        setAlerts(prev => [...prev, { type: 'success', message: 'تم تحديث العميل بنجاح' }]);
      } else {
        await createCustomer(customerForm.values);
        setAlerts(prev => [...prev, { type: 'success', message: 'تم إضافة العميل بنجاح' }]);
      }
      setModalOpen(false);
      setEditCustomer(null);
      customerForm.reset();
      fetchCustomers();
      fetchAllCustomers();
    } catch (err) {
      setAlerts(prev => [...prev, { type: 'danger', message: err.userMessage || err.response?.data?.error || 'حدث خطأ' }]);
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (id, name) => {
    if (!window.confirm(`سيتم تعطيل العميل "${name}"، هل تريد المتابعة؟`)) return;
    try {
      await deleteCustomer(id);
      setAlerts(prev => [...prev, { type: 'success', message: 'تم حذف العميل' }]);
      fetchCustomers();
    } catch {
      setAlerts(prev => [...prev, { type: 'danger', message: 'فشل في حذف العميل' }]);
    }
  };

  const handleCarSubmit = async (e) => {
    e.preventDefault();
    if (!carForm.validateAll()) return;
    setSaving(true);
    try {
      await addCustomerCar(carForm.values);
      setAlerts(prev => [...prev, { type: 'success', message: 'تم إضافة السيارة بنجاح' }]);
      setCarModalOpen(false);
      carForm.reset();
      fetchCustomers();
    } catch (err) {
      setAlerts(prev => [...prev, { type: 'danger', message: err.userMessage || err.response?.data?.error || 'حدث خطأ' }]);
    } finally {
      setSaving(false);
    }
  };

  const handleView = async (id) => {
    try {
      const { data } = await getCustomer(id);
      if (data.success) {
        setViewCustomer(data.data);
        setViewModalOpen(true);
      }
    } catch { /* ignore */ }
  };

  const openAddModal = () => {
    setEditCustomer(null);
    customerForm.reset();
    setModalOpen(true);
  };

  const totalPages = Math.ceil(totalRecords / perPage);

  const columns = [
    { key: 'id', label: '#', width: '60px' },
    {
      key: 'name', label: 'العميل', sortable: true,
      render: (row) => (
        <div>
          <strong>{row.name}</strong>
          <br />
          <small className="app-text-muted">
            {row.customer_type === 'vip' ? 'VIP' : 'عادي'}
          </small>
        </div>
      ),
    },
    { key: 'phone', label: 'الجوال', sortable: true },
    {
      key: 'cars_count', label: 'السيارات',
      render: (row) => <AppBadge>{row.cars_count || 0}</AppBadge>,
    },
    { key: 'plates', label: 'اللوحات', render: (row) => row.plates || '-' },
    {
      key: 'total_due', label: 'الذمة',
      render: (row) => (
        Number(row.total_due) > 0
          ? <AppBadge tone="danger">{Number(row.total_due || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} ر.س</AppBadge>
          : <AppBadge tone="success">{Number(row.total_due || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} ر.س</AppBadge>
      ),
    },
  ];

  const actions = (row) => (
    <div className="actions-group">
      <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => { setEditCustomer(row); }}>
        <i className="fas fa-edit"></i> تعديل
      </AppButton>
      <AppButton type="button" variant="ghost" className="btn-sm" onClick={() => handleView(row.id)}>
        <i className="fas fa-eye"></i> عرض
      </AppButton>
      <AppButton type="button" variant="secondary" className="btn-sm" onClick={() => handleDelete(row.id, row.name)}>
        <i className="fas fa-trash"></i> حذف
      </AppButton>
    </div>
  );

  const dismissAlert = (i) => setAlerts(prev => prev.filter((_, idx) => idx !== i));

  return (
    <div className="container-fluid customers-page">
      <AlertContainer alerts={alerts} onDismiss={dismissAlert} />

      <AppCard className="page-card">
        <SearchBar
          value={search}
          onChange={setSearch}
          placeholder="بحث بالاسم أو الجوال أو رقم اللوحة"
          extra={
            <AppButton variant="secondary" className="search-btn" onClick={() => setCarModalOpen(true)}>
              <i className="fas fa-car"></i> إضافة سيارة
            </AppButton>
          }
        />
      </AppCard>

      <AppCard className="page-card">
        <div className="card-header-row">
          <h3>العملاء ({totalRecords})</h3>
          <AppButton onClick={openAddModal}>
            <i className="fas fa-plus"></i> إضافة عميل
          </AppButton>
        </div>

        <DataTable
          columns={columns}
          data={customers}
          loading={loading}
          emptyMessage="لا توجد بيانات عملاء حاليًا"
          actions={actions}
        />

        <Pagination currentPage={page} totalPages={totalPages} onPageChange={setPage} />
      </AppCard>

      <Modal
        isOpen={modalOpen}
        onClose={() => { setModalOpen(false); setEditCustomer(null); }}
        title={editCustomer ? 'تعديل عميل' : 'إضافة عميل'}
        size="lg"
      >
        <form onSubmit={handleSubmit}>
          <div className="form-row">
            <TextInput
              label="اسم العميل"
              value={customerForm.values.name}
              onChange={(e) => customerForm.setValue('name', e.target.value)}
              error={customerForm.touched.name && customerForm.errors.name}
              required
            />
            <TextInput
              label="الجوال"
              value={customerForm.values.phone}
              onChange={(e) => customerForm.setValue('phone', e.target.value)}
              error={customerForm.touched.phone && customerForm.errors.phone}
              required
            />
          </div>
          <div className="form-row">
            <TextInput
              label="جوال بديل"
              value={customerForm.values.alt_phone}
              onChange={(e) => customerForm.setValue('alt_phone', e.target.value)}
              error={customerForm.touched.alt_phone && customerForm.errors.alt_phone}
            />
            <SelectInput
              label="نوع العميل"
              value={customerForm.values.customer_type}
              onChange={(e) => customerForm.setValue('customer_type', e.target.value)}
              options={[{ value: 'regular', label: 'عادي' }, { value: 'vip', label: 'VIP' }]}
            />
          </div>
          <TextAreaInput
            label="العنوان"
            value={customerForm.values.address}
            onChange={(e) => customerForm.setValue('address', e.target.value)}
            rows={2}
          />
          <TextAreaInput
            label="ملاحظات"
            value={customerForm.values.notes}
            onChange={(e) => customerForm.setValue('notes', e.target.value)}
            rows={2}
          />
          <FormActions>
            <AppButton type="button" variant="secondary" onClick={() => { setModalOpen(false); setEditCustomer(null); }}>إلغاء</AppButton>
            <AppButton type="submit" disabled={saving}>
              {saving ? <><i className="fas fa-spinner fa-spin"></i> جاري الحفظ...</> : 'حفظ'}
            </AppButton>
          </FormActions>
        </form>
      </Modal>

      <Modal isOpen={carModalOpen} onClose={() => setCarModalOpen(false)} title="إضافة سيارة" size="md">
        <form onSubmit={handleCarSubmit}>
          <SelectInput
            label="العميل"
            value={carForm.values.customer_id}
            onChange={(e) => carForm.setValue('customer_id', e.target.value)}
            error={carForm.touched.customer_id && carForm.errors.customer_id}
            options={allCustomers.map(c => ({ value: c.id, label: `${c.name} - ${c.phone}` }))}
            placeholder="اختر العميل..."
          />
          <div className="form-row">
            <TextInput
              label="رقم اللوحة"
              value={carForm.values.plate_number}
              onChange={(e) => carForm.setValue('plate_number', e.target.value)}
              error={carForm.touched.plate_number && carForm.errors.plate_number}
              required
            />
            <TextInput
              label="نوع السيارة"
              value={carForm.values.car_type}
              onChange={(e) => carForm.setValue('car_type', e.target.value)}
              error={carForm.touched.car_type && carForm.errors.car_type}
              required
            />
          </div>
          <div className="form-row">
            <TextInput label="اسم السيارة" value={carForm.values.car_name} onChange={(e) => carForm.setValue('car_name', e.target.value)} placeholder="مثال: تويوتا" />
            <TextInput label="الموديل" value={carForm.values.car_model} onChange={(e) => carForm.setValue('car_model', e.target.value)} />
          </div>
          <div className="form-row">
            <TextInput label="اللون" value={carForm.values.car_color} onChange={(e) => carForm.setValue('car_color', e.target.value)} />
            <TextInput label="السنة" value={carForm.values.year} onChange={(e) => carForm.setValue('year', e.target.value)} />
          </div>
          <TextAreaInput label="ملاحظات" value={carForm.values.car_notes} onChange={(e) => carForm.setValue('car_notes', e.target.value)} rows={2} />
          <FormActions>
            <AppButton type="button" variant="secondary" onClick={() => setCarModalOpen(false)}>إلغاء</AppButton>
            <AppButton type="submit" disabled={saving}>
              {saving ? <><i className="fas fa-spinner fa-spin"></i> جاري الحفظ...</> : 'حفظ السيارة'}
            </AppButton>
          </FormActions>
        </form>
      </Modal>

      <Modal isOpen={viewModalOpen} onClose={() => setViewModalOpen(false)} title="تفاصيل العميل" size="xl">
        {viewCustomer && (
          <div className="customer-view">
            <div className="view-section">
              <h4>بيانات العميل</h4>
              <div className="view-grid">
                <div className="view-field"><label>الاسم</label><span>{viewCustomer.name}</span></div>
                <div className="view-field"><label>الجوال</label><span>{viewCustomer.phone}</span></div>
                <div className="view-field"><label>جوال بديل</label><span>{viewCustomer.alt_phone || '-'}</span></div>
                <div className="view-field"><label>النوع</label><span>{viewCustomer.customer_type === 'vip' ? 'VIP' : 'عادي'}</span></div>
                <div className="view-field"><label>العنوان</label><span>{viewCustomer.address || '-'}</span></div>
                <div className="view-field"><label>ملاحظات</label><span>{viewCustomer.notes || '-'}</span></div>
              </div>
            </div>
            <div className="view-section">
              <h4>السيارات ({(viewCustomer.cars || []).length})</h4>
              {viewCustomer.cars?.length > 0 ? (
                <table className="view-table">
                  <thead><tr><th>رقم اللوحة</th><th>النوع</th><th>الموديل</th><th>اللون</th><th>السنة</th></tr></thead>
                  <tbody>
                    {viewCustomer.cars.map(car => (
                      <tr key={car.id}>
                        <td>{car.plate_number}</td>
                        <td>{car.car_type}</td>
                        <td>{car.car_model || '-'}</td>
                        <td>{car.car_color || '-'}</td>
                        <td>{car.year || '-'}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              ) : <p className="app-text-muted">لا توجد سيارات مسجلة</p>}
            </div>
            <div className="view-section">
              <h4>آخر الفواتير</h4>
              {viewCustomer.recent_invoices?.length > 0 ? (
                <table className="view-table">
                  <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>الإجمالي</th><th>المتبقي</th><th>الحالة</th></tr></thead>
                  <tbody>
                    {viewCustomer.recent_invoices.map(inv => (
                      <tr key={inv.invoice_number}>
                        <td>{inv.invoice_number}</td>
                        <td>{inv.invoice_date}</td>
                        <td>{Number(inv.total_amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} ر.س</td>
                        <td>{Number(inv.remaining_credit) > 0 ? <AppBadge tone="danger">{Number(inv.remaining_credit || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} ر.س</AppBadge> : Number(inv.remaining_credit || 0).toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' ر.س'}</td>
                        <td><AppBadge tone={inv.status === 'paid' ? 'success' : inv.status === 'unpaid' ? 'danger' : 'warning'}>{inv.status}</AppBadge></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              ) : <p className="app-text-muted">لا توجد فواتير</p>}
            </div>
          </div>
        )}
      </Modal>
    </div>
  );
}







