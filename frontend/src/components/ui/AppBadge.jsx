export default function AppBadge({ children, tone = 'default', className = '' }) {
  return <span className={`app-badge app-badge--${tone} ${className}`.trim()}>{children}</span>;
}
