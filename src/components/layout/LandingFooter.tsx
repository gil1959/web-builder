import React from 'react';
import { Layers } from 'lucide-react';

interface LandingFooterProps {
  onNavigateAuth: (mode: 'login' | 'register') => void;
  onScrollToSection: (sectionId: string) => void;
}

export const LandingFooter: React.FC<LandingFooterProps> = ({
  onNavigateAuth,
  onScrollToSection,
}) => {
  return (
    <footer className="bg-honk-blue border-t border-white/10 text-white py-16">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-1 md:grid-cols-5 gap-10 pb-12 border-b border-white/10">
          {/* Kolom 1 : Brand & Deskripsi */}
          <div className="md:col-span-2 space-y-4">
            <div className="flex items-center space-x-3">
              <div className="w-9 h-9 bg-white text-honk-blue rounded-button flex items-center justify-center font-bold">
                <Layers className="w-5 h-5 stroke-[2.2]" />
              </div>
              <span className="font-extrabold text-xl tracking-tight text-white uppercase">VIBECODER PaaS</span>
            </div>
            <p className="text-sm text-white/80 leading-relaxed max-w-sm">
              Platform pembangun aplikasi web cerdas berbasis kecerdasan buatan terpadu dengan penyediaan hosting subdomain instan dan kompilator berkas Android APK AAB mandiri.
            </p>
            <p className="text-xs text-white/60">
              Dikembangkan oleh Tim Rekayasa Perangkat Lunak PT Vibe Coder Indonesia.
            </p>
          </div>

          {/* Kolom 2 : Fitur & Platform */}
          <div className="space-y-3">
            <h4 className="text-xs font-bold uppercase tracking-wider text-honk-yellow">Platform</h4>
            <ul className="space-y-2 text-xs text-white/80 font-medium">
              <li>
                <button onClick={() => onScrollToSection('features')} className="hover:text-white transition">
                  Multi AI Failover Pool
                </button>
              </li>
              <li>
                <button onClick={() => onScrollToSection('features')} className="hover:text-white transition">
                  Sandbox PHP 8.3 & SQLite
                </button>
              </li>
              <li>
                <button onClick={() => onScrollToSection('features')} className="hover:text-white transition">
                  Kompilator Android APK AAB
                </button>
              </li>
              <li>
                <button onClick={() => onScrollToSection('features')} className="hover:text-white transition">
                  Caddy On Demand TLS
                </button>
              </li>
              <li>
                <button onClick={() => onScrollToSection('features')} className="hover:text-white transition">
                  Ekspor Berkas cPanel ZIP
                </button>
              </li>
            </ul>
          </div>

          {/* Kolom 3 : Sumber Daya & Pengembang */}
          <div className="space-y-3">
            <h4 className="text-xs font-bold uppercase tracking-wider text-honk-yellow">Sumber Daya</h4>
            <ul className="space-y-2 text-xs text-white/80 font-medium">
              <li>
                <button onClick={() => onScrollToSection('architecture')} className="hover:text-white transition">
                  Dokumentasi Arsitektur
                </button>
              </li>
              <li>
                <button onClick={() => onScrollToSection('pricing')} className="hover:text-white transition">
                  Pilihan Paket Langganan
                </button>
              </li>
              <li>
                <button onClick={() => onNavigateAuth('login')} className="hover:text-white transition">
                  Portal Masuk Pengembang
                </button>
              </li>
              <li>
                <button onClick={() => onNavigateAuth('register')} className="hover:text-white transition">
                  Registrasi Akun Baru
                </button>
              </li>
            </ul>
          </div>

          {/* Kolom 4 : Hukum & Kepatuhan */}
          <div className="space-y-3">
            <h4 className="text-xs font-bold uppercase tracking-wider text-honk-yellow">Kebijakan</h4>
            <ul className="space-y-2 text-xs text-white/80 font-medium">
              <li>
                <span className="hover:text-white cursor-pointer transition">Syarat dan Ketentuan Layanan</span>
              </li>
              <li>
                <span className="hover:text-white cursor-pointer transition">Kebijakan Privasi Pengguna</span>
              </li>
              <li>
                <span className="hover:text-white cursor-pointer transition">Perjanjian Tingkat Layanan (SLA)</span>
              </li>
              <li>
                <span className="hover:text-white cursor-pointer transition">Kepatuhan Keamanan Data</span>
              </li>
            </ul>
          </div>
        </div>

        <div className="pt-8 flex flex-col sm:flex-row items-center justify-between text-xs text-white/60 gap-4">
          <p>Hak Cipta Dilindungi Undang Undang PT Vibe Coder Indonesia</p>
          <p>Sistem Operasional PaaS Berjalan Normal dan Terpantau Penuh</p>
        </div>
      </div>
    </footer>
  );
};

