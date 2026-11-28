import React, { useState } from 'react';
import {
  Layers,
  ArrowRight,
  ShieldCheck,
  UserCheck,
  Lock,
  Mail,
  User,
  ArrowLeft,
  CheckCircle2,
} from 'lucide-react';
import { AuthService } from '../services/authService';
import { User as UserType } from '../types';

interface AuthPageProps {
  initialMode?: 'login' | 'register';
  onLoginSuccess: (user: UserType) => void;
  onBackToHome: () => void;
}

export const AuthPage: React.FC<AuthPageProps> = ({
  initialMode = 'login',
  onLoginSuccess,
  onBackToHome,
}) => {
  const [mode, setMode] = useState<'login' | 'register'>(initialMode);
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [name, setName] = useState('');
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    setErrorMessage(null);

    if (!email.trim()) {
      setErrorMessage('Silakan masukkan alamat email yang valid.');
      return;
    }

    if (mode === 'login') {
      const loggedIn = AuthService.login(email, password);
      onLoginSuccess(loggedIn);
    } else {
      if (!name.trim()) {
        setErrorMessage('Silakan lengkapi nama lengkap Anda.');
        return;
      }
      const registered = AuthService.register(name, email);
      onLoginSuccess(registered);
    }
  };

  const handleQuickDemoAdmin = () => {
    const admin = AuthService.getDemoAdmin();
    AuthService.saveSession(admin);
    onLoginSuccess(admin);
  };

  const handleQuickDemoUser = () => {
    const normalUser = AuthService.getDemoUser();
    AuthService.saveSession(normalUser);
    onLoginSuccess(normalUser);
  };

  return (
    <div className="min-h-screen bg-slate-900 flex flex-col justify-center items-center py-12 px-4 sm:px-6 lg:px-8 font-sans">
      {/* Tombol Kembali ke Beranda */}
      <div className="w-full max-w-md mb-6 flex justify-between items-center">
        <button
          onClick={onBackToHome}
          className="text-white/70 hover:text-white text-xs font-semibold flex items-center space-x-1.5 transition"
        >
          <ArrowLeft className="w-4 h-4" />
          <span>Kembali ke Halaman Beranda</span>
        </button>
      </div>

      {/* Kartu Autentikasi */}
      <div className="w-full max-w-md bg-white rounded-panel shadow-2xl p-8 text-honk-carbon space-y-6">
        {/* Brand Header */}
        <div className="text-center space-y-2">
          <div className="w-12 h-12 bg-honk-blue text-white rounded-button mx-auto flex items-center justify-center shadow-soft">
            <Layers className="w-7 h-7 stroke-[2.2]" />
          </div>
          <h2 className="text-2xl font-extrabold text-slate-900 tracking-tight uppercase">
            VIBECODER PaaS
          </h2>
          <p className="text-xs text-slate-500">
            {mode === 'login'
              ? 'Masuk ke ruang kerja terpadu pengembang dan administrator'
              : 'Daftarkan akun baru untuk mulai membangun aplikasi AI'}
          </p>
        </div>

        {/* Tab Switcher Masuk / Daftar */}
        <div className="flex border-b border-slate-200">
          <button
            type="button"
            onClick={() => {
              setMode('login');
              setErrorMessage(null);
            }}
            className={`flex-1 py-2.5 text-xs font-bold text-center border-b-2 transition ${
              mode === 'login'
                ? 'border-blue-600 text-blue-600'
                : 'border-transparent text-slate-400 hover:text-slate-600'
            }`}
          >
            Masuk ke Akun
          </button>
          <button
            type="button"
            onClick={() => {
              setMode('register');
              setErrorMessage(null);
            }}
            className={`flex-1 py-2.5 text-xs font-bold text-center border-b-2 transition ${
              mode === 'register'
                ? 'border-blue-600 text-blue-600'
                : 'border-transparent text-slate-400 hover:text-slate-600'
            }`}
          >
            Daftar Akun Baru
          </button>
        </div>

        {errorMessage && (
          <div className="p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-button font-medium">
            {errorMessage}
          </div>
        )}

        {/* Formulir Autentikasi */}
        <form onSubmit={handleSubmit} className="space-y-4">
          {mode === 'register' && (
            <div>
              <label className="text-[11px] font-bold text-slate-700 block mb-1">
                Nama Lengkap
              </label>
              <div className="relative">
                <User className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                <input
                  type="text"
                  required
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  placeholder="Contoh : Budi Pratama"
                  className="w-full pl-9 pr-3 py-2 border border-slate-200 rounded-button text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-blue-600"
                />
              </div>
            </div>
          )}

          <div>
            <label className="text-[11px] font-bold text-slate-700 block mb-1">
              Alamat Email Terdaftar
            </label>
            <div className="relative">
              <Mail className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                type="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="nama@email.com"
                className="w-full pl-9 pr-3 py-2 border border-slate-200 rounded-button text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-blue-600"
              />
            </div>
          </div>

          <div>
            <label className="text-[11px] font-bold text-slate-700 block mb-1">
              Kata Sandi
            </label>
            <div className="relative">
              <Lock className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                type="password"
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="Minimal 6 karakter"
                className="w-full pl-9 pr-3 py-2 border border-slate-200 rounded-button text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-blue-600"
              />
            </div>
          </div>

          <button
            type="submit"
            className="w-full py-2.5 bg-honk-blue hover:bg-blue-700 text-white font-bold text-xs rounded-button shadow-soft flex items-center justify-center space-x-1.5 transition"
          >
            <span>{mode === 'login' ? 'Masuk ke Dasbor' : 'Daftarkan Akun'}</span>
            <ArrowRight className="w-3.5 h-3.5" />
          </button>
        </form>

        {/* Pemisah Opsi Masuk Cepat Demo */}
        <div className="pt-2 border-t border-slate-100 space-y-3">
          <p className="text-[11px] text-slate-500 font-semibold text-center">
            Pilihan Akses Cepat Evaluasi Sistem :
          </p>

          <div className="grid grid-cols-2 gap-2">
            <button
              type="button"
              onClick={handleQuickDemoAdmin}
              className="py-2 px-3 bg-slate-900 hover:bg-slate-800 text-white rounded-button text-xs font-bold flex items-center justify-center space-x-1.5 shadow-sm transition"
            >
              <ShieldCheck className="w-3.5 h-3.5 text-honk-yellow" />
              <span>Akses Admin</span>
            </button>

            <button
              type="button"
              onClick={handleQuickDemoUser}
              className="py-2 px-3 bg-blue-50 hover:bg-blue-100 text-blue-900 rounded-button text-xs font-bold flex items-center justify-center space-x-1.5 border border-blue-200 transition"
            >
              <UserCheck className="w-3.5 h-3.5 text-blue-600" />
              <span>Akses Pengguna</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};

