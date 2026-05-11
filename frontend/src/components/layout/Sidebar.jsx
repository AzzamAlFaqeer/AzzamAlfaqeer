export default function Sidebar({ children, title = 'القائمة' }) {
  return (
    <aside className="app-side-panel app-card" aria-label={title}>
      <h3>{title}</h3>
      {children}
    </aside>
  );
}
