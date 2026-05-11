import './Alert.css';

export function Alert({ type = 'info', message, onClose, dismissible = true }) {
  const typeMap = {
    success: { icon: 'fa-check-circle', className: 'alert-success' },
    danger: { icon: 'fa-exclamation-circle', className: 'alert-danger' },
    warning: { icon: 'fa-exclamation-triangle', className: 'alert-warning' },
    info: { icon: 'fa-info-circle', className: 'alert-info' },
  };
  const { icon, className } = typeMap[type] || typeMap.info;

  return (
    <div className={`app-alert ${className}`} role="alert">
      <i className={`fas ${icon}`} aria-hidden="true"></i>
      <span>{message}</span>
      {dismissible && onClose && (
        <button className="alert-close" onClick={onClose} aria-label="إغلاق التنبيه">
          <i className="fas fa-times" aria-hidden="true"></i>
        </button>
      )}
    </div>
  );
}

export function AlertContainer({ alerts, onDismiss }) {
  if (!alerts || alerts.length === 0) return null;
  return (
    <div className="alert-container">
      {alerts.map((a, i) => (
        <Alert key={i} type={a.type} message={a.message} onClose={() => onDismiss(i)} />
      ))}
    </div>
  );
}
