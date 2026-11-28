import React from 'react';
import { Sparkles, CheckCircle2 } from 'lucide-react';
import { User } from '../../types';

interface DashboardLayoutProps {
  sidebar: React.ReactNode;
  user: User;
  title: string;
  subtitle?: string;
  children: React.ReactNode;
  actions?: React.ReactNode;
}

export const DashboardLayout: React.FC<DashboardLayoutProps> = ({
  sidebar,
  user,
  title,
  subtitle,
  children,
  actions,
}) => {
  return (
    <div className="flex h-screen bg-slate-50 overflow-hidden font-sans text-honk-carbon">
      {/* Sidebar Navigasi Kiri */}
      {sidebar}

      {/* Area Konten Utama */}
      <div className="flex-1 flex flex-col overflow-hidden">
        {/* Top Header Bilah Atas */}
        <header className="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between flex-shrink-0">
          <div>
            <h1 className="text-base font-extrabold text-slate-900 tracking-tight">{title}</h1>
            {subtitle && <p className="text-[11px] text-slate-500">{subtitle}</p>}
          </div>

          <div className="flex items-center space-x-4">
            {actions}

            {/* Token Badge for User role */}
            {user.role === 'user' && (
              <div className="hidden sm:flex items-center space-x-2 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-button text-xs font-semibold text-slate-800">
                <Sparkles className="w-3.5 h-3.5 text-blue-600" />
                <span>{user.ai_credits.toLocaleString('id-ID')} Token AI</span>
              </div>
            )}

            {/* Plan Badge */}
            <span
              className={`px-2.5 py-1 text-[11px] font-bold rounded-button uppercase tracking-wider flex items-center space-x-1 ${
                user.role === 'admin'
                  ? 'bg-red-100 text-red-800'
                  : user.plan === 'pro'
                  ? 'bg-amber-100 text-amber-900'
                  : 'bg-slate-100 text-slate-700'
              }`}
            >
              <CheckCircle2 className="w-3 h-3" />
              <span>{user.role === 'admin' ? 'Super Admin' : user.plan === 'pro' ? 'Paket PRO' : 'Paket Pemula'}</span>
            </span>
          </div>
        </header>

        {/* Viewport Konten Halaman */}
        <div className="flex-1 overflow-y-auto light-scroll p-6">{children}</div>
      </div>
    </div>
  );
};

