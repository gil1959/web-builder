import React from 'react';
import { Link, useForm } from '@inertiajs/react';
import AuthLayout from '../../Components/AuthLayout';
import { Lock, Mail, ArrowLeft, KeyRound } from 'lucide-react';

export default function ResetPassword({ token = '', email = '' }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        token: token,
        email: email,
        password: '',
        password_confirmation: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post('/reset-password', {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout
            title="Pembaruan Kata Sandi"
            subtitle="Masukkan 6 digit kode OTP dan kata sandi baru Anda untuk memulihkan akses akun."
            headTitle="Pembaruan Kata Sandi Baru"
            backUrl="/login"
            backText="Masuk"
        >
            <form className="space-y-4" onSubmit={submit}>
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
                            placeholder="nama@perusahaan.com"
                            required
                            className="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                        />
                    </div>
                    {errors.email && (
                        <p className="mt-1.5 text-xs text-rose-600 font-medium">{errors.email}</p>
                    )}
                </div>

                {/* Input Kode OTP 6 Digit */}
                <div>
                    <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kode OTP Pemulihan (6 Digit)
                    </label>
                    <div className="relative rounded-button">
                        <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <KeyRound className="w-4 h-4" />
                        </div>
                        <input
                            type="text"
                            maxLength={6}
                            value={data.token}
                            onChange={(e) => setData('token', e.target.value.replace(/\D/g, ''))}
                            placeholder="Contoh: 123456"
                            required
                            className="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-sm text-slate-900 font-mono tracking-widest placeholder-slate-400 focus:outline-none focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                        />
                    </div>
                    {errors.token && (
                        <p className="mt-1.5 text-xs text-rose-600 font-medium">{errors.token}</p>
                    )}
                </div>

                {/* Input Kata Sandi Baru */}
                <div>
                    <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kata Sandi Baru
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

                {/* Input Konfirmasi Kata Sandi Baru */}
                <div>
                    <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Konfirmasi Kata Sandi Baru
                    </label>
                    <div className="relative rounded-button">
                        <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <Lock className="w-4 h-4" />
                        </div>
                        <input
                            type="password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            placeholder="Ulangi kata sandi baru"
                            required
                            className="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                        />
                    </div>
                    {errors.password_confirmation && (
                        <p className="mt-1.5 text-xs text-rose-600 font-medium">{errors.password_confirmation}</p>
                    )}
                </div>

                {/* Tombol Simpan */}
                <div className="pt-2">
                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full flex items-center justify-center space-x-2 py-3 px-4 rounded-button font-bold text-xs uppercase tracking-wider bg-honk-blue text-white hover:bg-blue-600 transition shadow-soft disabled:opacity-50"
                    >
                        <KeyRound className="w-4 h-4" />
                        <span>{processing ? 'Memperbarui...' : 'Simpan Kata Sandi Baru'}</span>
                    </button>
                </div>
            </form>

            <div className="mt-8 pt-6 border-t border-slate-200 text-center text-xs">
                <Link
                    href="/login"
                    className="text-slate-600 hover:text-slate-900 font-semibold transition inline-flex items-center space-x-1"
                >
                    <ArrowLeft className="w-3.5 h-3.5" />
                    <span>Kembali ke Halaman Masuk</span>
                </Link>
            </div>
        </AuthLayout>
    );
}
