export default function Footer() {
  const year = new Date().getFullYear();
  return (
    <footer className="app-footer">
      <div>
        <strong>Car Detailing System</strong>
        <span className="footer-separator">•</span>
        <span>واجهة حديثة لإدارة العمليات اليومية والمحاسبة</span>
      </div>
      <small>&copy; {year} جميع الحقوق محفوظة</small>
    </footer>
  );
}
