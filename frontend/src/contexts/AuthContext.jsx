/* eslint-disable react-hooks/set-state-in-effect */
import { createContext, useContext, useState, useEffect } from 'react';
import { getAuthStatus, setCsrfToken as setApiCsrfToken } from '../services/api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);
  const [csrfToken, setCsrfToken] = useState('');

  async function checkAuth() {
    try {
      const { data } = await getAuthStatus();
      if (data.authenticated) {
        setUser(data.user);
        setCsrfToken(data.csrf_token || '');
        setApiCsrfToken(data.csrf_token);
      } else {
        setUser(null);
      }
    } catch {
      setUser(null);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    checkAuth();
  }, []);

  const login = (userData) => {
    setUser(userData);
  };

  const logout = () => {
    setUser(null);
    window.location.href = '/car_detailing_system/logout.php';
  };

  return (
    <AuthContext.Provider value={{ user, loading, csrfToken, login, logout, checkAuth }}>
      {children}
    </AuthContext.Provider>
  );
}

// eslint-disable-next-line react-refresh/only-export-components
export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
}
/* eslint-enable react-hooks/set-state-in-effect */
