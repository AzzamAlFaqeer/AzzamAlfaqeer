import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider, useAuth } from './contexts/AuthContext';
import { ErrorBoundary, PageLoader } from './components';
import DashboardLayout from './layouts/DashboardLayout';
import LoginPage from './pages/LoginPage';
import DashboardPage from './pages/DashboardPage';
import CustomersPage from './pages/CustomersPage';
import InvoicesPage from './pages/InvoicesPage';
import ProductsPage from './pages/ProductsPage';
import ServicesPage from './pages/ServicesPage';
import EmployeesPage from './pages/EmployeesPage';
import SuppliersPage from './pages/SuppliersPage';
import ExpensesPage from './pages/ExpensesPage';
import ReportsPage from './pages/ReportsPage';
import POSPage from './pages/POSPage';
import PaymentsPage from './pages/PaymentsPage';
import FixedAssetsPage from './pages/FixedAssetsPage';
import SettingsPage from './pages/SettingsPage';
import ThemeSettingsPage from './pages/settings/ThemeSettingsPage';
import PurchasesPage from './pages/PurchasesPage';
import UsersPage from './pages/UsersPage';
import InventoryIssuesPage from './pages/InventoryIssuesPage';
import DepartmentsPage from './pages/DepartmentsPage';
import CustomerCreditPage from './pages/CustomerCreditPage';
import PayrollPage from './pages/PayrollPage';
import EmployeeAdjustmentsPage from './pages/EmployeeAdjustmentsPage';
import CustomerStatementsPage from './pages/CustomerStatementsPage';
import ExpenseTransfersPage from './pages/ExpenseTransfersPage';
import DailyRevenuePage from './pages/DailyRevenuePage';
import PayrollReportPage from './pages/PayrollReportPage';
import PnLPage from './pages/PnLPage';
import JournalPage from './pages/JournalPage';
import LedgerPage from './pages/LedgerPage';
import TrialBalancePage from './pages/TrialBalancePage';
import ChartOfAccountsPage from './pages/ChartOfAccountsPage';
import BalanceSheetPage from './pages/BalanceSheetPage';
import CashFlowPage from './pages/CashFlowPage';
import BackupPage from './pages/BackupPage';
import HelpPage from './pages/HelpPage';
import PlatformTenantsPage from './pages/PlatformTenantsPage';
import SuperAdminDashboardPage from './pages/SuperAdminDashboardPage';
import AnnualClosingPage from './pages/AnnualClosingPage';
import FinancialPeriodsPage from './pages/FinancialPeriodsPage';
import './styles/main.css';
import './styles/modern-saas.css';

function ProtectedRoute({ children }) {
  const { user, loading } = useAuth();
  if (loading) return <PageLoader />;
  if (!user) return <Navigate to="/login" replace />;
  return children;
}

function PublicRoute({ children }) {
  const { user, loading } = useAuth();
  if (loading) return <PageLoader />;
  if (user) return <Navigate to="/" replace />;
  return children;
}

function AppRoutes() {
  return (
    <Routes>
      <Route
        path="/login"
        element={
          <PublicRoute>
            <LoginPage />
          </PublicRoute>
        }
      />
      <Route
        path="/"
        element={
          <ProtectedRoute>
            <DashboardLayout />
          </ProtectedRoute>
        }
      >
        <Route index element={<DashboardPage />} />
        <Route path="customers" element={<CustomersPage />} />
        <Route path="invoices" element={<InvoicesPage />} />
        <Route path="products" element={<ProductsPage />} />
        <Route path="services" element={<ServicesPage />} />
        <Route path="employees" element={<EmployeesPage />} />
        <Route path="suppliers" element={<SuppliersPage />} />
        <Route path="expenses" element={<ExpensesPage />} />
        <Route path="reports" element={<ReportsPage />} />
        <Route path="pos" element={<POSPage />} />
        <Route path="payments" element={<PaymentsPage />} />
        <Route path="fixed-assets" element={<FixedAssetsPage />} />
        <Route path="settings" element={<SettingsPage />} />
        <Route path="settings/themes" element={<ThemeSettingsPage />} />
        <Route path="purchases" element={<PurchasesPage />} />
        <Route path="users" element={<UsersPage />} />
        <Route path="inventory-issues" element={<InventoryIssuesPage />} />
        <Route path="departments" element={<DepartmentsPage />} />
        <Route path="customer-credit" element={<CustomerCreditPage />} />
        <Route path="payroll" element={<PayrollPage />} />
        <Route path="employee-adjustments" element={<EmployeeAdjustmentsPage />} />
        <Route path="customer-statements" element={<CustomerStatementsPage />} />
        <Route path="expense-transfers" element={<ExpenseTransfersPage />} />
        <Route path="reports/daily" element={<DailyRevenuePage />} />
        <Route path="reports/pnl" element={<PnLPage />} />
        <Route path="reports/journal" element={<JournalPage />} />
        <Route path="reports/ledger" element={<LedgerPage />} />
        <Route path="reports/trial-balance" element={<TrialBalancePage />} />
        <Route path="reports/chart-of-accounts" element={<ChartOfAccountsPage />} />
        <Route path="reports/balance-sheet" element={<BalanceSheetPage />} />
        <Route path="reports/cash-flow" element={<CashFlowPage />} />
        <Route path="payroll-report" element={<PayrollReportPage />} />
        <Route path="settings/backup" element={<BackupPage />} />
        <Route path="help/guide" element={<HelpPage type="guide" />} />
        <Route path="help/developer" element={<HelpPage type="developer" />} />
        <Route path="platform/tenants" element={<PlatformTenantsPage />} />
        <Route path="super-admin" element={<SuperAdminDashboardPage />} />
        <Route path="super-admin/annual-closing" element={<AnnualClosingPage />} />
        <Route path="settings/financial-periods" element={<FinancialPeriodsPage />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}

export default function App() {
  return (
    <BrowserRouter>
      <AuthProvider>
        <ErrorBoundary>
          <AppRoutes />
        </ErrorBoundary>
      </AuthProvider>
    </BrowserRouter>
  );
}
