import AppCard from '../components/ui/AppCard';
export default function HelpPage({ type }) {
  return (
    <div className="page-container">
      <div className="page-header">
        <h1 className="page-title">{type === 'developer' ? 'معلومات المبرمج' : 'دليل النظام'}</h1>
      </div>
      <AppCard>
        <div className="app-card__body">
          {type === 'developer' ? (
            <div>
              <h5 className="mb-3">معلومات عن المبرمج</h5>
              <p className="app-text-muted">نظام إدارة محل التلميع - تم تطويره بتقنيات حديثة.</p>
              <table className="table">
                <tbody>
                  <tr><td><strong>المبرمج</strong></td><td>Azzam</td></tr>
                  <tr><td><strong>الجوال</strong></td><td dir="ltr">0561279370</td></tr>
                  <tr><td><strong>البريد الإلكتروني</strong></td><td dir="ltr">eng.azzam0@gmail.com</td></tr>
                  <tr><td><strong>التقنيات</strong></td><td>PHP 8, PostgreSQL, React, Vite</td></tr>
                  <tr><td><strong>الهيكل</strong></td><td>SPA مع واجهة برمجة تطبيقات مركزية</td></tr>
                  <tr><td><strong>التصميم</strong></td><td>Bootstrap RTL مع دعم اللغة العربية</td></tr>
                </tbody>
              </table>
            </div>
          ) : (
            <div>
              <h5 className="mb-3">دليل استخدام النظام</h5>
              <div className="accordion" id="helpAccordion">
                {[
                  { title: 'نقطة البيع', content: 'إنشاء فواتير سريعة مع إضافة الخدمات والمنتجات وتحديد طريقة الدفع (نقداً/شبكة/آجل).' },
                  { title: 'إدارة العملاء', content: 'إضافة وتعديل بيانات العملاء مع ربط السيارات وحساب الذمم.' },
                  { title: 'المخزون والمشتريات', content: 'تسجيل المشتريات، متابعة المخزون، وأوامر الصرف المخزني.' },
                  { title: 'الموظفون والرواتب', content: 'إدارة الموظفين، حساب العمولات، صرف الرواتب، والسلف والغرامات.' },
                  { title: 'التقارير', content: 'تقارير مالية شاملة: الإيرادات، الأرباح والخسائر، الميزانية العمومية، والتدفقات النقدية.' },
                ].map((item, i) => (
                  <div className="accordion-item" key={i}>
                    <h2 className="accordion-header">
                      <button className="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target={`#collapse${i}`}>{item.title}</button>
                    </h2>
                    <div id={`collapse${i}`} className="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                      <div className="accordion-body">{item.content}</div>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}
        </div>
      </AppCard>
    </div>
  );
}




