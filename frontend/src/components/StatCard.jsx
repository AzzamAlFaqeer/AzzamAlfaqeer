import './StatCard.css';

export default function StatCard({ icon, label, value, trend, color = 'primary' }) {
  const colorClass = `stat-card--${color}`;
  return (
    <article className={`stat-card ${colorClass}`}>
      <div className="stat-card__icon">
        <i className={`fas ${icon}`}></i>
      </div>
      <div className="stat-card__body">
        <span>{label}</span>
        <strong>{value}</strong>
        {trend && <small className={`trend trend--${trend.type}`}>{trend.label}</small>}
      </div>
    </article>
  );
}
