import { Link } from 'react-router-dom';
import AppButton from '../ui/AppButton';

const NAV_LINKS = [
  { href: '#home', label: 'الرئيسية' },
  { href: '#features', label: 'المميزات' },
  { href: '#pricing', label: 'الأسعار' },
  { href: '#contact', label: 'تواصل معنا' },
];

export default function Navbar() {
  return (
    <header className="marketing-nav app-card" id="home">
      <div className="marketing-brand">نظام إدارة محاسبي</div>
      <nav>
        <ul className="marketing-nav-links">
          {NAV_LINKS.map((link) => (
            <li key={link.label}>
              <a href={link.href}>{link.label}</a>
            </li>
          ))}
        </ul>
      </nav>
      <div className="marketing-nav-actions">
        <AppButton as={Link} to="/login" variant="ghost">تسجيل الدخول</AppButton>
        <AppButton as={Link} to="/customers">ابدأ الآن</AppButton>
      </div>
    </header>
  );
}
