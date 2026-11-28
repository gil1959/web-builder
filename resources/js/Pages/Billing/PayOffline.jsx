import React, { useState, useRef } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import StatusBadge from '../../Components/StatusBadge';
import axios from 'axios';
import {
    Building2,
    Upload,
    Copy,
    Check,
    ArrowLeft,
    CheckCircle2,
    AlertCircle,
    FileImage,
    X,
    Loader2,
    ExternalLink,
    QrCode,
    ShieldCheck,
} from 'lucide-react';

export default function PayOffline({ transaction, tripayMeta = null }) {
    const [proofFile, setProofFile] = useState(null);
    const [proofPreviewUrl, setProofPreviewUrl] = useState(null);
    const [isDragging, setIsDragging] = useState(false);
    const [isUploading, setIsUploading] = useState(false);
    const [uploadMessage, setUploadMessage] = useState(null);
    const [submittedSuccess, setSubmittedSuccess] = useState(false);
    const [copiedField, setCopiedField] = useState(null);
    const fileInputRef = useRef(null);

    const bank = transaction.bank_account || null;
    const plan = transaction.plan || null;
    const totalAmount = Number(transaction.total_amount || transaction.amount || 0);
    const baseAmount = Number(transaction.base_amount || plan?.price || 0);
    const uniqueCode = Number(transaction.unique_code || 0);
    const isTripay = transaction.payment_type === 'tripay';

    const copyText = (val, key) => {
        navigator.clipboard?.writeText(String(val));
        setCopiedField(key);
        setTimeout(() => setCopiedField(null), 1800);
    };

    const handleSelectedFile = (file) => {
        if (!file) return;
        const allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (!allowed.includes(file.type)) {
            setUploadMessage({
                type: 'error',
                text: 'Format berkas harus JPG, PNG, atau WebP.',
            });
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            setUploadMessage({
                type: 'error',
                text: 'Ukuran berkas bukti transfer maksimal 5 MB.',
            });
            return;
        }
        setUploadMessage(null);
        setProofFile(file);
        setProofPreviewUrl(URL.createObjectURL(file));
    };

    const handleDrop = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setIsDragging(false);
        const file = e.dataTransfer?.files?.[0];
        if (file) {
            handleSelectedFile(file);
        }
    };

    const handleDragOver = (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (!isDragging) setIsDragging(true);
    };

    const handleDragLeave = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setIsDragging(false);
    };

    const handleUploadProof = async (e) => {
        e.preventDefault();
        if (!proofFile) return;

        setIsUploading(true);
        setUploadMessage(null);

        try {
            const fd = new FormData();
            fd.append('proof_image', proofFile);

            const res = await axios.post(`/billing/transactions/${transaction.id}/upload-proof`, fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });

            if (res.data?.status === 'success') {
                setSubmittedSuccess(true);
                setUploadMessage({
                    type: 'success',
                    text: res.data.message || 'Pembayaran Anda sedang diproses.',
                });
                setTimeout(() => {
                    router.visit('/billing');
                }, 1600);
            } else {
                setUploadMessage({
                    type: 'error',
                    text: res.data?.message || 'Gagal mengunggah bukti pembayaran.',
                });
            }
        } catch (err) {
            setUploadMessage({
                type: 'error',
                text:
                    err.response?.data?.message ||
                    err.response?.data?.errors?.proof_image?.[0] ||
                    'Terjadi kendala saat mengunggah bukti pembayaran.',
            });
        } finally {
            setIsUploading(false);
        }
    };

    return (
        <DashboardLayout activeTab="billing" pageTitle="Selesaikan Pembayaran">
            <Head title={`Pembayaran ${transaction.invoice_number || ''}`} />

            <div className="max-w-3xl mx-auto space-y-6">
                <div className="flex items-center justify-between">
                    <Link
                        href="/billing"
                        className="inline-flex items-center space-x-2 text-xs font-bold text-slate-600 hover:text-honk-blue transition"
                    >
                        <ArrowLeft className="w-4 h-4" />
                        <span>Kembali ke Langganan &amp; Tagihan</span>
                    </Link>
                    <StatusBadge
                        status={submittedSuccess ? 'waiting_verification' : transaction.status}
                        label={
                            submittedSuccess || transaction.status === 'waiting_verification'
                                ? 'Sedang Diproses'
                                : transaction.status === 'paid'
                                ? 'Lunas'
                                : transaction.status === 'rejected'
                                ? 'Ditolak'
                                : 'Menunggu Pembayaran'
                        }
                    />
                </div>

                {submittedSuccess ? (
                    <div className="bg-white border border-emerald-200 rounded-[16px] p-8 sm:p-10 shadow-soft text-center space-y-4">
                        <div className="w-16 h-16 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto border border-emerald-200">
                            <CheckCircle2 className="w-9 h-9" />
                        </div>
                        <h2 className="text-xl font-extrabold text-slate-900">
                            Pembayaran Anda sedang diproses.
                        </h2>
                        <p className="text-xs text-slate-600 max-w-md mx-auto leading-relaxed">
                            Bukti pembayaran untuk faktur{' '}
                            <span className="font-mono font-bold text-slate-900">
                                {transaction.invoice_number}
                            </span>{' '}
                            telah berhasil dikirim. Anda sedang diarahkan kembali ke halaman tagihan...
                        </p>
                        <div className="pt-2">
                            <Link
                                href="/billing"
                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white text-xs font-bold uppercase tracking-wider shadow-soft transition"
                            >
                                <span>Lihat Halaman Tagihan</span>
                            </Link>
                        </div>
                    </div>
                ) : (
                    <>
                        {/* Kartu Rincian Tagihan */}
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 sm:p-8 shadow-soft space-y-6">
                            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-5">
                                <div>
                                    <span className="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">
                                        Nomor Faktur Pembayaran
                                    </span>
                                    <h2 className="text-lg font-mono font-extrabold text-honk-blue mt-0.5">
                                        {transaction.invoice_number || transaction.reference_id}
                                    </h2>
                                    <p className="text-xs text-slate-600 mt-1">
                                        Paket: <span className="font-bold text-slate-900">{plan?.name || 'Paket Langganan'}</span>
                                    </p>
                                </div>

                                <div className="sm:text-right bg-blue-50/70 border border-blue-200/80 rounded-[12px] px-4 py-3">
                                    <span className="text-[11px] font-bold uppercase tracking-wider text-slate-600 block">
                                        Total Pembayaran
                                    </span>
                                    <div className="flex items-center sm:justify-end space-x-2 mt-0.5">
                                        <span className="text-2xl font-black font-mono text-honk-blue">
                                            Rp {totalAmount.toLocaleString('id-ID')}
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() => copyText(totalAmount, 'total')}
                                            className="p-1.5 rounded-button bg-white border border-blue-200 hover:bg-blue-50 text-slate-600 transition"
                                            title="Salin Total Nominal"
                                        >
                                            {copiedField === 'total' ? (
                                                <Check className="w-3.5 h-3.5 text-emerald-600" />
                                            ) : (
                                                <Copy className="w-3.5 h-3.5" />
                                            )}
                                        </button>
                                    </div>
                                    {uniqueCode > 0 && (
                                        <p className="text-[11px] text-slate-500 mt-1">
                                            Harga Rp {baseAmount.toLocaleString('id-ID')} + Kode Unik{' '}
                                            <span className="font-mono font-bold text-slate-800">{uniqueCode}</span>
                                        </p>
                                    )}
                                </div>
                            </div>

                            {transaction.status === 'rejected' && transaction.admin_notes && (
                                <div className="p-4 rounded-[12px] bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start space-x-2.5">
                                    <AlertCircle className="w-4 h-4 text-rose-600 flex-shrink-0 mt-0.5" />
                                    <div>
                                        <p className="font-bold">Pembayaran Sebelumnya Ditolak</p>
                                        <p className="mt-0.5">{transaction.admin_notes}</p>
                                    </div>
                                </div>
                            )}

                            {isTripay ? (
                                <div className="p-5 rounded-[12px] bg-slate-50 border border-slate-200 space-y-4 text-center text-xs">
                                    <QrCode className="w-8 h-8 mx-auto text-honk-blue" />
                                    <p className="font-bold text-slate-900 text-sm">
                                        Selesaikan Pembayaran ({transaction.payment_channel})
                                    </p>
                                    {tripayMeta?.qr_url && (
                                        <div className="flex justify-center">
                                            <img
                                                src={tripayMeta.qr_url}
                                                alt="QRIS"
                                                className="w-48 h-48 object-contain bg-white p-2 rounded-[12px] border border-slate-200"
                                            />
                                        </div>
                                    )}
                                    {tripayMeta?.pay_code && (
                                        <div className="p-3 bg-white rounded-button border border-slate-200 inline-block">
                                            <span className="text-[11px] text-slate-500 block">Kode Pembayaran / Virtual Account</span>
                                            <span className="font-mono font-extrabold text-base text-slate-900">
                                                {tripayMeta.pay_code}
                                            </span>
                                        </div>
                                    )}
                                    {tripayMeta?.checkout_url && (
                                        <div>
                                            <a
                                                href={tripayMeta.checkout_url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider transition shadow-soft"
                                            >
                                                <span>Buka Halaman Pembayaran</span>
                                                <ExternalLink className="w-3.5 h-3.5" />
                                            </a>
                                        </div>
                                    )}
                                    <p className="text-[11px] text-slate-500">
                                        Paket akan aktif secara otomatis sesaat setelah pembayaran berhasil dikonfirmasi oleh gateway.
                                    </p>
                                </div>
                            ) : (
                                <>
                                    {/* Detail Rekening Tujuan */}
                                    <div className="p-5 rounded-[12px] bg-slate-50 border border-slate-200 space-y-4">
                                        <div className="flex items-center justify-between">
                                            <div className="flex items-center space-x-3">
                                                {bank?.logo_url ? (
                                                    <img
                                                        src={bank.logo_url}
                                                        alt={bank.bank_name}
                                                        className="w-12 h-12 rounded-button object-contain bg-white border border-slate-200 p-1.5"
                                                    />
                                                ) : (
                                                    <div className="w-12 h-12 rounded-button bg-white border border-slate-200 text-honk-blue flex items-center justify-center">
                                                        <Building2 className="w-6 h-6" />
                                                    </div>
                                                )}
                                                <div>
                                                    <span className="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">
                                                        Transfer Ke Rekening
                                                    </span>
                                                    <h3 className="text-base font-extrabold text-slate-900">
                                                        {bank?.bank_name || transaction.payment_channel}
                                                    </h3>
                                                </div>
                                            </div>
                                        </div>

                                        {bank && (
                                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                                <div className="p-3 bg-white rounded-button border border-slate-200 flex items-center justify-between">
                                                    <div>
                                                        <span className="text-[10px] uppercase font-bold text-slate-500 block">
                                                            Nomor Rekening
                                                        </span>
                                                        <span className="font-mono font-extrabold text-sm text-slate-900">
                                                            {bank.account_number}
                                                        </span>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => copyText(bank.account_number, 'rek')}
                                                        className="px-2.5 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold flex items-center space-x-1 transition"
                                                    >
                                                        {copiedField === 'rek' ? (
                                                            <>
                                                                <Check className="w-3 h-3 text-emerald-600" />
                                                                <span>Disalin</span>
                                                            </>
                                                        ) : (
                                                            <>
                                                                <Copy className="w-3 h-3" />
                                                                <span>Salin</span>
                                                            </>
                                                        )}
                                                    </button>
                                                </div>

                                                <div className="p-3 bg-white rounded-button border border-slate-200">
                                                    <span className="text-[10px] uppercase font-bold text-slate-500 block">
                                                        Atas Nama Pemilik Rekening
                                                    </span>
                                                    <span className="font-bold text-sm text-slate-900">
                                                        {bank.account_holder}
                                                    </span>
                                                    {bank.swift_code && (
                                                        <span className="block text-[11px] font-mono text-slate-500 mt-0.5">
                                                            SWIFT: {bank.swift_code}
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        )}

                                        <div className="flex items-start space-x-2 text-[11px] text-slate-600">
                                            <ShieldCheck className="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" />
                                            <span>
                                                Transfer tepat hingga 3 digit kode unik terakhir (
                                                <strong className="font-mono text-slate-900">
                                                    Rp {totalAmount.toLocaleString('id-ID')}
                                                </strong>
                                                ) lalu unggah bukti transfer di bawah ini.
                                            </span>
                                        </div>
                                    </div>

                                    {/* Form Drag & Drop Upload Bukti Pembayaran */}
                                    <form onSubmit={handleUploadProof} className="space-y-4">
                                        <div>
                                            <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                                                Unggah Bukti Pembayaran
                                            </label>

                                            <input
                                                ref={fileInputRef}
                                                type="file"
                                                accept="image/jpeg,image/png,image/jpg,image/webp"
                                                onChange={(e) => handleSelectedFile(e.target.files?.[0])}
                                                className="hidden"
                                            />

                                            {!proofPreviewUrl ? (
                                                <div
                                                    onClick={() => fileInputRef.current?.click()}
                                                    onDrop={handleDrop}
                                                    onDragOver={handleDragOver}
                                                    onDragLeave={handleDragLeave}
                                                    className={`border-2 border-dashed rounded-[16px] p-8 text-center cursor-pointer transition ${
                                                        isDragging
                                                            ? 'border-honk-blue bg-blue-50/70'
                                                            : 'border-slate-300 bg-slate-50 hover:border-honk-blue hover:bg-blue-50/30'
                                                    }`}
                                                >
                                                    <div className="w-12 h-12 rounded-full bg-white border border-slate-200 text-honk-blue flex items-center justify-center mx-auto mb-3 shadow-soft">
                                                        <Upload className="w-5 h-5" />
                                                    </div>
                                                    <p className="text-sm font-bold text-slate-800">
                                                        Seret &amp; Lepas (Drag &amp; Drop) berkas bukti transfer di sini
                                                    </p>
                                                    <p className="text-xs text-slate-500 mt-1">
                                                        atau{' '}
                                                        <span className="text-honk-blue font-bold underline">
                                                            klik untuk memilih file dari perangkat lokal
                                                        </span>
                                                    </p>
                                                    <p className="text-[11px] text-slate-400 mt-2">
                                                        Mendukung JPG, PNG, WebP (Maksimal 5 MB)
                                                    </p>
                                                </div>
                                            ) : (
                                                <div className="p-4 rounded-[16px] bg-slate-50 border border-slate-200 space-y-3">
                                                    <div className="flex items-center justify-between text-xs">
                                                        <div className="flex items-center space-x-2 text-slate-700 font-semibold truncate">
                                                            <FileImage className="w-4 h-4 text-honk-blue flex-shrink-0" />
                                                            <span className="truncate">{proofFile?.name}</span>
                                                            <span className="text-slate-400 font-mono">
                                                                ({Math.round((proofFile?.size || 0) / 1024)} KB)
                                                            </span>
                                                        </div>
                                                        <div className="flex items-center space-x-2">
                                                            <button
                                                                type="button"
                                                                onClick={() => fileInputRef.current?.click()}
                                                                className="px-2.5 py-1 rounded-button bg-white border border-slate-200 text-slate-700 font-bold hover:bg-slate-100 transition"
                                                            >
                                                                Ganti File
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    setProofFile(null);
                                                                    setProofPreviewUrl(null);
                                                                }}
                                                                className="p-1.5 rounded-button bg-rose-50 text-rose-600 hover:bg-rose-100 transition"
                                                                title="Hapus"
                                                            >
                                                                <X className="w-3.5 h-3.5" />
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <div className="flex justify-center bg-white rounded-[12px] border border-slate-200 p-3">
                                                        <img
                                                            src={proofPreviewUrl}
                                                            alt="Pratinjau Bukti Pembayaran"
                                                            className="max-h-72 object-contain rounded"
                                                        />
                                                    </div>
                                                </div>
                                            )}
                                        </div>

                                        {uploadMessage && (
                                            <div
                                                className={`p-3.5 rounded-[12px] text-xs font-semibold flex items-center space-x-2 border ${
                                                    uploadMessage.type === 'success'
                                                        ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                                        : 'bg-rose-50 border-rose-200 text-rose-800'
                                                }`}
                                            >
                                                {uploadMessage.type === 'success' ? (
                                                    <CheckCircle2 className="w-4 h-4 text-emerald-600 flex-shrink-0" />
                                                ) : (
                                                    <AlertCircle className="w-4 h-4 text-rose-600 flex-shrink-0" />
                                                )}
                                                <span>{uploadMessage.text}</span>
                                            </div>
                                        )}

                                        <div className="pt-2 flex items-center justify-end space-x-3">
                                            <Link
                                                href="/billing"
                                                className="px-4 py-2.5 text-xs font-bold uppercase text-slate-600 hover:text-slate-900 transition"
                                            >
                                                Batal
                                            </Link>
                                            <button
                                                type="submit"
                                                disabled={isUploading || !proofFile}
                                                className="inline-flex items-center space-x-2 px-6 py-3 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                                            >
                                                {isUploading ? (
                                                    <>
                                                        <Loader2 className="w-4 h-4 animate-spin" />
                                                        <span>Mengirim Bukti...</span>
                                                    </>
                                                ) : (
                                                    <>
                                                        <Upload className="w-4 h-4" />
                                                        <span>Kirim Bukti Pembayaran</span>
                                                    </>
                                                )}
                                            </button>
                                        </div>
                                    </form>
                                </>
                            )}
                        </div>
                    </>
                )}
            </div>
        </DashboardLayout>
    );
}
