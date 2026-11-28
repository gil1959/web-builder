import React, { useMemo, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import SeoHead from '../Components/SeoHead';
import LandingNavbar from '../Components/LandingNavbar';
import LandingFooter from '../Components/LandingFooter';
import DynamicSections from '../Components/DynamicSections';
import PushNotificationWidget from '../Components/PushNotificationWidget';
import GlobalPopupModal from '../Components/GlobalPopupModal';
import ScrollReveal from '../Components/ScrollReveal';
import {
    ArrowRight,
    Smartphone,
    Server,
    Database,
    Download,
    CreditCard,
    CheckCircle2,
    Cpu,
    Code2,
    ShieldCheck,
    Layers,
    Star,
    ChevronDown,
    User as UserIcon,
} from 'lucide-react';

const FEATURE_ICONS = [Cpu, Database, Smartphone, Server, Download, CreditCard];

const DEFAULT_TESTIMONIALS = [
    {
        name: 'Andi Pratama',
        role: 'Founder UMKM Digital',
        rating: 5,
        text: 'Dalam hitungan menit aplikasi kasir toko dan katalog online bisnis kami langsung jadi lengkap dengan subdomain SSL siap pakai.',
        avatar_url: null,
    },
    {
        name: 'Rina Marlina',
        role: 'Full-Stack Developer',
        rating: 5,
        text: 'Multi AI Failover dan workspace PHP SQLite terisolasi sangat membantu mempercepat prototyping untuk berbagai proyek klien.',
        avatar_url: null,
    },
    {
        name: 'Kurniawan',
        role: 'Agency Owner',
        rating: 5,
        text: 'Kompilator Android APK dan fitur ekspor ZIP membuat kami bisa langsung menyerahkan aplikasi web dan mobile ke klien tanpa ribet.',
        avatar_url: null,
    },
    {
        name: 'Nuryanti',
        role: 'Product Manager',
        rating: 5,
        text: 'Tinggal tulis instruksi Bahasa Indonesia, AI langsung menyusun modul dan basis data dengan rapi serta mudah dikustomisasi ulang.',
        avatar_url: null,
    },
];

const DEFAULT_SECTION_ORDER = ['hero', 'features', 'arch', 'pricing', 'testimonials', 'faq'];

export default function Welcome({ plans = [], pageConfig = {}, customSections = [] }) {
    const defaultPlans = [
        {
            id: 1,
            name: 'Paket Pemula',
            slug: 'starter',
            price: 0,
            duration_days: null,
            ai_credits_bonus: 50000,
            features: [
                '1 Ruang Kerja Aplikasi Aktif',
                'Subdomain Otomatis vibecoder.my.id',
                'Basis Data SQLite PDO Terisolasi',
                'Akses Multi AI Router Standar',
                '50.000 Kredit Token Awal',
            ],
        },
        {
            id: 2,
            name: 'Paket Profesional',
            slug: 'pro_monthly',
            price: 149000,
            duration_days: 30,
            ai_credits_bonus: 250000,
            is_featured: true,
            features: [
                'Hingga 10 Ruang Kerja Aplikasi Aktif',
                'Kompilasi Berkas Android APK dan AAB',
                'Kustomisasi Nama Paket com.brand.app',
                'Dukungan Custom Domain On Demand TLS',
                'Unduh Seluruh Berkas ZIP Sumber Kode',
                '250.000 Kredit Token Bulanan',
            ],
        },
        {
            id: 3,
            name: 'Paket Tambahan Token',
            slug: 'topup_100k',
            price: 50000,
            duration_days: null,
            ai_credits_bonus: 100000,
            features: [
                '100.000 Tambahan Kredit Token AI',
                'Masa Berlaku Mengikuti Akun Utama',
                'Dukungan Penuh Semua Model AI',
                'Dapat Dibeli Kapan Saja Sesuai Kebutuhan',
            ],
        },
    ];

    const displayPlans = plans && plans.length > 0 ? plans : defaultPlans;
    const cfg = pageConfig || {};

    const heroTitle = cfg.hero_title || 'Platform Pembangun Aplikasi Web';
    const heroHighlight = cfg.hero_highlight ?? 'Cerdas';
    const heroSuffix = cfg.hero_title_suffix || 'Berbasis Kecerdasan Buatan';
    const heroSubtitle =
        cfg.hero_subtitle ||
        'Kembangkan aplikasi web terintegrasi skala produksi langsung melalui instruksi percakapan Bahasa Indonesia. Dilengkapi kompilator berkas Android APK AAB, basis data SQLite PDO mandiri, serta penyediaan subdomain instan.';
    const heroBullets =
        Array.isArray(cfg.hero_bullets) && cfg.hero_bullets.length > 0
            ? cfg.hero_bullets
            : ['Tanpa Menulis Kode Rumit', 'Subdomain On Demand TLS', 'Kompilasi APK dan AAB Android'];

    const featureItems =
        Array.isArray(cfg.features_items) && cfg.features_items.length > 0
            ? cfg.features_items
            : [
                  {
                      title: 'Multi AI Failover Pool',
                      description:
                          'Perutean terpadu dengan failover otomatis dari DeepSeek V3 ke Google Gemini 2.5 Flash hingga OpenAI GPT 4o mini. Pengembang tidak perlu khawatir terhadap batasan kuota API.',
                      footer: 'Dukungan Kunci API Mandiri dari Dasbor Admin',
                  },
                  {
                      title: 'Workspace PHP Native dan SQLite PDO',
                      description:
                          'Setiap pengguna mendapatkan ruang kerja terisolasi berbasis PHP 8.3 Native dan SQLite PDO lengkap dengan Alpine.js dan Tailwind CSS yang langsung berfungsi saat pertama kali dimuat.',
                      footer: 'Eksekusi Cepat Tanpa Menunggu Waktu Build Berat',
                  },
                  {
                      title: 'Kompilator Android APK dan AAB',
                      description:
                          'Modul eksklusif Paket PRO untuk mengonversi aplikasi web menjadi berkas APK Debug dan AAB Google Play Bundle menggunakan pipeline otomatis Capacitor dan Gradle Daemon.',
                      footer: 'Kustomisasi Nama Paket Identitas Aplikasi',
                  },
                  {
                      title: 'Wildcard Subdomain dan Domain Kustom',
                      description:
                          'Setiap proyek memperoleh subdomain resmi aktif secara instan. Pelanggan Paket PRO dapat menghubungkan domain sendiri dengan penerbitan sertifikat SSL otomatis melalui Caddy On Demand TLS.',
                      footer: 'Enkripsi HTTPS Penuh Tanpa Konfigurasi Manual',
                  },
                  {
                      title: 'Unduh Berkas ZIP Sumber Kode',
                      description:
                          'Dapatkan seluruh berkas kode sumber beserta basis data SQLite dalam satu paket arsip ZIP yang siap diunggah ke layanan hosting cPanel, DirectAdmin, atau VPS mandiri.',
                      footer: 'Kepemilikan Penuh Berkas Tanpa Terkunci Vendor',
                  },
                  {
                      title: 'Integrasi Pembayaran Ganda',
                      description:
                          'Mendukung sistem gerbang pembayaran otomatis TriPay (QRIS dan Virtual Account) serta Transfer Bank Manual dengan 3 digit kode unik dan persetujuan dari dasbor administrator.',
                      footer: 'Verifikasi Transaksi Cepat dan Transparan',
                  },
              ];

    const archSteps =
        Array.isArray(cfg.arch_steps) && cfg.arch_steps.length > 0
            ? cfg.arch_steps
            : [
                  {
                      step: '1',
                      title: 'Instruksi Percakapan',
                      description:
                          'Tuliskan kebutuhan fitur aplikasi dalam Bahasa Indonesia. Sistem Multi AI Router memilih model terbaik untuk menghasilkan kode terstruktur.',
                  },
                  {
                      step: '2',
                      title: 'Eksekusi Ruang Kerja Sandbox',
                      description:
                          'Tool Executor memanipulasi berkas PHP dan skema SQLite secara langsung pada wadah terisolasi dengan pratinjau seketika.',
                  },
                  {
                      step: '3',
                      title: 'Publikasi dan Kompilasi APK',
                      description:
                          'Subdomain aktif seketika dengan SSL Caddy. Kompilasi aplikasi menjadi berkas APK Android siap pasang ke ponsel pengguna.',
                  },
              ];

    const testimonials =
        Array.isArray(cfg.testimonials_items) && cfg.testimonials_items.length > 0
            ? cfg.testimonials_items
            : DEFAULT_TESTIMONIALS;

    const faqItems =
        Array.isArray(cfg.faq_items) && cfg.faq_items.length > 0
            ? cfg.faq_items
            : [
                  {
                      question: 'Apakah aplikasi yang dibuat dapat diunduh dan dipasang di hosting sendiri?',
                      answer: 'Ya. Pengguna Paket Pro dapat mengunduh seluruh berkas aplikasi beserta berkas basis data SQLite dalam satu arsip ZIP, yang siap diunggah ke cPanel atau server VPS mana pun yang mendukung PHP 8.3.',
                  },
                  {
                      question: 'Bagaimana cara kerja kompilator Android APK dan AAB?',
                      answer: 'Sistem kami menggunakan pipeline Capacitor dan Gradle yang secara otomatis membungkus aplikasi web Anda ke dalam WebView Android berperforma tinggi dengan nama paket kustom yang Anda tentukan sendiri.',
                  },
                  {
                      question: 'Apa yang terjadi jika salah satu provider AI mengalami gangguan atau kuota habis?',
                      answer: 'Platform dilengkapi modul Multi AI Failover Pool otomatis yang langsung mengalihkan antrean dari DeepSeek V3 ke Google Gemini Flash atau OpenAI tanpa mengganggu proses pembuatan aplikasi Anda.',
                  },
              ];

    // FAQ Interactive Accordion State
    const [openFaqs, setOpenFaqs] = useState([0]);

    const toggleFaq = (idx) => {
        setOpenFaqs((prev) =>
            prev.includes(idx) ? prev.filter((i) => i !== idx) : [...prev, idx]
        );
    };

    const allFaqsExpanded = faqItems.length > 0 && openFaqs.length === faqItems.length;
    const toggleAllFaqs = () => {
        setOpenFaqs(allFaqsExpanded ? [] : faqItems.map((_, idx) => idx));
    };

    const { site_settings = {} } = usePage().props;
    const seo = site_settings.seo || {};
    const identity = site_settings.identity || {};
    const globalTitle = seo.meta_title || identity.site_name || 'Platform Pembangun Aplikasi Web Cerdas';

    const customSectionMap = useMemo(() => {
        const m = {};
        for (const s of customSections || []) {
            m[`custom_${s.id}`] = s;
        }
        return m;
    }, [customSections]);

    const orderedKeys = useMemo(() => {
        const base =
            Array.isArray(cfg.section_order) && cfg.section_order.length > 0
                ? [...cfg.section_order]
                : [...DEFAULT_SECTION_ORDER];

        for (const k of DEFAULT_SECTION_ORDER) {
            if (!base.includes(k)) base.push(k);
        }
        for (const s of customSections || []) {
            const k = `custom_${s.id}`;
            if (!base.includes(k)) base.push(k);
        }
        return base;
    }, [cfg.section_order, customSections]);

    const heroBgStyle = cfg.hero_image_path_url
        ? {
              backgroundImage: `linear-gradient(135deg, rgba(10, 37, 77, 0.86) 0%, rgba(0, 96, 196, 0.76) 52%, rgba(11, 45, 92, 0.88) 100%), url("${cfg.hero_image_path_url}")`,
              backgroundSize: 'cover',
              backgroundPosition: 'center',
              color: cfg.hero_text_color || '#ffffff',
          }
        : {
              backgroundColor: cfg.hero_bg_color || '#0b3b75',
              backgroundImage:
                  'linear-gradient(135deg, rgba(10, 37, 77, 0.92) 0%, rgba(0, 119, 230, 0.82) 55%, rgba(11, 59, 117, 0.94) 100%)',
              color: cfg.hero_text_color || '#ffffff',
          };

    const renderSection = (key) => {
        if (key === 'hero') {
            return (
                <section
                    key="hero"
                    className="relative w-full overflow-hidden"
                    style={heroBgStyle}
                >
                    {/* SVG Dot Grid Decoration */}
                    <div
                        className="absolute inset-0 pointer-events-none opacity-15"
                        style={{
                            backgroundImage: 'radial-gradient(rgba(255,255,255,0.8) 1px, transparent 1px)',
                            backgroundSize: '28px 28px',
                        }}
                    />

                    {/* Dekorasi Medali Ikon Melayang Kiri & Kanan (Desktop) */}
                    <div className="hidden lg:flex absolute top-28 left-12 xl:left-24 w-14 h-14 rounded-2xl bg-white/10 backdrop-blur-md border border-white/25 items-center justify-center shadow-lg animate-float-slow pointer-events-none">
                        <ShieldCheck className="w-7 h-7 text-sky-200" />
                    </div>
                    <div className="hidden lg:flex absolute top-52 left-24 xl:left-40 w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md border border-white/25 items-center justify-center shadow-lg animate-float-slower pointer-events-none">
                        <Code2 className="w-6 h-6 text-white" />
                    </div>
                    <div className="hidden lg:flex absolute bottom-20 left-16 xl:left-28 w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md border border-white/25 items-center justify-center shadow-lg animate-float-slow pointer-events-none">
                        <Database className="w-6 h-6 text-emerald-300" />
                    </div>

                    <div className="hidden lg:flex absolute top-32 right-12 xl:right-24 w-14 h-14 rounded-2xl bg-white/10 backdrop-blur-md border border-white/25 items-center justify-center shadow-lg animate-float-slower pointer-events-none">
                        <Cpu className="w-7 h-7 text-sky-200" />
                    </div>
                    <div className="hidden lg:flex absolute top-56 right-24 xl:right-40 w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md border border-white/25 items-center justify-center shadow-lg animate-float-slow pointer-events-none">
                        <Smartphone className="w-6 h-6 text-white" />
                    </div>
                    <div className="hidden lg:flex absolute bottom-24 right-16 xl:right-28 w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md border border-white/25 items-center justify-center shadow-lg animate-float-slower pointer-events-none">
                        <Layers className="w-6 h-6 text-sky-200" />
                    </div>

                    {/* Centered Hero Content */}
                    <div
                        className={`relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center ${
                            orderedKeys[0] === 'hero' ? 'pt-32 pb-24 sm:pt-36 sm:pb-28' : 'pt-20 pb-24 sm:pt-24 sm:pb-28'
                        }`}
                    >
                        <ScrollReveal variant="fade-up" className="space-y-7">
                            <h1 className="text-3xl sm:text-5xl lg:text-[56px] font-extrabold leading-[1.15] tracking-tight max-w-4xl mx-auto">
                                {heroTitle}{' '}
                                {heroHighlight && (
                                    <span className="text-sky-200 underline decoration-sky-300/50 underline-offset-8">
                                        {heroHighlight}
                                    </span>
                                )}{' '}
                                {heroSuffix}
                            </h1>

                            <p className="text-base sm:text-lg opacity-90 leading-relaxed font-normal max-w-2xl mx-auto">
                                {heroSubtitle}
                            </p>

                            <div className="pt-2 flex flex-wrap items-center justify-center gap-4">
                                <Link
                                    href={cfg.hero_cta_primary_url || '/register'}
                                    className="px-7 py-3.5 bg-white text-honk-blue hover:bg-blue-50 font-extrabold text-xs uppercase tracking-wider rounded-full shadow-xl flex items-center space-x-2 transition hover:-translate-y-0.5"
                                >
                                    <span>{cfg.hero_cta_primary_text || 'Mulai Membangun Aplikasi'}</span>
                                    <ArrowRight className="w-4 h-4 text-honk-blue" />
                                </Link>

                                <a
                                    href={cfg.hero_cta_secondary_url || '#harga'}
                                    className="px-7 py-3.5 bg-white/15 hover:bg-white/25 text-white border border-white/30 backdrop-blur-md font-bold text-xs uppercase tracking-wider rounded-full transition"
                                >
                                    <span>{cfg.hero_cta_secondary_text || 'Lihat Pilihan Paket'}</span>
                                </a>
                            </div>

                            {/* Bullet Chips Centered */}
                            <div className="pt-6 flex flex-wrap items-center justify-center gap-3 sm:gap-6 text-xs font-semibold border-t border-white/15 max-w-3xl mx-auto">
                                {heroBullets.map((bullet, idx) => (
                                    <div
                                        key={idx}
                                        className="inline-flex items-center space-x-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-sm border border-white/15"
                                    >
                                        <CheckCircle2 className="w-4 h-4 text-emerald-300 flex-shrink-0" />
                                        <span>{bullet}</span>
                                    </div>
                                ))}
                            </div>
                        </ScrollReveal>
                    </div>
                </section>
            );
        }

        if (key === 'features') {
            return (
                <section
                    key="features"
                    id="fitur"
                    className="relative py-20 sm:py-24 overflow-hidden"
                    style={{
                        backgroundColor: cfg.features_bg_color || '#ffffff',
                        color: cfg.features_text_color || '#0f172a',
                    }}
                >
                    <div
                        className="absolute inset-0 pointer-events-none opacity-[0.035]"
                        style={{
                            backgroundImage: 'radial-gradient(#008fff 1px, transparent 1px)',
                            backgroundSize: '26px 26px',
                        }}
                    />

                    <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <ScrollReveal className="text-center max-w-3xl mx-auto mb-14 space-y-3">
                            <h2 className="text-2xl sm:text-3xl font-extrabold tracking-tight">
                                {cfg.features_title || 'Arsitektur Komprehensif Berstandar Industri'}
                            </h2>
                            <p className="opacity-75 text-sm sm:text-base leading-relaxed">
                                {cfg.features_subtitle ||
                                    'Setiap aplikasi yang dibangun langsung aktif pada infrastruktur terisolasi dengan performa tinggi dan dukungan penuh untuk ekspor mandiri.'}
                            </p>
                        </ScrollReveal>

                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                            {featureItems.map((item, idx) => {
                                const IconComp = FEATURE_ICONS[idx % FEATURE_ICONS.length];
                                return (
                                    <ScrollReveal
                                        key={idx}
                                        delay={(idx % 3) * 80}
                                        className="bg-slate-50/90 text-slate-900 p-6 rounded-[16px] border border-slate-200/80 hover:border-honk-blue/40 hover:bg-white hover:shadow-elevated transition flex flex-col justify-between"
                                    >
                                        <div>
                                            <div className="w-12 h-12 bg-honk-blue text-white rounded-[12px] flex items-center justify-center mb-4 shadow-soft">
                                                <IconComp className="w-6 h-6" />
                                            </div>
                                            <h3 className="font-bold text-slate-900 text-base mb-2">{item.title}</h3>
                                            <p className="text-slate-600 text-sm leading-relaxed">{item.description}</p>
                                        </div>
                                        {item.footer && (
                                            <div className="mt-4 pt-3 border-t border-slate-200 text-xs font-semibold text-honk-blue">
                                                {item.footer}
                                            </div>
                                        )}
                                    </ScrollReveal>
                                );
                            })}
                        </div>
                    </div>
                </section>
            );
        }

        if (key === 'arch') {
            return (
                <section
                    key="arch"
                    id="arsitektur"
                    className="relative py-20 sm:py-24 border-t border-blue-900/30 overflow-hidden"
                    style={{
                        backgroundColor: cfg.arch_bg_color || '#0d2d59',
                        color: cfg.arch_text_color || '#ffffff',
                    }}
                >
                    <div
                        className="absolute inset-0 pointer-events-none opacity-[0.06]"
                        style={{
                            backgroundImage: 'radial-gradient(#38bdf8 1px, transparent 1px)',
                            backgroundSize: '30px 30px',
                        }}
                    />

                    <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <ScrollReveal className="text-center max-w-3xl mx-auto mb-14 space-y-3">
                            <h2 className="text-2xl sm:text-3xl font-extrabold tracking-tight">
                                {cfg.arch_title || 'Alur Rekayasa Perangkat Lunak Terotomatisasi'}
                            </h2>
                            <p className="opacity-75 text-sm sm:text-base leading-relaxed">
                                {cfg.arch_subtitle ||
                                    'Tiga tahapan sederhana untuk mewujudkan aplikasi siap guna dalam hitungan detik.'}
                            </p>
                        </ScrollReveal>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-7">
                            {archSteps.map((step, idx) => (
                                <ScrollReveal
                                    key={idx}
                                    delay={idx * 100}
                                    className="bg-white/10 backdrop-blur-sm p-6 sm:p-7 rounded-[16px] border border-white/15 hover:border-sky-400/40 transition space-y-4"
                                >
                                    <div className="w-11 h-11 rounded-[12px] bg-honk-blue/25 border border-sky-400/30 text-sky-300 flex items-center justify-center font-extrabold text-base">
                                        {step.step || idx + 1}
                                    </div>
                                    <h3 className="font-bold text-lg">{step.title}</h3>
                                    <p className="text-sm opacity-80 leading-relaxed">{step.description}</p>
                                </ScrollReveal>
                            ))}
                        </div>
                    </div>
                </section>
            );
        }

        if (key === 'pricing') {
            return (
                <section
                    key="pricing"
                    id="harga"
                    className="relative py-20 sm:py-24 overflow-hidden"
                    style={{
                        backgroundColor: cfg.pricing_bg_color || '#0077e6',
                        backgroundImage:
                            'radial-gradient(circle at 15% 15%, rgba(255,255,255,0.14) 0%, transparent 45%), radial-gradient(circle at 85% 85%, rgba(56,189,248,0.2) 0%, transparent 45%)',
                        color: cfg.pricing_text_color || '#ffffff',
                    }}
                >
                    <div
                        className="absolute inset-0 pointer-events-none opacity-10"
                        style={{
                            backgroundImage: 'radial-gradient(rgba(255,255,255,0.85) 1px, transparent 1px)',
                            backgroundSize: '28px 28px',
                        }}
                    />

                    <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <ScrollReveal className="text-center max-w-2xl mx-auto mb-14 space-y-3">
                            <h2 className="text-2xl sm:text-3xl font-extrabold tracking-tight">
                                {cfg.pricing_title || 'Pilihan Paket Investasi Pengembangan'}
                            </h2>
                            <p className="opacity-85 text-sm leading-relaxed">
                                {cfg.pricing_subtitle ||
                                    'Mulai secara gratis dengan Paket Pemula atau tingkatkan ke Paket Profesional untuk menikmati kompilator Android APK dan kebebasan domain mandiri.'}
                            </p>
                        </ScrollReveal>

                        <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
                            {displayPlans.map((plan, pIdx) => {
                                const isPro = plan.is_featured || plan.slug === 'pro_monthly';
                                return (
                                    <ScrollReveal
                                        key={plan.id}
                                        delay={pIdx * 90}
                                        className={`rounded-[18px] p-7 sm:p-8 flex flex-col justify-between transition relative ${
                                            isPro
                                                ? 'bg-white text-honk-carbon shadow-2xl ring-4 ring-white/25'
                                                : 'bg-white/10 backdrop-blur-sm text-white border border-white/25 hover:bg-white/20'
                                        }`}
                                    >
                                        <div>
                                            <div className="flex items-center justify-between gap-2">
                                                <h3
                                                    className={`text-xl font-bold tracking-tight ${
                                                        isPro ? 'text-slate-900' : 'text-white'
                                                    }`}
                                                >
                                                    {plan.name}
                                                </h3>
                                                {plan.badge_text && (
                                                    <span
                                                        className="text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-button text-white"
                                                        style={{ backgroundColor: plan.badge_color || '#008fff' }}
                                                    >
                                                        {plan.badge_text}
                                                    </span>
                                                )}
                                            </div>
                                            <div className="mt-4 flex items-baseline">
                                                <span className="text-3xl font-extrabold tracking-tight">
                                                    {plan.price === 0
                                                        ? 'Gratis'
                                                        : `Rp ${Number(plan.price).toLocaleString('id-ID')}`}
                                                </span>
                                                {plan.duration_days && (
                                                    <span
                                                        className={`ml-2 text-xs font-medium ${
                                                            isPro ? 'text-slate-500' : 'text-white/75'
                                                        }`}
                                                    >
                                                        / {plan.duration_days} Hari
                                                    </span>
                                                )}
                                            </div>
                                            <p
                                                className={`mt-2 text-xs font-semibold ${
                                                    isPro ? 'text-honk-blue' : 'text-sky-200'
                                                }`}
                                            >
                                                Bonus Token : {Number(plan.ai_credits_bonus).toLocaleString('id-ID')} Kredit
                                            </p>

                                            <div
                                                className={`mt-6 pt-6 border-t space-y-3 ${
                                                    isPro ? 'border-slate-200' : 'border-white/20'
                                                }`}
                                            >
                                                {plan.features &&
                                                    plan.features.map((feat, idx) => (
                                                        <div key={idx} className="flex items-start space-x-2 text-xs">
                                                            <CheckCircle2
                                                                className={`w-4 h-4 flex-shrink-0 mt-0.5 ${
                                                                    isPro ? 'text-honk-blue' : 'text-emerald-300'
                                                                }`}
                                                            />
                                                            <span className={isPro ? 'text-slate-700' : 'text-white/95'}>
                                                                {feat}
                                                            </span>
                                                        </div>
                                                    ))}
                                            </div>
                                        </div>

                                        <div className="mt-8 pt-4">
                                            <Link
                                                href="/register"
                                                className={`w-full py-3 rounded-button font-bold text-xs uppercase tracking-wider transition flex items-center justify-center space-x-2 ${
                                                    isPro
                                                        ? 'bg-honk-blue text-white hover:bg-blue-600 shadow-soft'
                                                        : 'bg-white text-honk-blue hover:bg-blue-50 shadow-soft'
                                                }`}
                                            >
                                                <span>Mulai dengan Paket Ini</span>
                                                <ArrowRight className="w-3.5 h-3.5" />
                                            </Link>
                                        </div>
                                    </ScrollReveal>
                                );
                            })}
                        </div>
                    </div>
                </section>
            );
        }

        if (key === 'testimonials') {
            return (
                <section
                    key="testimonials"
                    id="testimoni"
                    className="relative py-20 sm:py-24 border-t border-slate-200/70 overflow-hidden"
                    style={{
                        backgroundColor: cfg.testimonials_bg_color || '#f4f8ff',
                        color: cfg.testimonials_text_color || '#0f172a',
                    }}
                >
                    <div
                        className="absolute inset-0 pointer-events-none opacity-[0.03]"
                        style={{
                            backgroundImage: 'radial-gradient(#008fff 1px, transparent 1px)',
                            backgroundSize: '24px 24px',
                        }}
                    />

                    <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
                        <ScrollReveal className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                            <div className="space-y-2">
                                <div className="flex items-center space-x-3">
                                    <span className="w-1.5 h-7 rounded-full bg-honk-blue flex-shrink-0"></span>
                                    <h2 className="text-xl sm:text-2xl font-extrabold tracking-tight uppercase">
                                        {cfg.testimonials_title || 'TESTIMONI PENGGUNA'}
                                    </h2>
                                </div>
                                {cfg.testimonials_subtitle && (
                                    <p className="text-sm opacity-75 max-w-2xl pl-4">
                                        {cfg.testimonials_subtitle}
                                    </p>
                                )}
                            </div>
                        </ScrollReveal>

                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                            {testimonials.map((t, idx) => {
                                const stars = Math.min(5, Math.max(1, Number(t.rating || 5)));
                                return (
                                    <ScrollReveal
                                        key={idx}
                                        delay={(idx % 4) * 70}
                                        className="bg-white text-slate-900 rounded-[16px] p-5 border border-slate-200/90 shadow-soft hover:shadow-elevated hover:border-honk-blue/30 transition flex flex-col justify-between space-y-4"
                                    >
                                        <div className="space-y-3.5">
                                            {/* Header Avatar + Nama + Peran */}
                                            <div className="flex items-center space-x-3">
                                                {t.avatar_url ? (
                                                    <img
                                                        src={t.avatar_url}
                                                        alt={t.name}
                                                        className="w-11 h-11 rounded-full object-cover border border-slate-200 flex-shrink-0"
                                                    />
                                                ) : (
                                                    <div className="w-11 h-11 rounded-full bg-slate-100 border border-slate-200 text-slate-500 flex items-center justify-center flex-shrink-0">
                                                        <UserIcon className="w-6 h-6" />
                                                    </div>
                                                )}
                                                <div className="min-w-0">
                                                    <h3 className="font-bold text-sm text-slate-900 truncate">
                                                        {t.name}
                                                    </h3>
                                                    <p className="text-xs text-slate-500 truncate">{t.role}</p>
                                                </div>
                                            </div>

                                            {/* Bintang Rating */}
                                            <div className="flex items-center space-x-1" aria-label={`Rating ${stars} dari 5`}>
                                                {[1, 2, 3, 4, 5].map((s) => (
                                                    <Star
                                                        key={s}
                                                        className={`w-4 h-4 ${
                                                            s <= stars
                                                                ? 'text-amber-400 fill-amber-400'
                                                                : 'text-slate-200 fill-slate-200'
                                                        }`}
                                                    />
                                                ))}
                                            </div>

                                            {/* Teks Testimoni */}
                                            <p className="text-xs sm:text-[13px] text-slate-600 leading-relaxed">
                                                {t.text}
                                            </p>
                                        </div>
                                    </ScrollReveal>
                                );
                            })}
                        </div>
                    </div>
                </section>
            );
        }

        if (key === 'faq') {
            return (
                <section
                    key="faq"
                    id="faq"
                    className="relative py-20 sm:py-24 border-t border-slate-200/60 overflow-hidden"
                    style={{
                        backgroundColor: cfg.faq_bg_color || '#ffffff',
                        color: cfg.faq_text_color || '#0f172a',
                    }}
                >
                    <div className="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                        <ScrollReveal className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                            <div className="space-y-2">
                                <h2 className="text-2xl sm:text-3xl font-extrabold tracking-tight">
                                    {cfg.faq_title || 'Pertanyaan yang Sering Diajukan'}
                                </h2>
                                <p className="opacity-70 text-sm leading-relaxed">
                                    {cfg.faq_subtitle ||
                                        'Informasi penting mengenai cara kerja platform, lisensi, dan metode ekspor aplikasi.'}
                                </p>
                            </div>

                            {faqItems.length > 0 && (
                                <button
                                    type="button"
                                    onClick={toggleAllFaqs}
                                    className="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-button bg-blue-50 hover:bg-blue-100 text-honk-blue border border-blue-200 font-bold text-xs transition flex-shrink-0 w-fit"
                                >
                                    <span>{allFaqsExpanded ? 'Tutup Semua' : 'Buka Semua'}</span>
                                    <ChevronDown
                                        className={`w-3.5 h-3.5 transition-transform duration-200 ${
                                            allFaqsExpanded ? 'rotate-180' : ''
                                        }`}
                                    />
                                </button>
                            )}
                        </ScrollReveal>

                        <div className="space-y-3.5 pt-2">
                            {faqItems.map((faq, idx) => {
                                const isOpen = openFaqs.includes(idx);
                                return (
                                    <ScrollReveal
                                        key={idx}
                                        delay={(idx % 4) * 60}
                                        className={`rounded-[14px] border transition overflow-hidden ${
                                            isOpen
                                                ? 'bg-blue-50/40 border-honk-blue/40 shadow-soft'
                                                : 'bg-slate-50 border-slate-200/80 hover:border-slate-300'
                                        }`}
                                    >
                                        <button
                                            type="button"
                                            onClick={() => toggleFaq(idx)}
                                            aria-expanded={isOpen}
                                            className="w-full px-5 sm:px-6 py-4 sm:py-5 text-left flex items-center justify-between gap-4 focus:outline-none"
                                        >
                                            <span className="font-bold text-slate-900 text-sm sm:text-base">
                                                {faq.question}
                                            </span>
                                            <span
                                                className={`w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 transition ${
                                                    isOpen
                                                        ? 'bg-honk-blue text-white'
                                                        : 'bg-white border border-slate-200 text-slate-600'
                                                }`}
                                            >
                                                <ChevronDown
                                                    className={`w-4 h-4 transition-transform duration-200 ${
                                                        isOpen ? 'rotate-180' : ''
                                                    }`}
                                                />
                                            </span>
                                        </button>

                                        {isOpen && (
                                            <div className="px-5 sm:px-6 pb-5 pt-0 text-slate-600 text-sm leading-relaxed border-t border-slate-200/60 mt-1">
                                                <p className="pt-3">{faq.answer}</p>
                                            </div>
                                        )}
                                    </ScrollReveal>
                                );
                            })}
                        </div>
                    </div>
                </section>
            );
        }

        const customSec = customSectionMap[key];
        if (customSec) {
            return <DynamicSections key={key} sections={[customSec]} />;
        }

        return null;
    };

    return (
        <div
            className="w-full overflow-x-clip font-sans"
            style={{
                backgroundColor: cfg.bg_color || '#f4f8ff',
                color: '#0f172a',
            }}
        >
            <SeoHead exactTitle={globalTitle} />

            {/* 1. Navigasi Sticky Glue Landing Page */}
            <LandingNavbar transparentOnTop={orderedKeys[0] === 'hero'} />

            {/* Render seluruh section sesuai urutan dinamis dari Page Settings */}
            <main>{orderedKeys.map((k) => renderSection(k))}</main>

            {/* Footer Resmi & Modular */}
            <LandingFooter />

            {/* Widget Push Notifikasi & Pop-Up Promosi */}
            <PushNotificationWidget />
            <GlobalPopupModal />
        </div>
    );
}
