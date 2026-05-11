import './Form.css';

let fieldIdCounter = 0;
const generateId = (prefix = 'field') => `${prefix}-${++fieldIdCounter}`;

export function FormField({ label, error, children, required, hint, id }) {
  return (
    <div className={`form-field ${error ? 'has-error' : ''}`}>
      {label && (
        <label className="form-field-label" htmlFor={id}>
          {label}
          {required && <span className="required-star">*</span>}
        </label>
      )}
      {children}
      {hint && !error && <span className="form-field-hint" id={`${id}-hint`}>{hint}</span>}
      {error && <span className="form-field-error" role="alert" id={`${id}-error`}>{error}</span>}
    </div>
  );
}

export function TextInput({ label, error, required, hint, id, ...props }) {
  const fieldId = id || generateId('input');
  return (
    <FormField label={label} error={error} required={required} hint={hint} id={fieldId}>
      <input
        className={`form-input ${error ? 'is-invalid' : ''}`}
        id={fieldId}
        required={required}
        aria-invalid={!!error}
        aria-describedby={error ? `${fieldId}-error` : hint ? `${fieldId}-hint` : undefined}
        {...props}
      />
    </FormField>
  );
}

export function TextAreaInput({ label, error, required, hint, id, rows = 3, ...props }) {
  const fieldId = id || generateId('textarea');
  return (
    <FormField label={label} error={error} required={required} hint={hint} id={fieldId}>
      <textarea
        className={`form-input form-textarea ${error ? 'is-invalid' : ''}`}
        id={fieldId}
        rows={rows}
        required={required}
        aria-invalid={!!error}
        aria-describedby={error ? `${fieldId}-error` : hint ? `${fieldId}-hint` : undefined}
        {...props}
      />
    </FormField>
  );
}

export function SelectInput({ label, error, required, hint, id, options, placeholder = 'اختر...', ...props }) {
  const fieldId = id || generateId('select');
  return (
    <FormField label={label} error={error} required={required} hint={hint} id={fieldId}>
      <select
        className={`form-input form-select ${error ? 'is-invalid' : ''}`}
        id={fieldId}
        required={required}
        aria-invalid={!!error}
        aria-describedby={error ? `${fieldId}-error` : hint ? `${fieldId}-hint` : undefined}
        {...props}
      >
        <option value="">{placeholder}</option>
        {options.map((opt) => (
          <option key={opt.value} value={opt.value}>
            {opt.label}
          </option>
        ))}
      </select>
    </FormField>
  );
}

export function NumberInput({ label, error, required, hint, id, ...props }) {
  const fieldId = id || generateId('number');
  return (
    <FormField label={label} error={error} required={required} hint={hint} id={fieldId}>
      <input
        className={`form-input ${error ? 'is-invalid' : ''}`}
        type="number"
        id={fieldId}
        required={required}
        aria-invalid={!!error}
        aria-describedby={error ? `${fieldId}-error` : hint ? `${fieldId}-hint` : undefined}
        {...props}
      />
    </FormField>
  );
}

export function CheckboxInput({ label, error, id, ...props }) {
  const fieldId = id || generateId('checkbox');
  return (
    <div className={`form-checkbox ${error ? 'has-error' : ''}`}>
      <input
        className="form-checkbox-input"
        type="checkbox"
        id={fieldId}
        aria-invalid={!!error}
        aria-describedby={error ? `${fieldId}-error` : undefined}
        {...props}
      />
      <label className="form-checkbox-label" htmlFor={fieldId}>{label}</label>
      {error && <span className="form-field-error" role="alert" id={`${fieldId}-error`}>{error}</span>}
    </div>
  );
}

export function FormActions({ children, className = '' }) {
  return (
    <div className={`form-actions ${className}`}>
      {children}
    </div>
  );
}
