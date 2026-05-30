/* eslint-disable react-hooks/set-state-in-effect */
import { useState, useEffect } from 'react';
import { useAuth } from '../contexts/AuthContext';
import '../styles/login.css';

const BASE = '/car_detailing_system';

export default function LoginPage() {
  const { login, checkAuth } = useAuth();
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [remember, setRemember] = useState(false);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const [csrfToken, setCsrfToken] = useState('');

  async function fetchCsrfToken() {
    try {
      const response = await fetch(`${BASE}/api/index.php?action=auth_status`, {
        credentials: 'include',
      });
      const data = await response.json();
      if (data.csrf_token) {
        setCsrfToken(data.csrf_token);
      }
    } catch {
      // CSRF token will be fetched during login
    }
  }

  useEffect(() => {
    fetchCsrfToken();
  }, []);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);

    if (!username.trim() || !password) {
      setError('الرجاء إدخال اسم المستخدم وكلمة المرور.');
      setLoading(false);
      return;
    }

    try {
      const formData = new FormData();
      formData.append('username', username);
      formData.append('password', password);
      formData.append('remember', remember ? 'on' : '');
      formData.append('csrf_token', csrfToken);

      const response = await fetch(`${BASE}/login.php`, {
        method: 'POST',
        body: formData,
        credentials: 'include',
        redirect: 'manual',
      });

      if (response.status === 302 || response.status === 301) {
        const location = response.headers.get('Location');
        if (location && (location.includes('index.php') || location.includes('/car_detailing_system'))) {
          await checkAuth();
          login({ username, full_name: username, role: 'user' });
          window.location.href = `${BASE}/frontend/dist/`;
          return;
        }
      }

      const text = await response.text();
      if (text.includes('alert-danger') || text.includes('غير صحيحة')) {
        setError('بيانات تسجيل الدخول غير صحيحة.');
      } else {
        await checkAuth();
        window.location.href = `${BASE}/frontend/dist/`;
      }
    } catch {
      setError('حدث خطأ أثناء تسجيل الدخول.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="login-page" dir="rtl" lang="ar">
      <div className="login-container">
        <div className="login-card">
          <div className="login-header">
            <div className="login-logo">
              <i className="fas fa-car-side"></i>
            </div>
            <h1>Car Detailing System</h1>
            <p>نظام متكامل لإدارة وتشغيل محلات خدمات السيارات</p>
          </div>

          {error && (
            <div className="alert alert-danger">
              <i className="fas fa-circle-exclamation"></i>
              <span>{error}</span>
            </div>
          )}

          <form onSubmit={handleSubmit} noValidate>
            <div className="form-group">
              <label className="form-label">اسم المستخدم</label>
              <div className="input-wrapper">
                <input
                  type="text"
                  className="app-input"
                  placeholder="أدخل اسم المستخدم"
                  value={username}
                  onChange={(e) => setUsername(e.target.value)}
                  required
                  autoFocus
                  autoComplete="username"
                />
                <i className="fas fa-user"></i>
              </div>
            </div>

            <div className="form-group">
              <label className="form-label">كلمة المرور</label>
              <div className="input-wrapper">
                <input
                  type="password"
                  className="app-input"
                  placeholder="أدخل كلمة المرور"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  required
                  autoComplete="current-password"
                />
                <i className="fas fa-lock"></i>
              </div>
            </div>

            <div className="form-check">
              <label className="checkbox-wrapper">
                <input
                  className="form-check-input"
                  type="checkbox"
                  id="rememberMe"
                  checked={remember}
                  onChange={(e) => setRemember(e.target.checked)}
                />
                <span className="checkmark"></span>
                <span className="form-check-label" htmlFor="rememberMe">تذكرني</span>
              </label>
            </div>

            <button type="submit" className="btn" disabled={loading}>
              {loading ? (
                'جاري الدخول...'
              ) : (
                <><i className="fas fa-arrow-left login-submit-icon"></i> تسجيل الدخول</>
              )}
            </button>
          </form>
        </div>
      </div>
    </div>
  );
}
/* eslint-enable react-hooks/set-state-in-effect */
