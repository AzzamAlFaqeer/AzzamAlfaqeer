export default function AppInput({ label, id, className = '', ...props }) {
  const inputId = id || props.name;
  return (
    <label className="app-input-wrapper" htmlFor={inputId}>
      {label && <span className="app-input-label">{label}</span>}
      <input id={inputId} className={`app-input ${className}`.trim()} {...props} />
    </label>
  );
}
