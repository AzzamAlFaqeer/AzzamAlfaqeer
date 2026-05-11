import { useState, useEffect } from 'react';
import { Outlet } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import { getSidebarConfig } from '../services/api';
import Sidebar from '../components/Sidebar';
import Header from '../components/Header';
import Footer from '../components/Footer';
import '../styles/layout.css';
import { PageLoader } from '../components';

export default function DashboardLayout() {
  const { user, logout } = useAuth();
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [sidebarConfig, setSidebarConfig] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const fetchConfig = async () => {
      try {
        const { data } = await getSidebarConfig();
        if (data.success) {
          setSidebarConfig(data.data);
        }
      } catch (err) {
        console.error('Failed to load sidebar config:', err);
      } finally {
        setLoading(false);
      }
    };
    fetchConfig();
  }, []);

  useEffect(() => {
    const handleKeyDown = (e) => {
      if (e.key === 'Escape' && sidebarOpen) {
        setSidebarOpen(false);
      }
    };
    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [sidebarOpen]);

  if (loading) {
    return <PageLoader message="جاري تحميل النظام..." />;
  }

  return (
    <div className="app-shell" dir="rtl" lang="ar">
      <div
        className={`sidebar-overlay ${sidebarOpen ? 'active' : ''}`}
        id="sidebarOverlay"
        onClick={() => setSidebarOpen(false)}
      />

      <Sidebar
        config={sidebarConfig}
        isOpen={sidebarOpen}
      />

      <main className="main-content" id="mainContent">
        <Header
          user={user}
          onToggleSidebar={() => setSidebarOpen(!sidebarOpen)}
          onLogout={logout}
        />

        <section className="page-content fade-in">
          <Outlet />
        </section>

        <Footer />
      </main>
    </div>
  );
}

