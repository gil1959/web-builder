import React from 'react';
import { Link, useForm, usePage } from '@inertiajs/react';
import AuthLayout from '../../Components/AuthLayout';
import { Lock, Mail, User, ArrowRight, Sparkles } from 'lucide-react';

function GoogleLogoSvg() {
    return (
        <svg className="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true">
            <path
                fill="#4285F4"
                d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
            />
            <path
                fill="#34A853"
                d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
            />
            <path
                fill="#FBBC05"
                d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
            />
            <path
                fill="#EA4335"
                d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
            />
        </svg>
    );
}

export default function Register({ pageConfig = null, customSections = [] }) {
    const { site_settings } = usePage().props;
    const googleEnabled = Boolean(site_settings?.google_login_enabled);

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post('/register', {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout
            title="Pendaftaran Akun Baru"
            subtitle="Mulai kembangkan aplikasi web cerdas Anda dengan kuota awal 50.000 kredit token kecerdasan buatan."
            headTitle="Registrasi Akun Baru"
            pageConfig={pageConfig}
            customSections={customSections}
        >
            <form className="space-y-4" onSubmit={submit}>
                {/* Input Nama Lengkap */}
                <div>
                    <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Lengkap
                    </label>
                    <div className="relative rounded-button">
                        <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <User className="w-4 h-4" />
                        </div>
                        <input
                            type="text"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            placeholder="Contoh: Budi Pratama"
                            required
                            className="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                        />
                    </div>
                    {errors.name && (
                        <p className="mt-1.5 text-xs text-rose-600 font-medium">{errors.name}</p>
                    )}
                </div>

                {/* Input Email */}
                <div>
                    <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Alamat Email
                    </label>
                    <div className="relative rounded-button">
                        <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <Mail className="w-4 h-4" />
                        </div>
                        <input
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            placeholder="budi@example.com"
                            required
                            className="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                        />
                    </div>
                    {errors.email && (
                        <p className="mt-1.5 text-xs text-rose-600 font-medium">{errors.email}</p>
                    )}
                </div>

                {/* Input Kata Sandi */}
                <div>
                    <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kata Sandi
                    </label>
                    <div className="relative rounded-button">
                        <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <Lock className="w-4 h-4" />
                        </div>
                        <input
                            type="password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            placeholder="Minimal 8 karakter"
                            required
                            className="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                        />
                    </div>
                    {errors.password && (
                        <p className="mt-1.5 text-xs text-rose-600 font-medium">{errors.password}</p>
                    )}
                </div>

                {/* Konfirmasi Kata Sandi */}
                <div>
                    <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Konfirmasi Kata Sandi
                    </label>
                    <div className="relative rounded-button">
                        <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <Lock className="w-4 h-4" />
                        </div>
                        <input
                            type="password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            placeholder="Ulangi kata sandi"
                            required
                            className="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                        />
                    </div>
                    {errors.password_confirmation && (
                        <p className="mt-1.5 text-xs text-rose-600 font-medium">{errors.password_confirmation}</p>
                    )}
                </div>

                {/* Informasi Nilai Tambah */}
                <div className="p-3 bg-blue-50 border border-blue-200 rounded-button text-xs text-slate-700 flex items-center space-x-2">
                    <Sparkles className="w-4 h-4 text-honk-blue flex-shrink-0" />
                    <span>Termasuk 1 ruang kerja aktif dan subdomain langsung aktif</span>
                </div>

                {/* Tombol Daftar */}
                <div className="pt-2">
                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full flex items-center justify-center space-x-2 py-3 px-4 rounded-button font-bold text-xs uppercase tracking-wider bg-honk-blue text-white hover:bg-blue-600 transition shadow-soft disabled:opacity-50"
                    >
                        <span>{processing ? 'Mendaftarkan Akun...' : 'Daftar Akun Sekarang'}</span>
                        <ArrowRight className="w-4 h-4" />
                    </button>
                </div>
            </form>

            {/* Tombol Register via Google (Hanya tampil jika diaktifkan oleh Admin) */}
            {googleEnabled && (
                <div className="mt-5 space-y-4">
                    <div className="relative flex items-center">
                        <div className="flex-grow border-t border-slate-200"></div>
                        <span className="flex-shrink mx-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            Atau
                        </span>
                        <div className="flex-grow border-t border-slate-200"></div>
                    </div>

                    <a
                        href="/auth/google"
                        className="w-full flex items-center justify-center space-x-2.5 py-2.5 px-4 rounded-button border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-bold text-xs transition shadow-xs"
                    >
                        <GoogleLogoSvg />
                        <span>Daftar dengan Google</span>
                    </a>
                </div>
            )}

            <div className="mt-8 pt-6 border-t border-slate-200 text-center text-xs text-slate-600">
                <span>Sudah memiliki akun terdaftar? </span>
                <Link
                    href="/login"
                    className="font-bold text-honk-blue hover:underline"
                >
                    Masuk ke Akun
                </Link>
            </div>
        </AuthLayout>
    );
}
