export default function AppSpinner({ size = 'sm', className = '' }) {
  return (
    <span
      className={`app-spinner app-spinner--${size} ${className}`.trim()}
      aria-hidden="true"
    />
  );
}

