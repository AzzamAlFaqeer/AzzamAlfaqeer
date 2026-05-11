import AppSpinner from './AppSpinner';

export default function PageLoader({ message = 'جاري التحميل...' }) {
  return (
    <div className="loading-screen" role="status" aria-live="polite">
      <AppSpinner size="md" className="settings-spinner" />
      <span>{message}</span>
    </div>
  );
}
