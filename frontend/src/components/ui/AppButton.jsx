export default function AppButton({
  children,
  variant = 'primary',
  className = '',
  as: Tag = 'button',
  type,
  ...props
}) {
  const buttonType = Tag === 'button' ? type || 'button' : undefined;
  return (
    <Tag
      className={`app-btn app-btn--${variant} ${className}`.trim()}
      type={buttonType}
      {...props}
    >
      {children}
    </Tag>
  );
}
