export const validators = {
  required: (field = 'الحقل') => (v) => (!v && v !== 0 ? `${field} مطلوب` : null),
  email: () => (v) => (v && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? 'بريد إلكتروني غير صالح' : null),
  phone: () => (v) => (v && !/^[\d\s+\-()]{7,}$/.test(v) ? 'رقم هاتف غير صالح' : null),
  minLength: (n, field = 'الحقل') => (v) => (v && v.length < n ? `${field} يجب أن يكون ${n} أحرف على الأقل` : null),
  maxLength: (n, field = 'الحقل') => (v) => (v && v.length > n ? `${field} يجب أن يكون ${n} أحرف كحد أقصى` : null),
  min: (n, field = 'الحقل') => (v) => (v !== '' && v !== null && Number(v) < n ? `${field} يجب أن يكون ${n} على الأقل` : null),
  max: (n, field = 'الحقل') => (v) => (v !== '' && v !== null && Number(v) > n ? `${field} يجب أن يكون ${n} كحد أقصى` : null),
  positive: (field = 'المبلغ') => (v) => (v !== '' && v !== null && Number(v) <= 0 ? `${field} يجب أن يكون أكبر من صفر` : null),
  date: () => (v) => (v && isNaN(Date.parse(v)) ? 'تاريخ غير صالح' : null),
};

export function validate(rules, values) {
  const errors = {};
  for (const [field, fieldRules] of Object.entries(rules)) {
    const validators = Array.isArray(fieldRules) ? fieldRules : [fieldRules];
    for (const validator of validators) {
      const error = validator(values[field], values);
      if (error) {
        errors[field] = error;
        break;
      }
    }
  }
  return errors;
}

export function hasErrors(errors) {
  return Object.keys(errors).length > 0;
}
