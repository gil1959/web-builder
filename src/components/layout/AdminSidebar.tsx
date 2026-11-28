import React from 'react';
import {
  Key,
  CreditCard,
  Cpu,
  Users,
  LogOut,
  Layers,
  ShieldCheck,
} from 'lucide-react';
import { User, Transaction } from '../../types';

interface AdminSidebarProps {
  currentTab: string;
  onNavigate: (tab: 'admin_api' | 'admin_payments' | 'admin_failover' | 'admin_users') => void;
  user: User;
  transactions: Transaction[];
  onLogout: () => void;
}

export const AdminSidebar: React.FC<AdminSidebarProps> = ({
  currentTab,
  onNavigate,
  user,
  transactions,
  onLogout,
}) => {
  const pendingCount = transactions.filter((t) => t.status === 'waiting_verification').length;

  return (
    <aside className="w-64 bg-slate-950 border-r border-slate-800 text-white flex flex-col justify-between flex-shrink-0 h-screen sticky top-0">
      <div>
        {/* Brand Header Pusat Admin */}
        <div className="h-16 px-6 border-b border-slate-800 flex items-center space-x-3 bg-slate-900/50">
          <div className="w-8 h-8 bg-honk-yellow text-honk-carbon rounded-button flex items-center justify-center font-bold shadow-soft">
            <ShieldCheck className="w-5 h-5 stroke-[2.2]" />
          </div>
          <div>
            <div className="flex items-center space-x-1.5">
              <span className="font-extrabold text-sm uppercase tracking-wider text-white">VIBECODER</span>
              <span className="text-[9px] bg-red-600 text-white font-bold px-1 py-0.5 rounded-button">
                ADMIN
              </span>
            </div>
            <span className="block text-[10px] text-slate-400 font-medium">Pusat Kendali Sistem</span>
          </div>
        </div>

        {/* Admin Profile Box */}
        <div className="p-4 mx-3 my-4 bg-slate-900 rounded-panel border border-slate-800 space-y-1">
          <div className="flex items-center space-x-3">
            <div className="w-8 h-8 rounded-full bg-emerald-600 font-bold text-xs flex items-center justify-center text-white">
              A
            </div>
            <div className="overflow-hidden">
              <p className="text-xs font-bold text-white truncate">{user.name}</p>
              <p className="text-[10px] text-slate-400 truncate">{user.email}</p>
            </div>
          </div>
          <div className="pt-2 border-t border-slate-800 text-[10px] text-emerald-400 font-bold uppercase tracking-wider">
            Hak Akses Super Administrator
          </div>
        </div>

        {/* Navigasi Khusus Administrator */}
        <nav className="px-3 space-y-1">
          <button
            onClick={() => onNavigate('admin_api')}
            className={`w-full text-left px-3.5 py-2.5 rounded-button text-xs font-semibold flex items-center space-x-3 transition ${
              currentTab === 'admin_api'
                ? 'bg-blue-600 text-white shadow-soft'
                : 'text-slate-300 hover:bg-slate-900 hover:text-white'
            }`}
          >
            <Key className="w-4 h-4 text-honk-yellow" />
            <span>Konfigurasi API & Integrasi</span>
          </button>

          <button
            onClick={() => onNavigate('admin_payments')}
            className={`w-full text-left px-3.5 py-2.5 rounded-button text-xs font-semibold flex items-center justify-between transition ${
              currentTab === 'admin_payments'
                ? 'bg-blue-600 text-white shadow-soft'
                : 'text-slate-300 hover:bg-slate-900 hover:text-white'
            }`}
          >
            <div className="flex items-center space-x-3">
              <CreditCard className="w-4 h-4 text-emerald-400" />
              <span>Persetujuan Pembayaran</span>
            </div>
            {pendingCount > 0 && (
              <span className="w-5 h-5 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
                {pendingCount}
              </span>
            )}
          </button>

          <button
            onClick={() => onNavigate('admin_failover')}
            className={`w-full text-left px-3.5 py-2.5 rounded-button text-xs font-semibold flex items-center space-x-3 transition ${
              currentTab === 'admin_failover'
                ? 'bg-blue-600 text-white shadow-soft'
                : 'text-slate-300 hover:bg-slate-900 hover:text-white'
            }`}
          >
            <Cpu className="w-4 h-4 text-blue-400" />
            <span>Monitoring Multi AI</span>
          </button>

          <button
            onClick={() => onNavigate('admin_users')}
            className={`w-full text-left px-3.5 py-2.5 rounded-button text-xs font-semibold flex items-center space-x-3 transition ${
              currentTab === 'admin_users'
                ? 'bg-blue-600 text-white shadow-soft'
                : 'text-slate-300 hover:bg-slate-900 hover:text-white'
            }`}
          >
            <Users className="w-4 h-4 text-purple-400" />
            <span>Manajemen Pengguna</span>
          </button>
        </nav>
      </div>

      {/* Tombol Logout Admin */}
      <div className="p-4 border-t border-slate-800">
        <button
          onClick={onLogout}
          className="w-full py-2 px-3 bg-slate-900 hover:bg-rose-900/40 text-slate-300 hover:text-rose-300 text-xs font-semibold rounded-button flex items-center justify-center space-x-2 transition border border-slate-800"
        >
          <LogOut className="w-3.5 h-3.5" />
          <span>Keluar dari Dasbor Admin</span>
        </button>
      </div>
    </aside>
  );
};

