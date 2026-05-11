import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { getDashboardData } from '../services/api';
import Skeleton from '../components/Skeleton';
import AppButton from '../components/ui/AppButton';
import AppBadge from '../components/ui/AppBadge';
import AppCard from '../components/ui/AppCard';
import Navbar from '../components/layout/Navbar';
import MarketingFooter from '../components/layout/Footer';

function formatCurrency(amount) {
  return (
    Number(amount || 0).toLocaleString('en-US', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }) + ' ر.س'
  );
}

function getStatusTone(status) {
  const map = {
    paid: ['مدفوعة', 'success'],
    partial: ['معلقة', 'warning'],
    unpaid: ['متأخرة', 'danger'],
  };
  return map[status] || ['غير محدد', 'default'];
}

function DashboardSkeleton() {
  return (
    <div className="dashboard-home">
      <Skeleton count={10} height="1.4rem" />
    </div>
  );
}

export default function DashboardPage() {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    const fetchData = async () => {
      try {
        const { data: res } = await getDashboardData();
        if (res.success) {
          setData(res.data);
        } else {
          setError(res.error || 'فشل في تحميل البيانات');
        }
      } catch (err) {
        setError(err.userMessage || 'تعذر تحميل بيانات لوحة التحكم');
      } finally {
        setLoading(false);
      }
    };
    fetchData();
  }, []);

  if (loading) return <DashboardSkeleton />;
  if (error) {
    return (
      <div className="dashboard-home app-page">
        <AppCard className="error-boundary-box">
          <p className="app-text-danger">{error}</p>
        </AppCard>
      </div>
    );
  }
  if (!data) return null;

  const stats = [
    { title: 'إجمالي المبيعات', value: formatCurrency(data.currentMonthStats?.revenue), tone: 'primary' },
    { title: 'الفواتير المدفوعة', value: `${(data.recentInvoices || []).filter((x) => x.status === 'paid').length} فاتورة`, tone: 'success' },
    { title: 'العملاء', value: `${Number(data.customersCount?.count || 0)} عميل`, tone: 'info' },
    {
      title: 'صافي الربح',
      value: formatCurrency(
        Number(data.currentMonthStats?.revenue || 0) - Number(data.monthlyExpenses?.total || 0) - Number(data.monthlyPayroll?.total || 0)
      ),
      tone: 'warning',
    },
  ];

  return (
    <div className="dashboard-home app-page">
      <Navbar />

      <section className="home-hero app-card">
        <div>
          <h1>نظام محاسبي سحابي لإدارة أعمالك بذكاء</h1>
          <p>أدر الفواتير، العملاء، المخزون، التقارير، والمدفوعات من منصة واحدة مصممة للشركات السعودية.</p>
          <div className="hero-actions">
            <AppButton as={Link} to="/customers">ابدأ الآن</AppButton>
            <AppButton as="a" href="#features" variant="secondary">مشاهدة المميزات</AppButton>
          </div>
        </div>
      </section>

      <section className="dashboard-preview app-card" id="pricing">
        <div className="stats-grid">
          {stats.map((stat) => (
            <AppCard className={`stat-card stat-card--${stat.tone}`} key={stat.title}>
              <span>{stat.title}</span>
              <strong>{stat.value}</strong>
            </AppCard>
          ))}
        </div>

        <div className="preview-grid">
          <AppCard className="chart-card">
            <h3>نظرة مالية سريعة</h3>
            <div className="sparkline">
              {[42, 65, 57, 81, 76, 92, 88].map((h, idx) => (
                <span key={idx} className="sparkline__bar" style={{ height: `${h}%` }} />
              ))}
            </div>
          </AppCard>

          <AppCard className="mini-table-card">
            <h3>فواتير حديثة</h3>
            <table className="mini-table">
              <thead>
                <tr>
                  <th>العميل</th>
                  <th>الإجمالي</th>
                  <th>الحالة</th>
                </tr>
              </thead>
              <tbody>
                {(data.recentInvoices || []).slice(0, 5).map((invoice, idx) => {
                  const [label, tone] = getStatusTone(invoice.status);
                  return (
                    <tr key={idx}>
                      <td>{invoice.customer_name || 'عميل'}</td>
                      <td>{formatCurrency(invoice.total_amount)}</td>
                      <td><AppBadge tone={tone}>{label}</AppBadge></td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </AppCard>
        </div>
      </section>

      <section className="features-grid" id="features">
        {[
          'الفوترة الإلكترونية',
          'إدارة العملاء',
          'إدارة المخزون',
          'التقارير المالية',
          'الربط البنكي',
          'صلاحيات المستخدمين',
        ].map((feature) => (
          <AppCard key={feature} className="feature-card">
            <h3>{feature}</h3>
            <p className="app-text-muted">واجهة واضحة وأداء سريع مع تجربة مناسبة للأعمال اليومية.</p>
          </AppCard>
        ))}
      </section>

      <section className="stats-marketing app-card">
        <div><strong>+5000</strong><span>فاتورة</span></div>
        <div><strong>+300</strong><span>عميل</span></div>
        <div><strong>99%</strong><span>رضا العملاء</span></div>
        <div><strong>24/7</strong><span>دعم فني سريع</span></div>
      </section>

      <section className="cta-section app-card">
        <h2>ابدأ إدارة حساباتك بطريقة أسهل اليوم</h2>
        <AppButton as={Link} to="/reports">الانتقال إلى التقارير</AppButton>
      </section>

      <MarketingFooter />
    </div>
  );
}




