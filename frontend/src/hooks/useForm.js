import { useState, useCallback } from 'react';
import { validate, hasErrors } from '../utils/validation';

export function useForm(initialValues, validationRules = {}) {
  const [values, setValues] = useState(initialValues);
  const [errors, setErrors] = useState({});
  const [touched, setTouched] = useState({});

  const setValue = useCallback((field, value) => {
    setValues((prev) => ({ ...prev, [field]: value }));
    if (validationRules[field]) {
      setErrors((prev) => {
        const newErrors = validate(validationRules, { ...values, [field]: value });
        const cleaned = { ...prev };
        if (newErrors[field]) {
          cleaned[field] = newErrors[field];
        } else {
          delete cleaned[field];
        }
        return cleaned;
      });
    }
  }, [values, validationRules]);

  const setAllValues = useCallback((newValues) => {
    setValues(newValues);
    setErrors({});
    setTouched({});
  }, []);

  const touchField = useCallback((field) => {
    setTouched((prev) => ({ ...prev, [field]: true }));
  }, []);

  const validateAll = useCallback(() => {
    const errs = validate(validationRules, values);
    setErrors(errs);
    const allTouched = {};
    for (const key of Object.keys(validationRules)) {
      allTouched[key] = true;
    }
    setTouched(allTouched);
    return !hasErrors(errs);
  }, [values, validationRules]);

  const reset = useCallback(() => {
    setValues(initialValues);
    setErrors({});
    setTouched({});
  }, [initialValues]);

  return { values, errors, touched, setValue, setAllValues, touchField, validateAll, reset, hasErrors: hasErrors(errors) };
}
