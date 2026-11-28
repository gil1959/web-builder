import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import Modal from '../../Components/Modal';
import StatusBadge from '../../Components/StatusBadge';
import axios from 'axios';
import {
    CheckCircle2,
    Coins,
    Building2,
    ArrowRight,
    Loader2,
    ExternalLink,
    CreditCard,
    Check,
    AlertCircle,
} from 'lucide-react';

function PaymentMethodLogo({ method }) {
    if (method.logo_url) {
        return (
            <img
                src={method.logo_url}
                alt={method.name}
                className="w-11 h-8 object-contain rounded bg-white p-0.5 border border-slate-200/80 flex-shrink-0"
            />
        );
    }

    return (
        <div className="w-11 h-8 rounded bg-blue-50 border border-blue-200/70 text-honk-blue flex items-center justify-center flex-shrink-0">
            <Building2 className="w-4 h-4" />
        </div>
    );
}

export default function Index({
    plans = [],
    paymentMethods = [],
    transactions: initialTransactions = [],
    paymentConfig = {},
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const capabilities = user?.capabilities || {};
    const isPro = user?.plan === 'pro';

    const [transactions, setTransactions] = useState(initialTransactions);
    const [selectedPlan, setSelectedPlan] = useState(null);
    const [isCheckoutModalOpen, setIsCheckoutModalOpen] = useState(false);
    const [selectedUid, setSelectedUid] = useState(paymentMethods[0]?.uid || '');
    const [isProcessing, setIsProcessing] = useState(false);
    const [checkoutError, setCheckoutError] = useState(null);

    const handleOpenCheckout = (plan) => {
        setSelectedPlan(plan);
        setCheckoutError(null);
        setSelectedUid(paymentMethods[0]?.uid || '');
        setIsCheckoutModalOpen(true);
    };

    const parseTripayMeta = (tx) => {
        if (!tx?.admin_notes) return null;
        try {
            return JSON.parse(tx.admin_notes);
        } catch (e) {
            return null;
        }
    };

    const selectedMethod = paymentMethods.find((m) => m.uid === selectedUid) || paymentMethods[0] || null;

    const handleProcessPayment = async () => {
        if (!selectedPlan || !selectedMethod) return;
        setIsProcessing(true);
        setCheckoutError(null);

        try {
            if (selectedMethod.provider === 'tripay') {
                const res = await axios.post('/billing/checkout/tripay', {
                    plan_id: selectedPlan.id,
                    channel: selectedMethod.code,
                });
                const data = res.data;
                if (data.status === 'success') {
                    setTransactions((prev) => [data.transaction, ...prev]);
                    if (data.is_external && data.redirect_url) {
                        window.location.href = data.redirect_url;
                        return;
                    }
                    setIsCheckoutModalOpen(false);
                    router.visit(data.redirect_url || `/billing/pay/${data.transaction.id}`);
                } else {
                    setCheckoutError(data.message || 'Gagal memproses transaksi pembayaran.');
                }
            } else {
                const res = await axios.post('/billing/checkout/manual', {
                    plan_id: selectedPlan.id,
                    bank_account_id: selectedMethod.bank_account_id,
                });
                const data = res.data;
                if (data.status === 'success') {
                    setTransactions((prev) => [data.transaction, ...prev]);
                    setIsCheckoutModalOpen(false);
                    router.visit(data.redirect_url || `/billing/pay/${data.transaction.id}`);
                } else {
                    setCheckoutError(data.message || 'Gagal menerbitkan faktur pembayaran.');
                }
            }
        } catch (err) {
            const msg =
                err.response?.data?.message ||
                (err.response?.status === 419
                    ? 'Sesi kedaluwarsa, silakan coba lagi.'
                    : 'Terjadi kendala saat membuat tagihan pembayaran.');
            setCheckoutError(msg);
        } finally {
            setIsProcessing(false);
        }
    };

    return (
        <DashboardLayout activeTab="billing" pageTitle="Langganan dan Tagihan">
            <Head title="Dasbor | Langganan dan Tagihan" />

            <div className="space-y-8">
                {/* Ringkasan Status Langganan Pengguna */}
                <div className="p-6 sm:p-8 rounded-[16px] bg-white border border-slate-200/90 shadow-soft grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <span className="text-xs text-slate-500 font-bold uppercase tracking-wider block mb-1">
                            Paket Langganan Aktif
                        </span>
                        <div className="flex items-center space-x-2">
                            <span className="text-xl font-extrabold text-slate-900">
                                {capabilities.plan_name || (isPro ? 'Paket Profesional' : 'Paket Pemula')}
                            </span>
                            <span
                                className={`text-[10px] font-bold uppercase px-2 py-0.5 rounded-button ${
                                    isPro
                                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                        : 'bg-slate-100 text-slate-600'
                                }`}
                            >
                                {isPro ? 'Aktif' : 'Dasar'}
                            </span>
                        </div>
                        <div className="mt-2 flex flex-wrap gap-1.5 text-[10px] font-semibold">
                            <span className="px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                                Kuota: {capabilities.max_projects ?? 1} Proyek
                            </span>
                            <span
                                className={`px-2 py-0.5 rounded ${
                                    capabilities.allow_studio ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'
                                }`}
                            >
                                Studio: {capabilities.allow_studio ? 'Terbuka' : 'Terkunci'}
                            </span>
                            <span
                                className={`px-2 py-0.5 rounded ${
                                    capabilities.allow_android_build ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'
                                }`}
                            >
                                APK: {capabilities.allow_android_build ? 'Aktif' : 'Terkunci'}
                            </span>
                            {capabilities.allow_source_export && (
                                <span className="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700">
                                    Ekspor ZIP: Aktif
                                </span>
                            )}
                            {capabilities.allow_custom_domain && (
                                <span className="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700">
                                    Domain Kustom: Aktif
                                </span>
                            )}
                        </div>
                        {capabilities.pro_expires_at && (
                            <p className="text-[11px] text-slate-500 mt-2">
                                Aktif hingga:{' '}
                                <span className="font-semibold text-slate-700">
                                    {new Date(capabilities.pro_expires_at).toLocaleDateString('id-ID', {
                                        day: 'numeric',
                                        month: 'long',
                                        year: 'numeric',
                                    })}
                                </span>
                            </p>
                        )}
                    </div>

                    <div>
                        <span className="text-xs text-slate-500 font-bold uppercase tracking-wider block mb-1">
                            Saldo Kredit Token AI
                        </span>
                        <div className="flex items-center space-x-2">
                            <Coins className="w-5 h-5 text-amber-500" />
                            <span className="text-xl font-black text-slate-900 font-mono">
                                {user?.ai_credits ? Number(user.ai_credits).toLocaleString('id-ID') : 0}
                            </span>
                        </div>
                        <p className="text-xs text-slate-600 mt-1">
                            Token dipotong otomatis setiap kali asisten AI menghasilkan atau merevisi kode.
                        </p>
                    </div>

                    <div>
                        <span className="text-xs text-slate-500 font-bold uppercase tracking-wider block mb-1">
                            Saluran Pembayaran Tersedia
                        </span>
                        <div className="flex items-center space-x-2 text-slate-800 text-xs font-bold pt-1">
                            <CreditCard className="w-4 h-4 text-honk-blue" />
                            <span>{paymentMethods.length} Metode Pembayaran Aktif</span>
                        </div>
                        <p className="text-xs text-slate-600 mt-2">
                            Pilih kanal pembayaran yang tersedia saat checkout paket pilihan Anda.
                        </p>
                    </div>
                </div>

                {/* Pilihan Paket Tersedia */}
                <div className="space-y-4">
                    <h2 className="text-xl font-black text-slate-900 tracking-tight">Pilihan Paket Peningkatan</h2>
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                        {plans.map((plan) => {
                            const isCurrentPlan =
                                capabilities.plan_id !== null &&
                                capabilities.plan_id !== undefined &&
                                Number(capabilities.plan_id) === Number(plan.id);
                            const isFeatured = Boolean(plan.is_featured || plan.slug === 'pro_monthly');
                            return (
                                <div
                                    key={plan.id}
                                    className={`rounded-[16px] p-6 sm:p-8 flex flex-col justify-between transition ${
                                        isCurrentPlan
                                            ? 'bg-white border-2 border-emerald-500 shadow-elevated ring-4 ring-emerald-500/10'
                                            : isFeatured
                                            ? 'bg-white border-2 border-honk-blue shadow-elevated ring-4 ring-honk-blue/10'
                                            : 'bg-white border border-slate-200/90 shadow-soft'
                                    }`}
                                >
                                    <div className="space-y-4">
                                        <div className="flex items-center justify-between gap-2">
                                            <h3 className="font-extrabold text-lg text-slate-900">{plan.name}</h3>
                                            {isCurrentPlan ? (
                                                <span className="text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-button bg-emerald-600 text-white tracking-wider">
                                                    Paket Aktif Anda
                                                </span>
                                            ) : (
                                                (isFeatured || plan.badge_text) && (
                                                    <span
                                                        className="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-button text-white tracking-wider"
                                                        style={{ backgroundColor: plan.badge_color || '#008fff' }}
                                                    >
                                                        {plan.badge_text || 'Pilihan Utama'}
                                                    </span>
                                                )
                                            )}
                                        </div>

                                        {plan.description && (
                                            <p className="text-xs text-slate-500 leading-relaxed">{plan.description}</p>
                                        )}

                                        <div className="flex items-baseline">
                                            <span className="text-3xl font-black text-slate-900">
                                                {plan.price === 0
                                                    ? 'Gratis'
                                                    : `Rp ${Number(plan.price).toLocaleString('id-ID')}`}
                                            </span>
                                            {plan.duration_days && (
                                                <span className="ml-2 text-xs text-slate-500 font-semibold">
                                                    / {plan.duration_days} Hari
                                                </span>
                                            )}
                                        </div>

                                        <p className="text-xs text-honk-blue font-bold">
                                            Bonus Token : {Number(plan.ai_credits_bonus).toLocaleString('id-ID')} Kredit
                                        </p>

                                        <div className="pt-4 border-t border-slate-100 space-y-2">
                                            {plan.features &&
                                                plan.features.map((feat, idx) => (
                                                    <div key={idx} className="flex items-start space-x-2 text-xs text-slate-700">
                                                        <CheckCircle2 className="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" />
                                                        <span>{feat}</span>
                                                    </div>
                                                ))}
                                        </div>
                                    </div>

                                    <div className="mt-8 pt-4 border-t border-slate-100">
                                        {plan.price === 0 ? (
                                            <span className="block text-center text-xs font-semibold text-slate-500 py-2.5 bg-slate-50 rounded-button">
                                                {isCurrentPlan ? 'Paket Aktif Saat Ini' : 'Paket Bawaan Akun'}
                                            </span>
                                        ) : (
                                            <button
                                                onClick={() => handleOpenCheckout(plan)}
                                                className={`w-full py-3 px-4 rounded-button font-bold text-xs uppercase tracking-wider transition shadow-soft flex items-center justify-center space-x-1.5 ${
                                                    isCurrentPlan
                                                        ? 'bg-emerald-600 hover:bg-emerald-700 text-white'
                                                        : 'bg-honk-blue hover:bg-blue-600 text-white'
                                                }`}
                                            >
                                                <span>{isCurrentPlan ? 'Perpanjang Paket Ini' : 'Pilih Paket Ini'}</span>
                                                <ArrowRight className="w-3.5 h-3.5" />
                                            </button>
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>

                {/* Tabel Riwayat Transaksi */}
                <div className="space-y-4 pt-4">
                    <h2 className="text-xl font-black text-slate-900 tracking-tight">Riwayat Transaksi</h2>
                    <div className="bg-white border border-slate-200/90 rounded-[16px] overflow-hidden shadow-soft">
                        {transactions.length === 0 ? (
                            <div className="p-8 text-center text-slate-500 text-xs">
                                Belum ada riwayat transaksi yang tercatat.
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-xs text-slate-700">
                                    <thead className="bg-slate-50 text-slate-600 uppercase text-[11px] font-bold border-b border-slate-200">
                                        <tr>
                                            <th className="p-4">Nomor Faktur</th>
                                            <th className="p-4">Paket Langganan</th>
                                            <th className="p-4">Metode Bayar</th>
                                            <th className="p-4">Nominal Transfer</th>
                                            <th className="p-4">Status</th>
                                            <th className="p-4">Waktu Pemesanan</th>
                                            <th className="p-4 text-right">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {transactions.map((tx) => {
                                            const total = tx.total_amount || tx.amount || 0;
                                            const isUnpaidManual = tx.payment_type === 'manual_transfer' && tx.status === 'unpaid';
                                            const isWaitingVerification = tx.status === 'waiting_verification';
                                            const isRejected = tx.status === 'rejected';
                                            const txTripayMeta = tx.payment_type === 'tripay' ? parseTripayMeta(tx) : null;

                                            return (
                                                <tr key={tx.id} className="hover:bg-slate-50/70 transition">
                                                    <td className="p-4 font-mono text-honk-blue font-bold">
                                                        {tx.invoice_number || tx.reference_id || `TRX${tx.id}`}
                                                    </td>
                                                    <td className="p-4 font-bold text-slate-900">
                                                        {tx.plan ? tx.plan.name : 'Paket Langganan'}
                                                    </td>
                                                    <td className="p-4 uppercase text-slate-600 font-semibold">
                                                        {tx.payment_channel || 'Transfer Bank'}
                                                    </td>
                                                    <td className="p-4 font-bold text-slate-900 font-mono">
                                                        Rp {Number(total).toLocaleString('id-ID')}
                                                    </td>
                                                    <td className="p-4 space-y-1">
                                                        <StatusBadge
                                                            status={tx.status}
                                                            label={
                                                                isWaitingVerification
                                                                    ? 'Sedang Diproses'
                                                                    : tx.status === 'paid'
                                                                    ? 'Lunas'
                                                                    : undefined
                                                            }
                                                        />
                                                        {isRejected && tx.admin_notes && (
                                                            <p className="text-[11px] text-rose-700 font-medium max-w-xs">
                                                                Alasan: {tx.admin_notes}
                                                            </p>
                                                        )}
                                                    </td>
                                                    <td className="p-4 text-slate-500">
                                                        {new Date(tx.created_at).toLocaleDateString('id-ID')}
                                                    </td>
                                                    <td className="p-4 text-right">
                                                        {isUnpaidManual ? (
                                                            <Link
                                                                href={`/billing/pay/${tx.id}`}
                                                                className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs uppercase tracking-wider transition shadow-soft"
                                                            >
                                                                <span>Lanjutkan Bayar</span>
                                                                <ArrowRight className="w-3.5 h-3.5" />
                                                            </Link>
                                                        ) : tx.payment_type === 'tripay' && tx.status === 'unpaid' && txTripayMeta?.checkout_url ? (
                                                            <a
                                                                href={txTripayMeta.checkout_url}
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                className="inline-flex items-center space-x-1 px-3 py-1.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold text-xs uppercase tracking-wider transition"
                                                            >
                                                                <span>Bayar Sekarang</span>
                                                                <ExternalLink className="w-3 h-3" />
                                                            </a>
                                                        ) : tx.payment_type === 'tripay' && tx.status === 'unpaid' ? (
                                                            <Link
                                                                href={`/billing/pay/${tx.id}`}
                                                                className="inline-flex items-center space-x-1 px-3 py-1.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold text-xs uppercase tracking-wider transition"
                                                            >
                                                                <span>Lihat Tagihan</span>
                                                            </Link>
                                                        ) : isWaitingVerification ? (
                                                            <span className="text-[11px] text-amber-700 font-bold bg-amber-50 px-2.5 py-1 rounded border border-amber-200">
                                                                Pembayaran Anda sedang diproses
                                                            </span>
                                                        ) : (
                                                            <span className="text-[11px] text-slate-400 font-medium">
                                                                Selesai
                                                            </span>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>
                </div>
            </div>

            {/* Modal Pilih Metode Pembayaran Terpadu Berlogo */}
            <Modal
                isOpen={isCheckoutModalOpen}
                onClose={() => setIsCheckoutModalOpen(false)}
                title={`Pembayaran: ${selectedPlan?.name || ''}`}
                maxWidth="max-w-xl"
            >
                <div className="space-y-5 text-xs">
                    {checkoutError && (
                        <div className="p-3 rounded-button bg-rose-50 border border-rose-200 text-rose-800 font-semibold flex items-center space-x-2">
                            <AlertCircle className="w-4 h-4 text-rose-600 flex-shrink-0" />
                            <span>{checkoutError}</span>
                        </div>
                    )}

                    <div className="p-3.5 bg-blue-50 border border-blue-100 rounded-button flex items-center justify-between">
                        <span className="text-slate-700 font-medium">Total Nominal Paket:</span>
                        <span className="text-base font-extrabold text-slate-900 font-mono">
                            Rp {Number(selectedPlan?.price || 0).toLocaleString('id-ID')}
                        </span>
                    </div>

                    <div>
                        <label className="block font-bold uppercase tracking-wider text-slate-700 mb-2.5">
                            Pilih Metode Pembayaran
                        </label>

                        {paymentMethods.length === 0 ? (
                            <div className="p-4 bg-amber-50 border border-amber-200 rounded-button text-amber-800 text-xs">
                                Belum ada metode pembayaran yang aktif. Silakan hubungi administrator.
                            </div>
                        ) : (
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-80 overflow-y-auto pr-1">
                                {paymentMethods.map((method) => {
                                    const active = selectedMethod?.uid === method.uid;
                                    return (
                                        <button
                                            key={method.uid}
                                            type="button"
                                            onClick={() => setSelectedUid(method.uid)}
                                            className={`p-3.5 rounded-[12px] border text-left transition flex items-center justify-between gap-3 ${
                                                active
                                                    ? 'bg-blue-50/70 border-2 border-honk-blue shadow-soft'
                                                    : 'bg-slate-50 border border-slate-200 hover:bg-white hover:border-slate-300'
                                            }`}
                                        >
                                            <div className="flex items-center space-x-3 min-w-0">
                                                <PaymentMethodLogo method={method} />
                                                <div className="min-w-0">
                                                    <p className="font-bold text-slate-900 truncate">{method.name}</p>
                                                    <p className="text-[11px] text-slate-500 truncate">{method.subtitle}</p>
                                                </div>
                                            </div>
                                            <div
                                                className={`w-5 h-5 rounded-full flex items-center justify-center flex-shrink-0 border ${
                                                    active
                                                        ? 'bg-honk-blue border-honk-blue text-white'
                                                        : 'bg-white border-slate-300 text-transparent'
                                                }`}
                                            >
                                                <Check className="w-3 h-3" />
                                            </div>
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                    </div>

                    <div className="pt-4 flex items-center justify-end space-x-3 border-t border-slate-200">
                        <button
                            type="button"
                            onClick={() => setIsCheckoutModalOpen(false)}
                            className="px-4 py-2 text-xs font-semibold uppercase text-slate-600 hover:text-slate-900 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            onClick={handleProcessPayment}
                            disabled={isProcessing || !selectedMethod}
                            className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue text-white font-bold uppercase tracking-wider hover:bg-blue-600 shadow-soft transition disabled:opacity-50"
                        >
                            {isProcessing ? (
                                <>
                                    <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                    <span>Memproses...</span>
                                </>
                            ) : (
                                <>
                                    <span>Lanjutkan Pembayaran</span>
                                    <ArrowRight className="w-3.5 h-3.5" />
                                </>
                            )}
                        </button>
                    </div>
                </div>
            </Modal>
        </DashboardLayout>
    );
}
