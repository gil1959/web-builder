import React, { useState, useEffect } from 'react';
import { useForm, router } from '@inertiajs/react';
import AuthLayout from '../../Components/AuthLayout';
import { ShieldCheck, RefreshCw, LogOut, CheckCircle2 } from 'lucide-react';

export default function VerifyEmailOtp({ maskedEmail = '', devOtp = null, status = null }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        otp: '',
    });

    const [countdown, setCountdown] = useState(60);
    const [canResend, setCanResend] = useState(false);
    const [isResending, setIsResending] = useState(false);

    useEffect(() => {
        let timer = null;
        if (countdown > 0) {
            timer = setInterval(() => {
                setCountdown((prev) => prev - 1);
            }, 1000);
        } else {
            setCanResend(true);
        }
        return () => {
            if (timer) clearInterval(timer);
        };
    }, [countdown]);

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/verify-email', {
            onFinish: () => reset('otp'),
        });
    };

    const handleResend = () => {
        if (!canResend || isResending) return;
        setIsResending(true);
        router.post('/verify-email/resend', {}, {
            onFinish: () => {
                setIsResending(false);
                setCountdown(60);
                setCanResend(false);
            },
        });
    };

    const handleLogout = () => {
        router.post('/logout');
    };

    return (
        <AuthLayout
            title="Verifikasi Alamat Email"
            subtitle="Satu langkah lagi untuk mengaktifkan seluruh fitur rekayasa cerdas Anda."
            headTitle="Verifikasi Alamat Email OTP"
            backUrl="/"
            backText="Beranda"
        >
            <div className="space-y-6">
                {/* Pesan Status Sukses */}
                {status && (
                    <div className="p-3 bg-emerald-50 border border-emerald-200 rounded-button text-xs font-semibold text-emerald-800 flex items-center space-x-2">
                        <CheckCircle2 className="w-4 h-4 flex-shrink-0 text-emerald-600" />
                        <span>{status}</span>
                    </div>
                )}

                <div className="text-center space-y-2">
                    <p className="text-xs text-slate-600 leading-relaxed">
                        Kami telah mengirimkan 6 digit kode sandi sekali pakai ke alamat email:
                    </p>
                    <p className="text-sm font-bold text-slate-900 font-mono bg-slate-100 py-1.5 px-3 rounded-button border border-slate-200 inline-block">
                        {maskedEmail}
                    </p>
                </div>

                {/* Pembantu Mode Pengembang Lokal */}
                {devOtp && (
                    <div className="p-3 bg-blue-50 border border-blue-200 rounded-button text-[11px] text-blue-900 text-center">
                        <span className="font-semibold text-slate-600">Kode OTP Pengujian Lokal: </span>
                        <span className="font-mono font-bold text-honk-blue tracking-wider">{devOtp}</span>
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-5">
                    <div>
                        <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 text-center mb-2">
                            Masukkan 6 Digit Kode OTP
                        </label>
                        <input
                            type="text"
                            inputMode="numeric"
                            maxLength={6}
                            value={data.otp}
                            onChange={(e) => setData('otp', e.target.value.replace(/\D/g, ''))}
                            placeholder="000000"
                            required
                            autoFocus
                            className="block w-full py-3.5 px-4 bg-slate-50 border border-slate-300 rounded-button text-center text-2xl font-mono font-extrabold tracking-[0.5em] text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition shadow-inner"
                        />
                        {errors.otp && (
                            <p className="mt-2 text-xs text-rose-600 font-medium text-center">
                                {errors.otp}
                            </p>
                        )}
                    </div>

                    <button
                        type="submit"
                        disabled={processing || data.otp.length !== 6}
                        className="w-full flex items-center justify-center space-x-2 py-3 px-4 rounded-button font-bold text-xs uppercase tracking-wider bg-honk-blue text-white hover:bg-blue-600 transition shadow-soft disabled:opacity-50"
                    >
                        <ShieldCheck className="w-4 h-4" />
                        <span>{processing ? 'Memverifikasi...' : 'Verifikasi Akun Saya'}</span>
                    </button>
                </form>

                {/* Tindakan Kirim Ulang & Keluar */}
                <div className="pt-4 border-t border-slate-200 flex items-center justify-between text-xs">
                    {canResend ? (
                        <button
                            type="button"
                            onClick={handleResend}
                            disabled={isResending}
                            className="text-honk-blue hover:underline font-bold inline-flex items-center space-x-1 transition disabled:opacity-50"
                        >
                            <RefreshCw className={`w-3.5 h-3.5 ${isResending ? 'animate-spin' : ''}`} />
                            <span>Kirim Ulang Kode OTP</span>
                        </button>
                    ) : (
                        <span className="text-slate-500 font-mono">
                            Kirim ulang dalam {countdown} detik
                        </span>
                    )}

                    <button
                        type="button"
                        onClick={handleLogout}
                        className="text-slate-600 hover:text-slate-900 transition inline-flex items-center space-x-1"
                    >
                        <LogOut className="w-3.5 h-3.5" />
                        <span>Ganti Akun</span>
                    </button>
                </div>
            </div>
        </AuthLayout>
    );
}
