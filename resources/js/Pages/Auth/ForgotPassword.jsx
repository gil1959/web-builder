import React from 'react';
import { Link, useForm, usePage } from '@inertiajs/react';
import AuthLayout from '../../Components/AuthLayout';
import { Mail, ArrowLeft, CheckCircle2, KeyRound } from 'lucide-react';

export default function ForgotPassword() {
    const { flash } = usePage().props;
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post('/forgot-password');
    };

    return (
        <AuthLayout
            title="Pemulihan Kata Sandi"
            subtitle="Masukkan alamat email Anda untuk menerima 6 digit kode OTP pembaruan kata sandi."
            headTitle="Lupa Kata Sandi Akun"
            backUrl="/login"
            backText="Masuk"
        >
            {flash?.status && (
                <div className="mb-5 p-4 rounded-button bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold space-y-2">
                    <div className="flex items-center space-x-2">
                        <CheckCircle2 className="w-4 h-4 text-emerald-600 flex-shrink-0" />
                        <span>{flash.status}</span>
                    </div>
                </div>
            )}

            <form className="space-y-5" onSubmit={submit}>
                <div>
                    <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Alamat Email Terdaftar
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

                <div>
                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full flex items-center justify-center space-x-2 py-3 px-4 rounded-button font-bold text-xs uppercase tracking-wider bg-honk-blue text-white hover:bg-blue-600 transition shadow-soft disabled:opacity-50"
                    >
                        <KeyRound className="w-4 h-4" />
                        <span>{processing ? 'Memproses Permintaan...' : 'Kirim Kode OTP Pemulihan'}</span>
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
