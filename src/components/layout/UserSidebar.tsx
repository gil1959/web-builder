import React from 'react';
import {
  LayoutDashboard,
  Terminal,
  CreditCard,
  LogOut,
  Layers,
  Sparkles,
  CheckCircle2,
  FolderKanban,
} from 'lucide-react';
import { User } from '../../types';

interface UserSidebarProps {
  currentTab: string;
  onNavigate: (tab: 'dashboard' | 'workspace' | 'billing') => void;
  user: User;
  onLogout: () => void;
}

export const UserSidebar: React.FC<UserSidebarProps> = ({
  currentTab,
  onNavigate,
  user,
  onLogout,
}) => {
  return (
    <aside className="w-64 bg-slate-900 border-r border-slate-800 text-white flex flex-col justify-between flex-shrink-0 h-screen sticky top-0">
      <div>
        {/* Brand Header */}
        <div className="h-16 px-6 border-b border-slate-800 flex items-center space-x-3">
          <div className="w-8 h-8 bg-honk-blue rounded-button flex items-center justify-center font-bold text-white shadow-soft">
            <Layers className="w-5 h-5 stroke-[2.2]" />
          </div>
          <div>
            <span className="font-extrabold text-sm uppercase tracking-wider text-white">VIBECODER</span>
            <span className="block text-[10px] text-slate-400 font-medium">Ruang Kerja Pengembang</span>
          </div>
        </div>

        {/* User Profile Card */}
        <div className="p-4 mx-3 my-4 bg-slate-800/60 rounded-panel border border-slate-700/50 space-y-2">
          <div className="flex items-center space-x-3">
            <div className="w-8 h-8 rounded-full bg-blue-600 font-bold text-xs flex items-center justify-center text-white">
              {user.name.charAt(0)}
            </div>
            <div className="overflow-hidden">
              <p className="text-xs font-bold text-white truncate">{user.name}</p>
              <p className="text-[10px] text-slate-400 truncate">{user.email}</p>
            </div>
          </div>

          <div className="pt-2 border-t border-slate-700/60 flex items-center justify-between text-[11px]">
            <span className="text-slate-400">Paket :</span>
            <span className="font-bold text-honk-yellow flex items-center space-x-1">
              <CheckCircle2 className="w-3 h-3" />
              <span>{user.plan === 'pro' ? 'Paket PRO' : 'Paket Pemula'}</span>
            </span>
          </div>
        </div>

        {/* Navigasi Pengguna */}
        <nav className="px-3 space-y-1">
          <button
            onClick={() => onNavigate('dashboard')}
            className={`w-full text-left px-3.5 py-2.5 rounded-button text-xs font-semibold flex items-center space-x-3 transition ${
              currentTab === 'dashboard'
                ? 'bg-honk-blue text-white shadow-soft'
                : 'text-slate-300 hover:bg-slate-800 hover:text-white'
            }`}
          >
            <FolderKanban className="w-4 h-4" />
            <span>Proyek Saya</span>
          </button>

          <button
            onClick={() => onNavigate('workspace')}
            className={`w-full text-left px-3.5 py-2.5 rounded-button text-xs font-semibold flex items-center space-x-3 transition ${
              currentTab === 'workspace'
                ? 'bg-honk-blue text-white shadow-soft'
                : 'text-slate-300 hover:bg-slate-800 hover:text-white'
            }`}
          >
            <Terminal className="w-4 h-4" />
            <span>Studio Builder</span>
          </button>

          <button
            onClick={() => onNavigate('billing')}
            className={`w-full text-left px-3.5 py-2.5 rounded-button text-xs font-semibold flex items-center space-x-3 transition ${
              currentTab === 'billing'
                ? 'bg-honk-blue text-white shadow-soft'
                : 'text-slate-300 hover:bg-slate-800 hover:text-white'
            }`}
          >
            <CreditCard className="w-4 h-4" />
            <span>Paket & Penagihan</span>
          </button>
        </nav>
      </div>

      {/* Bagian Bawah Sidebar : Kuota Token & Tombol Keluar */}
      <div className="p-4 border-t border-slate-800 space-y-3">
        {/* Token Card */}
        <div className="bg-slate-950 p-3 rounded-button border border-slate-800">
          <div className="flex items-center justify-between text-[11px] mb-1">
            <span className="text-slate-400">Sisa Kredit Token</span>
            <Sparkles className="w-3.5 h-3.5 text-honk-yellow animate-pulse" />
          </div>
          <p className="text-sm font-extrabold text-honk-yellow font-mono">
            {user.ai_credits.toLocaleString('id-ID')}
          </p>
        </div>

        {/* Tombol Logout */}
        <button
          onClick={onLogout}
          className="w-full py-2 px-3 bg-slate-800/80 hover:bg-rose-900/40 text-slate-300 hover:text-rose-300 text-xs font-semibold rounded-button flex items-center justify-center space-x-2 transition"
        >
          <LogOut className="w-3.5 h-3.5" />
          <span>Keluar Sesi</span>
        </button>
      </div>
    </aside>
  );
};

