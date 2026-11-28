import React from 'react';
import { Layers, ArrowRight } from 'lucide-react';

interface LandingNavbarProps {
  onNavigateAuth: (mode: 'login' | 'register') => void;
  onScrollToSection: (sectionId: string) => void;
}

export const LandingNavbar: React.FC<LandingNavbarProps> = ({
  onNavigateAuth,
  onScrollToSection,
}) => {
  return (
    <header className="sticky top-0 z-50 w-full bg-honk-blue/90 backdrop-blur-md text-white transition">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
        {/* Brand / Wordmark */}
        <button
          onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}
          className="flex items-center space-x-3 text-left focus:outline-none group"
        >
          <div className="w-10 h-10 bg-white text-honk-blue rounded-button flex items-center justify-center shadow-soft group-hover:scale-105 transition">
            <Layers className="w-6 h-6 stroke-[2.2]" />
          </div>
          <div>
            <div className="flex items-center space-x-2">
              <span className="font-extrabold text-xl tracking-tight text-white uppercase">VIBECODER</span>
              <span className="text-[11px] bg-honk-yellow text-honk-carbon font-extrabold px-1.5 py-0.5 rounded-button uppercase tracking-wider">
                PaaS
              </span>
            </div>
          </div>
        </button>

        {/* Menu Navigasi Landing Page Profesional (Tanpa Kotak-Kotak Berlebih) */}
        <nav className="hidden md:flex items-center space-x-8 text-sm font-semibold text-white/85">
          <button
            onClick={() => onScrollToSection('features')}
            className="hover:text-white transition focus:outline-none"
          >
            Fitur Utama
          </button>

          <button
            onClick={() => onScrollToSection('architecture')}
            className="hover:text-white transition focus:outline-none"
          >
            Arsitektur Sistem
          </button>

          <button
            onClick={() => onScrollToSection('pricing')}
            className="hover:text-white transition focus:outline-none"
          >
            Pilihan Paket
          </button>

          <button
            onClick={() => onScrollToSection('faq')}
            className="hover:text-white transition focus:outline-none"
          >
            Dokumentasi & Bantuan
          </button>
        </nav>

        {/* Tindakan Autentikasi Pengguna */}
        <div className="flex items-center space-x-4">
          <button
            onClick={() => onNavigateAuth('login')}
            className="text-white hover:text-honk-yellow font-bold text-sm px-3 py-2 transition"
          >
            Masuk
          </button>

          <button
            onClick={() => onNavigateAuth('register')}
            className="bg-white text-honk-carbon hover:bg-slate-100 font-bold text-xs uppercase tracking-wider px-5 py-2.5 rounded-button shadow-soft transition flex items-center space-x-1.5"
          >
            <span>Daftar Akun</span>
            <ArrowRight className="w-3.5 h-3.5 text-honk-blue" />
          </button>
        </div>
      </div>
    </header>
  );
};

