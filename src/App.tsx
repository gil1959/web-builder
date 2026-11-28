import React, { useState, useEffect } from 'react';
import { useAppStore } from './services/store';
import { AuthService } from './services/authService';
import { LandingPage } from './pages/LandingPage';
import { AuthPage } from './pages/AuthPage';
import { Dashboard } from './pages/Dashboard';
import { WorkspaceBuilder } from './pages/WorkspaceBuilder';
import { Billing } from './pages/Billing';
import { AdminDashboard } from './pages/AdminDashboard';
import { DashboardLayout } from './components/layout/DashboardLayout';
import { UserSidebar } from './components/layout/UserSidebar';
import { AdminSidebar } from './components/layout/AdminSidebar';
import { Project, User } from './types';

export const App: React.FC = () => {
  const store = useAppStore();

  // Session state : null berarti tamu (Landing Page / Auth)
  const [sessionUser, setSessionUser] = useState<User | null>(() => AuthService.getInitialSession());
  const [currentView, setCurrentView] = useState<'landing' | 'auth' | 'app'>(() => {
    const session = AuthService.getInitialSession();
    return session ? 'app' : 'landing';
  });
  const [authMode, setAuthMode] = useState<'login' | 'register'>('login');

  // Navigasi Pengguna
  const [userTab, setUserTab] = useState<'dashboard' | 'workspace' | 'billing'>('dashboard');

  // Navigasi Admin
  const [adminTab, setAdminTab] = useState<'admin_api' | 'admin_payments' | 'admin_failover' | 'admin_users'>('admin_api');

  // Proyek Aktif untuk Studio Builder
  const [activeProject, setActiveProject] = useState<Project>(store.projects[0] || null);
  const [workspaceInitialTab, setWorkspaceInitialTab] = useState<string>('preview');

  // Sinkronisasi status user global ke session user
  useEffect(() => {
    if (sessionUser) {
      store.updateUser(sessionUser);
    }
  }, [sessionUser]);

  const handleNavigateAuth = (mode: 'login' | 'register') => {
    setAuthMode(mode);
    setCurrentView('auth');
  };

  const handleLoginSuccess = (user: User) => {
    setSessionUser(user);
    store.updateUser(user);
    setCurrentView('app');
    if (user.role === 'admin') {
      setAdminTab('admin_api');
    } else {
      setUserTab('dashboard');
    }
  };

  const handleLogout = () => {
    AuthService.clearSession();
    setSessionUser(null);
    setCurrentView('landing');
  };

  const handleOpenWorkspace = (project: Project, initialTab?: string) => {
    setActiveProject(project);
    if (initialTab) {
      setWorkspaceInitialTab(initialTab);
    } else {
      setWorkspaceInitialTab('preview');
    }
    setUserTab('workspace');
  };

  // 1. TAMPILAN GUEST : LANDING PAGE
  if (currentView === 'landing' || !sessionUser) {
    if (currentView === 'auth') {
      return (
        <AuthPage
          initialMode={authMode}
          onLoginSuccess={handleLoginSuccess}
          onBackToHome={() => setCurrentView('landing')}
        />
      );
    }

    return (
      <LandingPage
        onStartBuilding={() => handleNavigateAuth('register')}
        onNavigateAuth={handleNavigateAuth}
        plans={store.plans}
      />
    );
  }

  // 2. TAMPILAN ADMINISTRATOR (Role: Admin)
  if (sessionUser.role === 'admin') {
    const getAdminTitle = () => {
      switch (adminTab) {
        case 'admin_api':
          return { title: 'Konfigurasi API & Integrasi', subtitle: 'Kredensial Multi-AI DeepSeek, Gemini, OpenAI, dan TriPay' };
        case 'admin_payments':
          return { title: 'Persetujuan Pembayaran Manual', subtitle: 'Verifikasi bukti transfer bank dan aktivasi paket pengguna' };
        case 'admin_failover':
          return { title: 'Pemantauan Multi AI & Token', subtitle: 'Status kesehatan provider dan log peristiwa rotasi failover' };
        case 'admin_users':
          return { title: 'Manajemen Pengguna & Proyek', subtitle: 'Daftar akun pengembang dan penyesuaian kuota token' };
      }
    };

    const headerInfo = getAdminTitle();

    return (
      <DashboardLayout
        sidebar={
          <AdminSidebar
            currentTab={adminTab}
            onNavigate={(tab) => setAdminTab(tab)}
            user={sessionUser}
            transactions={store.transactions}
            onLogout={handleLogout}
          />
        }
        user={sessionUser}
        title={headerInfo.title}
        subtitle={headerInfo.subtitle}
      >
        <AdminDashboard
          user={sessionUser}
          activeSubTab={adminTab}
          apiConfig={store.apiConfig}
          onUpdateApiConfig={store.updateApiConfig}
          aiProviders={store.aiProviders}
          onUpdateAiProvider={store.updateAiProvider}
          bankAccounts={store.bankAccounts}
          transactions={store.transactions}
          onApproveTransaction={store.approveTransaction}
          onRejectTransaction={store.rejectTransaction}
          projects={store.projects}
          onUpdateUser={(updates) => {
            store.updateUser(updates);
            setSessionUser((prev) => (prev ? { ...prev, ...updates } : null));
          }}
        />
      </DashboardLayout>
    );
  }

  // 3. TAMPILAN PENGGUNA BIASA (Role: User)
  // Khusus saat berada di Studio Builder, tampilkan antarmuka layar penuh
  if (userTab === 'workspace' && activeProject) {
    return (
      <WorkspaceBuilder
        project={activeProject}
        user={sessionUser}
        onUpdateProject={store.updateProject}
        messages={store.messages[activeProject.id] || []}
        onAddMessage={store.addProjectMessage}
        aiProviders={store.aiProviders}
        apiConfig={store.apiConfig}
        plans={store.plans}
        onNavigateBilling={() => setUserTab('billing')}
        onBackToDashboard={() => setUserTab('dashboard')}
        initialTab={workspaceInitialTab}
      />
    );
  }

  // Tampilan Dashboard Pengguna dan Billing dengan User Sidebar
  const getUserHeader = () => {
    switch (userTab) {
      case 'dashboard':
        return {
          title: 'Dasbor Proyek Aplikasi',
          subtitle: 'Kelola seluruh aplikasi berbasis PHP 8.3 & SQLite Anda secara terpusat',
        };
      case 'billing':
        return {
          title: 'Pusat Paket & Penagihan',
          subtitle: 'Tingkatkan paket keanggotaan dan riwayat pembayaran TriPay & transfer manual',
        };
      default:
        return { title: 'Ruang Kerja Pengembang', subtitle: '' };
    }
  };

  const userHeaderInfo = getUserHeader();

  return (
    <DashboardLayout
      sidebar={
        <UserSidebar
          currentTab={userTab}
          onNavigate={(tab) => setUserTab(tab)}
          user={sessionUser}
          onLogout={handleLogout}
        />
      }
      user={sessionUser}
      title={userHeaderInfo.title}
      subtitle={userHeaderInfo.subtitle}
    >
      {userTab === 'dashboard' && (
        <Dashboard
          user={sessionUser}
          projects={store.projects}
          onOpenWorkspace={handleOpenWorkspace}
          onCreateProject={store.createProject}
          onNavigateBilling={() => setUserTab('billing')}
          plans={store.plans}
        />
      )}

      {userTab === 'billing' && (
        <Billing
          user={sessionUser}
          plans={store.plans}
          bankAccounts={store.bankAccounts}
          transactions={store.transactions}
          onCreateTransaction={store.createTransaction}
          onApproveTransaction={store.approveTransaction}
          onUpgradeUserPro={() => {
            store.updateUser({ plan: 'pro', ai_credits: sessionUser.ai_credits + 250000 });
            setSessionUser((prev) => (prev ? { ...prev, plan: 'pro', ai_credits: prev.ai_credits + 250000 } : null));
          }}
        />
      )}
    </DashboardLayout>
  );
};

export default App;
