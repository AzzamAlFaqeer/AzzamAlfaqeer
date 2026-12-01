import axios from 'axios';

const API = '/car_detailing_system/api';

const api = axios.create({
  baseURL: API,
  withCredentials: true,
  headers: { 'Content-Type': 'application/json' },
  timeout: 15000,
});

let csrfToken = '';
export const setCsrfToken = (token) => {
  csrfToken = token || '';
};

api.interceptors.request.use((config) => {
  if (csrfToken && config.method && config.method.toLowerCase() !== 'get') {
    config.headers['X-CSRF-Token'] = csrfToken;
  }
  return config;
});

api.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.code === 'ECONNABORTED' || err.message === 'Network Error') {
      err.userMessage = 'انقطع الاتصال بالخادم، يرجى التحقق من الإنترنت';
    } else if (err.response?.status === 401) {
      window.location.href = '/car_detailing_system/login.php';
    } else if (err.response?.status === 403) {
      err.userMessage = 'ليس لديك صلاحية للوصول';
    } else if (err.response?.status === 404) {
      err.userMessage = 'الصفحة المطلوبة غير موجودة';
    } else if (err.response?.status >= 500) {
      err.userMessage = 'حدث خطأ في الخادم، يرجى المحاولة لاحقاً';
    } else if (err.response?.data?.error) {
      err.userMessage = err.response.data.error;
    }
    return Promise.reject(err);
  }
);

export const getAuthStatus = () => api.get('?action=auth_status');
export const getDashboardData = () => api.get('?action=dashboard');
export const getSidebarConfig = () => api.get('?action=sidebar');

export const getCustomers = (params = {}) =>
  api.get('?action=customers', { params });

export const createCustomer = (data) =>
  api.post('?action=customers', data);

export const updateCustomer = (id, data) =>
  api.post(`?action=customers&id=${id}`, data);

export const deleteCustomer = (id) =>
  api.post(`?action=customers&action_type=delete&id=${id}`);

export const getCustomer = (id) =>
  api.get(`?action=customer_detail&id=${id}`);

export const addCustomerCar = (data) =>
  api.post('?action=customer_car', data);

export const getInvoices = (params = {}) =>
  api.get('?action=invoices', { params });

export const getInvoice = (id) =>
  api.get(`?action=invoice_detail&id=${id}`);

export const createInvoice = (data) =>
  api.post('?action=invoices', data);

export const updateInvoice = (id, data) =>
  api.post(`?action=invoices&id=${id}`, data);

export const deleteInvoice = (id) =>
  api.post(`?action=invoices&action_type=delete&id=${id}`);

export const getProducts = (params = {}) =>
  api.get('?action=products', { params });

export const createProduct = (data) =>
  api.post('?action=products', data);

export const updateProduct = (id, data) =>
  api.post(`?action=products&id=${id}`, data);

export const deleteProduct = (id) =>
  api.post(`?action=products&action_type=delete&id=${id}`);

export const getServices = (params = {}) =>
  api.get('?action=services', { params });

export const createService = (data) =>
  api.post('?action=services', data);

export const updateService = (id, data) =>
  api.post(`?action=services&id=${id}`, data);

export const deleteService = (id) =>
  api.post(`?action=services&action_type=delete&id=${id}`);

export const getEmployees = (params = {}) =>
  api.get('?action=employees', { params });

export const createEmployee = (data) =>
  api.post('?action=employees', data);

export const updateEmployee = (id, data) =>
  api.post(`?action=employees&id=${id}`, data);

export const deleteEmployee = (id) =>
  api.post(`?action=employees&action_type=delete&id=${id}`);

export const getSuppliers = (params = {}) =>
  api.get('?action=suppliers', { params });

export const createSupplier = (data) =>
  api.post('?action=suppliers', data);

export const updateSupplier = (id, data) =>
  api.post(`?action=suppliers&id=${id}`, data);

export const deleteSupplier = (id) =>
  api.post(`?action=suppliers&action_type=delete&id=${id}`);

export const getExpenses = (params = {}) =>
  api.get('?action=expenses', { params });

export const createExpense = (data) =>
  api.post('?action=expenses', data);

export const updateExpense = (id, data) =>
  api.post(`?action=expenses&id=${id}`, data);

export const deleteExpense = (id) =>
  api.post(`?action=expenses&action_type=delete&id=${id}`);

export const getPurchases = (params = {}) =>
  api.get('?action=purchases', { params });

export const createPurchase = (data) =>
  api.post('?action=purchases', data);

export const updatePurchase = (id, data) =>
  api.post(`?action=purchases&id=${id}`, data);

export const deletePurchase = (id) =>
  api.post(`?action=purchases&action_type=delete&id=${id}`);

export const getReports = (type, params = {}) =>
  api.get(`?action=report&type=${type}`, { params });

export const getSettings = (type) =>
  api.get(`?action=settings&type=${type}`);

export const updateSettings = (type, data) =>
  api.post(`?action=settings&type=${type}`, data);

export default api;
