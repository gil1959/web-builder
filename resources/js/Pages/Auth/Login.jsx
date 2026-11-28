import React from 'react';
import { Link, useForm, usePage } from '@inertiajs/react';
import AuthLayout from '../../Components/AuthLayout';
import { Lock, Mail, ArrowRight, HelpCircle, KeyRound, CheckCircle2, AlertCircle } from 'lucide-react';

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

export default function Login({ pageConfig = null, customSections = [] }) {
    const { flash, site_settings } = usePage().props;
    const googleEnabled = Boolean(site_settings?.google_login_enabled);

    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e) => {
        e.preventDefault();
        post('/login', {
            onFinish: () => reset('password'),
        });
    };

    return (
        <AuthLayout
            title="Masuk ke Akun"
            subtitle="Sistem mendeteksi peran akun secara otomatis untuk mengarahkan ke dasbor yang sesuai."
            headTitle="Masuk ke Akun Pengguna"
            pageConfig={pageConfig}
            customSections={customSections}
        >
            {flash?.message && (
                <div className="mb-5 p-3.5 rounded-button bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center space-x-2">
                    <CheckCircle2 className="w-4 h-4 text-emerald-600 flex-shrink-0" />
                    <span>{flash.message}</span>
                </div>
            )}

            {flash?.error && (
                <div className="mb-5 p-3.5 rounded-button bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center space-x-2">
                    <AlertCircle className="w-4 h-4 text-rose-600 flex-shrink-0" />
                    <span>{flash.error}</span>
                </div>
            )}

            <form className="space-y-5" onSubmit={submit}>
                {/* Input Email */}
                <div>
                    <div className="flex items-center justify-between mb-1.5">
                        <label className="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Alamat Email
                        </label>
                        <Link
                            href="/account-recovery"
                            className="text-[11px] text-honk-blue hover:underline font-semibold transition flex items-center space-x-1"
                        >
                            <HelpCircle className="w-3 h-3" />
                            <span>Lupa email?</span>
                        </Link>
                    </div>
                    <div className="relative rounded-button">
                        <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <Mail className="w-4 h-4" />
                        </div>
                        <input
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            placeholder="nama@perusahaan.com"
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
                    <div className="flex items-center justify-between mb-1.5">
                        <label className="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Kata Sandi
                        </label>
                        <Link
                            href="/forgot-password"
                            className="text-[11px] text-honk-blue hover:underline font-semibold transition flex items-center space-x-1"
                        >
                            <KeyRound className="w-3 h-3" />
                            <span>Lupa kata sandi?</span>
                        </Link>
                    </div>
                    <div className="relative rounded-button">
                        <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <Lock className="w-4 h-4" />
                        </div>
                        <input
                            type="password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            placeholder="Masukkan kata sandi"
                            required
                            className="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                        />
                    </div>
                    {errors.password && (
                        <p className="mt-1.5 text-xs text-rose-600 font-medium">{errors.password}</p>
                    )}
                </div>

                {/* Pilihan Ingat Saya */}
                <div className="flex items-center justify-between text-xs">
                    <label className="flex items-center space-x-2 text-slate-600 cursor-pointer">
                        <input
                            type="checkbox"
                            checked={data.remember}
                            onChange={(e) => setData('remember', e.target.checked)}
                            className="rounded border-slate-300 text-honk-blue focus:ring-honk-blue"
                        />
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                </div>

                {/* Tombol Masuk */}
                <button
                    type="submit"
                    disabled={processing}
                    className="w-full flex items-center justify-center space-x-2 py-3 px-4 rounded-button font-bold text-xs uppercase tracking-wider bg-honk-blue text-white hover:bg-blue-600 transition shadow-soft disabled:opacity-50"
                >
                    <span>{processing ? 'Memverifikasi...' : 'Masuk ke Dasbor'}</span>
                    <ArrowRight className="w-4 h-4" />
                </button>
            </form>

            {/* Tombol Login via Google (Hanya tampil jika diaktifkan oleh Admin di Pengaturan -> Integrasi) */}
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
                        <span>Masuk dengan Google</span>
                    </a>
                </div>
            )}

            <div className="mt-8 pt-6 border-t border-slate-200 text-center text-xs text-slate-600">
                <span>Belum memiliki akun terdaftar? </span>
                <Link
                    href="/register"
                    className="font-bold text-honk-blue hover:underline"
                >
                    Daftar Akun Sekarang
                </Link>
            </div>
        </AuthLayout>
    );
}
