import React from 'react';
import {
  ArrowRight,
  Smartphone,
  Server,
  Database,
  Download,
  CreditCard,
  CheckCircle2,
  Cpu,
  Layers,
} from 'lucide-react';
import { Plan } from '../types';
import { LandingNavbar } from '../components/layout/LandingNavbar';
import { LandingFooter } from '../components/layout/LandingFooter';

interface LandingPageProps {
  onStartBuilding: () => void;
  onNavigateAuth: (mode: 'login' | 'register') => void;
  plans: Plan[];
}

export const LandingPage: React.FC<LandingPageProps> = ({
  onStartBuilding,
  onNavigateAuth,
  plans,
}) => {
  const scrollToSection = (id: string) => {
    const el = document.getElementById(id);
    if (el) {
      el.scrollIntoView({ behavior: 'smooth' });
    }
  };

  return (
    <div className="w-full bg-honk-blue text-white overflow-hidden font-sans">
      {/* 1. NAVBAR LANDING PAGE PROFESIONAL */}
      <LandingNavbar
        onNavigateAuth={onNavigateAuth}
        onScrollToSection={scrollToSection}
      />

      {/* 2. HERO SECTION BERSIH & ELEGAN (TANPA NOTIFIKASI DAN TANPA PIL BADGE ANEH) */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-24">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
          {/* Kolom Kiri : Headline & Pengantar */}
          <div className="lg:col-span-7 space-y-8">
            <h1 className="text-4xl sm:text-5xl lg:text-[54px] font-extrabold leading-[1.16] tracking-tight text-white">
              Platform Pembangun Aplikasi Web <span className="text-honk-yellow">Cerdas</span> Berbasis Kecerdasan Buatan
            </h1>

            <p className="text-lg sm:text-[19px] text-white/90 leading-relaxed font-normal max-w-xl">
              Kembangkan aplikasi web terintegrasi skala produksi langsung melalui instruksi percakapan Bahasa Indonesia.
              Dilengkapi kompilator berkas Android APK AAB, basis data SQLite PDO mandiri, serta penyediaan subdomain instan.
            </p>

            <div className="pt-2 flex flex-wrap items-center gap-4">
              <button
                onClick={() => onNavigateAuth('register')}
                className="px-7 py-3.5 bg-white text-honk-carbon hover:bg-slate-100 font-bold text-xs uppercase tracking-wider rounded-button shadow-soft flex items-center space-x-2 transition"
              >
                <span>Mulai Membangun Aplikasi</span>
                <ArrowRight className="w-4 h-4 text-honk-blue" />
              </button>

              <button
                onClick={() => scrollToSection('pricing')}
                className="px-6 py-3.5 bg-white/10 hover:bg-white/20 text-white font-semibold text-xs uppercase tracking-wider rounded-button transition"
              >
                <span>Lihat Pilihan Paket</span>
              </button>
            </div>

            <div className="pt-6 grid grid-cols-3 gap-6 text-xs text-white/85 border-t border-white/15">
              <div className="flex items-center space-x-2">
                <CheckCircle2 className="w-4 h-4 text-honk-yellow flex-shrink-0" />
                <span>Tanpa Menulis Kode Rumit</span>
              </div>
              <div className="flex items-center space-x-2">
                <CheckCircle2 className="w-4 h-4 text-honk-yellow flex-shrink-0" />
                <span>Subdomain On Demand TLS</span>
              </div>
              <div className="flex items-center space-x-2">
                <CheckCircle2 className="w-4 h-4 text-honk-yellow flex-shrink-0" />
                <span>Kompilasi APK dan AAB Android</span>
              </div>
            </div>
          </div>

          {/* Kolom Kanan : Bingkai Smartphone Bersih Tanpa Balon Tempelan */}
          <div className="lg:col-span-5 flex justify-center">
            <div className="w-[300px] h-[580px] bg-slate-900 rounded-[32px] p-3 shadow-elevated border-4 border-slate-800 flex flex-col justify-between">
              {/* Speaker / Kamera Depan */}
              <div className="flex justify-center items-center py-1">
                <div className="w-16 h-3.5 bg-slate-800 rounded-full"></div>
              </div>

              {/* Layar Aplikasi dengan Aksen Hijau Sesuai Dokumen Desain */}
              <div className="w-full flex-1 bg-honk-green rounded-[22px] p-4 text-slate-900 flex flex-col justify-between overflow-hidden">
                <div>
                  <div className="flex justify-between items-center text-xs font-bold text-slate-900/80 mb-3">
                    <span>kasirbudi.vibecoder.my.id</span>
                    <span className="w-2 h-2 rounded-full bg-emerald-950 animate-pulse"></span>
                  </div>

                  <div className="bg-white/95 p-3 rounded-button shadow-sm mb-3">
                    <p className="text-[11px] font-bold text-slate-900 uppercase">Kasir Retail POS</p>
                    <p className="text-xs text-slate-600 mt-0.5">Transaksi Penjualan Toko</p>
                  </div>

                  <div className="space-y-2">
                    <div className="bg-white/85 p-2.5 rounded-button text-xs flex justify-between items-center">
                      <span className="font-medium text-slate-800">Beras Pandan 5kg</span>
                      <span className="font-bold text-slate-900">Rp 78.000</span>
                    </div>
                    <div className="bg-white/85 p-2.5 rounded-button text-xs flex justify-between items-center">
                      <span className="font-medium text-slate-800">Minyak Goreng 2L</span>
                      <span className="font-bold text-slate-900">Rp 34.500</span>
                    </div>
                    <div className="bg-white/85 p-2.5 rounded-button text-xs flex justify-between items-center">
                      <span className="font-medium text-slate-800">Kopi Arabika 200g</span>
                      <span className="font-bold text-slate-900">Rp 42.000</span>
                    </div>
                  </div>
                </div>

                <div className="bg-slate-900 text-white p-3 rounded-button flex items-center justify-between">
                  <div>
                    <span className="text-[10px] text-slate-400 block">Total Transaksi</span>
                    <span className="text-xs font-bold text-honk-yellow">Rp 154.500</span>
                  </div>
                  <span className="px-2.5 py-1 bg-honk-yellow text-slate-900 text-[11px] font-bold rounded-button">
                    Proses
                  </span>
                </div>
              </div>

              {/* Garis Home Bar */}
              <div className="flex justify-center py-2">
                <div className="w-24 h-1 bg-slate-700 rounded-full"></div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 3. SECTION FITUR UTAMA (BEBAS DARI PILL BADGE TEKS SEPERTI DI SCREENSHOT) */}
      <section id="features" className="bg-white text-honk-carbon py-24">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-3xl mx-auto mb-16 space-y-3">
            <h2 className="text-3xl font-extrabold text-slate-900 tracking-tight">
              Arsitektur Komprehensif Berstandar Industri
            </h2>
            <p className="text-slate-600 text-base leading-relaxed">
              Setiap aplikasi yang dibangun langsung aktif pada infrastruktur terisolasi dengan performa tinggi dan
              dukungan penuh untuk ekspor mandiri.
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <div className="bg-slate-50 p-6 rounded-panel hover:bg-slate-100/80 transition flex flex-col justify-between">
              <div>
                <div className="w-12 h-12 bg-blue-600 text-white rounded-button flex items-center justify-center mb-4">
                  <Cpu className="w-6 h-6" />
                </div>
                <h3 className="font-bold text-slate-900 text-base mb-2">Multi AI Failover Pool</h3>
                <p className="text-slate-600 text-sm leading-relaxed">
                  Perutean terpadu dengan failover otomatis dari DeepSeek V3 ke Google Gemini 2.5 Flash hingga OpenAI GPT
                  4o mini. Pengembang tidak perlu khawatir terhadap batasan kuota API.
                </p>
              </div>
              <div className="mt-4 pt-3 border-t border-slate-200 text-xs font-semibold text-blue-600">
                Dukungan Kunci API Mandiri dari Dasbor Admin
              </div>
            </div>

            <div className="bg-slate-50 p-6 rounded-panel hover:bg-slate-100/80 transition flex flex-col justify-between">
              <div>
                <div className="w-12 h-12 bg-blue-600 text-white rounded-button flex items-center justify-center mb-4">
                  <Database className="w-6 h-6" />
                </div>
                <h3 className="font-bold text-slate-900 text-base mb-2">Workspace PHP Native dan SQLite PDO</h3>
                <p className="text-slate-600 text-sm leading-relaxed">
                  Setiap pengguna mendapatkan ruang kerja terisolasi berbasis PHP 8.3 Native dan SQLite PDO lengkap dengan
                  Alpine.js dan Tailwind CSS yang langsung berfungsi saat pertama kali dimuat.
                </p>
              </div>
              <div className="mt-4 pt-3 border-t border-slate-200 text-xs font-semibold text-blue-600">
                Eksekusi Cepat Tanpa Menunggu Waktu Build Berat
              </div>
            </div>

            <div className="bg-slate-50 p-6 rounded-panel hover:bg-slate-100/80 transition flex flex-col justify-between">
              <div>
                <div className="w-12 h-12 bg-emerald-600 text-white rounded-button flex items-center justify-center mb-4">
                  <Smartphone className="w-6 h-6" />
                </div>
                <h3 className="font-bold text-slate-900 text-base mb-2">Kompilator Android APK dan AAB</h3>
                <p className="text-slate-600 text-sm leading-relaxed">
                  Modul eksklusif Paket PRO untuk mengonversi aplikasi web menjadi berkas APK Debug dan AAB Google Play
                  Bundle menggunakan pipeline otomatis Capacitor dan Gradle Daemon.
                </p>
              </div>
              <div className="mt-4 pt-3 border-t border-slate-200 text-xs font-semibold text-emerald-600">
                Kustomisasi Nama Paket Identitas Aplikasi
              </div>
            </div>

            <div className="bg-slate-50 p-6 rounded-panel hover:bg-slate-100/80 transition flex flex-col justify-between">
              <div>
                <div className="w-12 h-12 bg-blue-600 text-white rounded-button flex items-center justify-center mb-4">
                  <Server className="w-6 h-6" />
                </div>
                <h3 className="font-bold text-slate-900 text-base mb-2">Wildcard Subdomain dan Domain Kustom</h3>
                <p className="text-slate-600 text-sm leading-relaxed">
                  Setiap proyek memperoleh subdomain resmi aktif secara instan. Pelanggan Paket PRO dapat menghubungkan
                  domain sendiri dengan penerbitan sertifikat SSL otomatis melalui Caddy On Demand TLS.
                </p>
              </div>
              <div className="mt-4 pt-3 border-t border-slate-200 text-xs font-semibold text-blue-600">
                Enkripsi HTTPS Penuh Tanpa Konfigurasi Manual
              </div>
            </div>

            <div className="bg-slate-50 p-6 rounded-panel hover:bg-slate-100/80 transition flex flex-col justify-between">
              <div>
                <div className="w-12 h-12 bg-blue-600 text-white rounded-button flex items-center justify-center mb-4">
                  <Download className="w-6 h-6" />
                </div>
                <h3 className="font-bold text-slate-900 text-base mb-2">Unduh Berkas ZIP Sumber Kode</h3>
                <p className="text-slate-600 text-sm leading-relaxed">
                  Dapatkan seluruh berkas kode sumber beserta basis data SQLite dalam satu paket arsip ZIP yang siap
                  diunggah ke layanan hosting cPanel, DirectAdmin, atau VPS mandiri.
                </p>
              </div>
              <div className="mt-4 pt-3 border-t border-slate-200 text-xs font-semibold text-blue-600">
                Kepemilikan Penuh Berkas Tanpa Terkunci Vendor
              </div>
            </div>

            <div className="bg-slate-50 p-6 rounded-panel hover:bg-slate-100/80 transition flex flex-col justify-between">
              <div>
                <div className="w-12 h-12 bg-blue-600 text-white rounded-button flex items-center justify-center mb-4">
                  <CreditCard className="w-6 h-6" />
                </div>
                <h3 className="font-bold text-slate-900 text-base mb-2">Integrasi Pembayaran Ganda</h3>
                <p className="text-slate-600 text-sm leading-relaxed">
                  Mendukung sistem gerbang pembayaran otomatis TriPay (QRIS dan Virtual Account) serta Transfer Bank
                  Manual dengan 3 digit kode unik dan persetujuan dari dasbor administrator.
                </p>
              </div>
              <div className="mt-4 pt-3 border-t border-slate-200 text-xs font-semibold text-blue-600">
                Verifikasi Transaksi Cepat dan Transparan
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 4. SECTION PRICING (BEBAS DARI PILL BADGE TEKS SEPERTI DI SCREENSHOT) */}
      <section id="pricing" className="py-24 bg-honk-blue text-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-2xl mx-auto mb-16 space-y-3">
            <h2 className="text-3xl font-extrabold text-white tracking-tight">
              Pilihan Paket Investasi Pengembangan
            </h2>
            <p className="text-white/80 text-sm leading-relaxed">
              Mulai secara gratis dengan Paket Pemula atau tingkatkan ke Paket Profesional untuk menikmati kompilator
              Android APK dan kebebasan domain mandiri.
            </p>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {plans.map((plan) => {
              const isPro = plan.slug === 'pro_monthly';
              return (
                <div
                  key={plan.id}
                  className={`rounded-panel p-8 flex flex-col justify-between transition relative ${
                    isPro ? 'bg-white text-honk-carbon shadow-2xl' : 'bg-white/10 text-white border border-white/15'
                  }`}
                >
                  <div>
                    <h3 className={`text-xl font-bold tracking-tight ${isPro ? 'text-slate-900' : 'text-white'}`}>
                      {plan.name}
                    </h3>
                    <div className="mt-4 flex items-baseline">
                      <span className="text-3xl font-extrabold tracking-tight">
                        {plan.price === 0 ? 'Gratis' : `Rp ${plan.price.toLocaleString('id-ID')}`}
                      </span>
                      {plan.duration_days && (
                        <span className={`ml-2 text-xs font-medium ${isPro ? 'text-slate-500' : 'text-white/70'}`}>
                          / {plan.duration_days} Hari
                        </span>
                      )}
                    </div>
                    <p className={`mt-2 text-xs font-semibold ${isPro ? 'text-blue-600' : 'text-honk-yellow'}`}>
                      Bonus Token : {plan.ai_credits_bonus.toLocaleString('id-ID')} Kredit
                    </p>

                    <div className="mt-6 pt-6 border-t border-slate-200/50 space-y-3">
                      {plan.features.map((feat, idx) => (
                        <div key={idx} className="flex items-start space-x-2 text-xs">
                          <CheckCircle2
                            className={`w-4 h-4 flex-shrink-0 mt-0.5 ${
                              isPro ? 'text-blue-600' : 'text-honk-yellow'
                            }`}
                          />
                          <span className={isPro ? 'text-slate-700' : 'text-white/90'}>{feat}</span>
                        </div>
                      ))}
                    </div>
                  </div>

                  <div className="mt-8 pt-4">
                    <button
                      onClick={() => onNavigateAuth('register')}
                      className={`w-full py-3 rounded-button font-bold text-xs uppercase tracking-wider transition flex items-center justify-center space-x-2 ${
                        isPro
                          ? 'bg-honk-blue text-white hover:bg-blue-700 shadow-soft'
                          : 'bg-white text-honk-carbon hover:bg-slate-100'
                      }`}
                    >
                      <span>Mulai dengan Paket Ini</span>
                      <ArrowRight className="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* 5. FOOTER RESMI PROFESIONAL */}
      <LandingFooter
        onNavigateAuth={onNavigateAuth}
        onScrollToSection={scrollToSection}
      />
    </div>
  );
};
