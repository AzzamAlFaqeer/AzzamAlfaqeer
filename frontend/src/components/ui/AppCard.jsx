export default function AppCard({ children, className = '', as: Tag = 'section', ...props }) {
  return (
    <Tag className={`app-card ${className}`.trim()} {...props}>
      {children}
    </Tag>
  );
}
