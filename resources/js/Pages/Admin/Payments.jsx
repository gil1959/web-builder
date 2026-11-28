import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import StatusBadge from '../../Components/StatusBadge';
import Modal from '../../Components/Modal';
import axios from 'axios';
import {
    CheckSquare,
    Eye,
    Settings,
    CheckCircle2,
    XCircle,
    AlertTriangle,
    Loader2,
    Zap,
} from 'lucide-react';

const REJECT_PRESETS = [
    'Nominal transfer tidak sesuai dengan jumlah tagihan + kode unik.',
    'Bukti transfer buram, terpotong, atau tidak terbaca dengan jelas.',
    'Mutasi dana belum masuk ke rekening tujuan kami.',
    'Rekening pengirim / tanggal transaksi tidak valid.',
];

export default function Payments({ transactions: initialTransactions = [] }) {
    const [transactions, setTransactions] = useState(initialTransactions);
    const [processingId, setProcessingId] = useState(null);
    const [alertMsg, setAlertMsg] = useState(null);
    const [proofModalTx, setProofModalTx] = useState(null);

    // Modal Konfirmasi Persetujuan & Penolakan
    const [approveConfirmTx, setApproveConfirmTx] = useState(null);
    const [rejectModalTx, setRejectModalTx] = useState(null);
    const [rejectReason, setRejectReason] = useState('');
    const [rejectError, setRejectError] = useState(null);

    const confirmApprove = async () => {
        if (!approveConfirmTx) return;
        const txId = approveConfirmTx.id;
        setProcessingId(txId);
        setAlertMsg(null);

        try {
            const res = await axios.post(`/admin/payments/${txId}/approve`, {
                notes: 'Disetujui manual oleh Administrator.',
            });
            const data = res.data;
            if (data.status === 'success') {
                setTransactions((prev) =>
                    prev.map((t) =>
                        t.id === txId
                            ? data.transaction || { ...t, status: 'paid' }
                            : t
                    )
                );
                setApproveConfirmTx(null);
                setAlertMsg({
                    type: 'success',
                    text: 'Transaksi pembayaran berhasil disetujui. Paket dan kredit pengguna langsung aktif.',
                });
            } else {
                setAlertMsg({
                    type: 'error',
                    text: data.message || 'Gagal menyetujui transaksi.',
                });
            }
        } catch (err) {
            setAlertMsg({
                type: 'error',
                text: err.response?.data?.message || 'Koneksi jaringan terputus saat menyetujui transaksi.',
            });
        } finally {
            setProcessingId(null);
        }
    };

    const openRejectModal = (tx) => {
        setRejectReason('');
        setRejectError(null);
        setRejectModalTx(tx);
    };

    const confirmReject = async (e) => {
        e.preventDefault();
        if (!rejectModalTx) return;
        const trimmed = rejectReason.trim();
        if (!trimmed) {
            setRejectError('Alasan penolakan wajib diisi agar pengguna mengetahui penyebabnya.');
            return;
        }

        const txId = rejectModalTx.id;
        setProcessingId(txId);
        setAlertMsg(null);
        setRejectError(null);

        try {
            const res = await axios.post(`/admin/payments/${txId}/reject`, {
                reason: trimmed,
            });
            const data = res.data;
            if (data.status === 'success') {
                setTransactions((prev) =>
                    prev.map((t) =>
                        t.id === txId
                            ? data.transaction || { ...t, status: 'rejected', admin_notes: trimmed }
                            : t
                    )
                );
                setRejectModalTx(null);
                setRejectReason('');
                setAlertMsg({
                    type: 'success',
                    text: 'Transaksi telah ditolak dengan alasan tercatat.',
                });
            } else {
                setRejectError(data.message || 'Gagal menolak transaksi.');
            }
        } catch (err) {
            setRejectError(
                err.response?.data?.message || 'Terjadi kendala saat menolak transaksi.'
            );
        } finally {
            setProcessingId(null);
        }
    };

    return (
        <DashboardLayout activeTab="payments" isAdmin={true} pageTitle="Persetujuan Pembayaran">
            <Head title="Admin | Persetujuan Pembayaran Pengguna" />

            <div className="space-y-6">
                {/* Header Persetujuan */}
                <div className="p-6 rounded-[16px] bg-white border border-slate-200/90 shadow-soft flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div className="flex items-center space-x-3">
                        <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center shadow-soft">
                            <CheckSquare className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-lg font-bold text-slate-900 tracking-tight">
                                Antrean Verifikasi &amp; Status Pembayaran Pengguna
                            </h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Periksa mutasi rekening bank serta bukti transfer manual sebelum menyetujui atau menolak transaksi pelanggan.
                            </p>
                        </div>
                    </div>

                    <Link
                        href="/admin/settings/general?tab=payment"
                        className="inline-flex items-center space-x-2 px-4 py-2.5 rounded-button bg-slate-100 text-slate-800 hover:bg-slate-200 text-xs font-semibold transition self-start sm:self-auto"
                    >
                        <Settings className="w-4 h-4 text-honk-blue" />
                        <span>Pengaturan Rekening &amp; TriPay</span>
                    </Link>
                </div>

                {/* Notifikasi Alert */}
                {alertMsg && (
                    <div
                        className={`p-4 rounded-[12px] text-xs font-semibold border flex items-center space-x-2 ${alertMsg.type === 'success'
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                : 'bg-rose-50 border-rose-200 text-rose-800'
                            }`}
                    >
                        {alertMsg.type === 'success' ? (
                            <CheckCircle2 className="w-4 h-4 text-emerald-600 flex-shrink-0" />
                        ) : (
                            <XCircle className="w-4 h-4 text-rose-600 flex-shrink-0" />
                        )}
                        <span>{alertMsg.text}</span>
                    </div>
                )}

                {/* Tabel Transaksi Pembayaran */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] shadow-soft overflow-hidden">
                    {transactions.length === 0 ? (
                        <div className="p-12 text-center text-slate-500 text-xs">
                            Tidak ada transaksi pembayaran yang memerlukan penanganan saat ini.
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-xs text-slate-700">
                                <thead className="bg-slate-50 text-slate-700 uppercase text-[11px] font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="p-4">Faktur / Referensi</th>
                                        <th className="p-4">Pengguna</th>
                                        <th className="p-4">Paket Tujuan</th>
                                        <th className="p-4">Metode</th>
                                        <th className="p-4">Total Transfer</th>
                                        <th className="p-4">Bukti Bayar</th>
                                        <th className="p-4">Status</th>
                                        <th className="p-4">Waktu Pemesanan</th>
                                        <th className="p-4 text-right">Tindakan Admin</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {transactions.map((tx) => {
                                        const isTripay = tx.payment_type === 'tripay';
                                        const isWaitingManual =
                                            !isTripay &&
                                            (tx.status === 'waiting_verification' ||
                                                tx.status === 'pending' ||
                                                tx.status === 'unpaid');
                                        const isBusy = processingId === tx.id;
                                        const total = tx.total_amount || tx.amount || 0;

                                        return (
                                            <tr key={tx.id} className="hover:bg-slate-50/70 transition">
                                                <td className="p-4 font-mono font-bold text-honk-blue">
                                                    {tx.invoice_number || tx.reference_id || `TRX${tx.id}`}
                                                </td>
                                                <td className="p-4">
                                                    <p className="font-bold text-slate-900">{tx.user ? tx.user.name : 'Pengguna'}</p>
                                                    <p className="text-[11px] text-slate-500">{tx.user ? tx.user.email : ''}</p>
                                                </td>
                                                <td className="p-4 font-semibold text-slate-900">
                                                    {tx.plan ? tx.plan.name : 'Paket'}
                                                </td>
                                                <td className="p-4 uppercase text-[11px] font-semibold text-slate-600">
                                                    {isTripay
                                                        ? `TriPay (${tx.payment_channel || 'QRIS'})`
                                                        : tx.payment_channel || 'Manual'}
                                                </td>
                                                <td className="p-4 font-bold text-slate-900 font-mono">
                                                    Rp {Number(total).toLocaleString('id-ID')}
                                                </td>
                                                <td className="p-4">
                                                    {tx.payment_proof_path ? (
                                                        <button
                                                            onClick={() => setProofModalTx(tx)}
                                                            className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-button bg-blue-50 text-honk-blue border border-blue-200 text-[11px] font-bold hover:bg-blue-100 transition"
                                                        >
                                                            <Eye className="w-3.5 h-3.5" />
                                                            <span>Lihat Bukti</span>
                                                        </button>
                                                    ) : (
                                                        <span className="text-[11px] text-slate-400 font-mono">
                                                            {isTripay ? 'Otomatis' : 'Belum Unggah'}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="p-4 space-y-1">
                                                    <StatusBadge
                                                        status={tx.status}
                                                        label={
                                                            tx.status === 'waiting_verification'
                                                                ? 'Menunggu Verifikasi'
                                                                : tx.status === 'paid'
                                                                    ? 'Lunas'
                                                                    : undefined
                                                        }
                                                    />
                                                    {tx.status === 'rejected' && tx.admin_notes && (
                                                        <p className="text-[11px] text-rose-700 max-w-xs">
                                                            Alasan: {tx.admin_notes}
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="p-4 text-slate-500">
                                                    {new Date(tx.created_at).toLocaleString('id-ID')}
                                                </td>
                                                <td className="p-4 text-right">
                                                    {isTripay ? (
                                                        <span className="inline-flex items-center space-x-1 text-[11px] font-bold text-honk-blue bg-blue-50 px-2.5 py-1 rounded-button border border-blue-200">
                                                            <Zap className="w-3 h-3" />
                                                            <span>Otomatis (TriPay)</span>
                                                        </span>
                                                    ) : isWaitingManual ? (
                                                        <div className="flex items-center justify-end space-x-2">
                                                            <button
                                                                onClick={() => setApproveConfirmTx(tx)}
                                                                disabled={isBusy}
                                                                className="px-3.5 py-1.5 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                                                            >
                                                                Setujui
                                                            </button>
                                                            <button
                                                                onClick={() => openRejectModal(tx)}
                                                                disabled={isBusy}
                                                                className="px-3.5 py-1.5 rounded-button bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 font-bold text-xs uppercase tracking-wider transition disabled:opacity-50"
                                                            >
                                                                Tolak
                                                            </button>
                                                        </div>
                                                    ) : (
                                                        <span className="text-slate-400 text-[11px] font-semibold">
                                                            Selesai Ditinjau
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

            {/* Modal Penampil Bukti Transfer Gambar */}
            <Modal
                isOpen={proofModalTx !== null}
                onClose={() => setProofModalTx(null)}
                title={`Bukti Pembayaran: ${proofModalTx?.invoice_number || ''}`}
                maxWidth="max-w-xl"
            >
                {proofModalTx && (
                    <div className="space-y-4 text-xs">
                        <div className="p-3 bg-slate-50 rounded-button border border-slate-200/80 flex items-center justify-between">
                            <div>
                                <p className="text-slate-500">Pengirim:</p>
                                <p className="font-bold text-slate-900 text-sm">{proofModalTx.user?.name}</p>
                            </div>
                            <div className="text-right">
                                <p className="text-slate-500">Total Ditagihkan:</p>
                                <p className="font-mono font-bold text-honk-blue text-sm">
                                    Rp {Number(proofModalTx.total_amount || proofModalTx.amount || 0).toLocaleString('id-ID')}
                                </p>
                            </div>
                        </div>

                        <div className="p-2 bg-slate-100 rounded-button border border-slate-200 flex justify-center">
                            <img
                                src={`/storage/${proofModalTx.payment_proof_path}`}
                                alt="Struk Bukti Bayar"
                                className="max-h-96 object-contain rounded"
                            />
                        </div>

                        <div className="pt-4 flex items-center justify-between border-t border-slate-200">
                            <span className="text-slate-500 text-[11px]">
                                Pastikan nominal dan digit kode unik sesuai dengan mutasi rekening.
                            </span>
                            <div className="flex space-x-2">
                                <button
                                    onClick={() => {
                                        const tx = proofModalTx;
                                        setProofModalTx(null);
                                        openRejectModal(tx);
                                    }}
                                    className="px-3.5 py-1.5 rounded-button bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 font-bold text-xs uppercase"
                                >
                                    Tolak
                                </button>
                                <button
                                    onClick={() => {
                                        const tx = proofModalTx;
                                        setProofModalTx(null);
                                        setApproveConfirmTx(tx);
                                    }}
                                    className="px-4 py-1.5 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs uppercase shadow-soft"
                                >
                                    Setujui Sekarang
                                </button>
                            </div>
                        </div>
                    </div>
                )}
            </Modal>

            {/* Modal Konfirmasi Persetujuan Pembayaran */}
            <Modal
                isOpen={approveConfirmTx !== null}
                onClose={() => setApproveConfirmTx(null)}
                title="Konfirmasi Persetujuan Pembayaran"
                maxWidth="max-w-md"
            >
                {approveConfirmTx && (
                    <div className="space-y-4 text-xs">
                        <div className="p-4 rounded-[12px] bg-emerald-50 border border-emerald-200 flex items-start space-x-3">
                            <CheckCircle2 className="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" />
                            <div className="space-y-1 text-emerald-900">
                                <p className="font-bold text-sm">Aktifkan Paket Langganan Pengguna?</p>
                                <p className="leading-relaxed">
                                    Pastikan dana telah masuk ke rekening tujuan sesuai nominal unik faktur.
                                </p>
                            </div>
                        </div>

                        <div className="p-4 rounded-[12px] bg-slate-50 border border-slate-200 space-y-2">
                            <div className="flex justify-between">
                                <span className="text-slate-500">Faktur</span>
                                <span className="font-mono font-bold text-slate-900">
                                    {approveConfirmTx.invoice_number}
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-slate-500">Pengguna</span>
                                <span className="font-bold text-slate-900">
                                    {approveConfirmTx.user?.name} ({approveConfirmTx.user?.email})
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-slate-500">Paket</span>
                                <span className="font-bold text-honk-blue">
                                    {approveConfirmTx.plan?.name || '-'}
                                </span>
                            </div>
                            <div className="flex justify-between border-t border-slate-200 pt-2">
                                <span className="text-slate-500 font-bold">Nominal Transfer</span>
                                <span className="font-mono font-extrabold text-slate-900">
                                    Rp {Number(approveConfirmTx.total_amount || approveConfirmTx.amount || 0).toLocaleString('id-ID')}
                                </span>
                            </div>
                        </div>

                        <div className="pt-2 flex items-center justify-end space-x-3">
                            <button
                                type="button"
                                onClick={() => setApproveConfirmTx(null)}
                                className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900 transition"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={confirmApprove}
                                disabled={processingId === approveConfirmTx.id}
                                className="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                {processingId === approveConfirmTx.id ? (
                                    <>
                                        <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                        <span>Memproses...</span>
                                    </>
                                ) : (
                                    <>
                                        <CheckCircle2 className="w-3.5 h-3.5" />
                                        <span>Ya, Setujui &amp; Aktifkan</span>
                                    </>
                                )}
                            </button>
                        </div>
                    </div>
                )}
            </Modal>

            {/* Modal Konfirmasi Penolakan + Alasan Penolakan */}
            <Modal
                isOpen={rejectModalTx !== null}
                onClose={() => setRejectModalTx(null)}
                title={`Tolak Pembayaran: ${rejectModalTx?.invoice_number || ''}`}
                maxWidth="max-w-md"
            >
                {rejectModalTx && (
                    <form onSubmit={confirmReject} className="space-y-4 text-xs">
                        <div className="p-3.5 rounded-[12px] bg-rose-50 border border-rose-200 flex items-start space-x-2.5 text-rose-900">
                            <AlertTriangle className="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" />
                            <div>
                                <p className="font-bold">Konfirmasi Penolakan Transaksi</p>
                                <p className="text-[11px] mt-0.5">
                                    Keterangan alasan penolakan akan ditampilkan kepada pengguna pada riwayat tagihan mereka.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Pilihan Cepat Alasan
                            </label>
                            <div className="flex flex-wrap gap-1.5">
                                {REJECT_PRESETS.map((preset, idx) => (
                                    <button
                                        key={idx}
                                        type="button"
                                        onClick={() => setRejectReason(preset)}
                                        className="px-2.5 py-1 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-medium transition text-left"
                                    >
                                        {preset}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Alasan Penolakan (Wajib Diisi)
                            </label>
                            <textarea
                                rows="3"
                                value={rejectReason}
                                onChange={(e) => setRejectReason(e.target.value)}
                                placeholder="Tuliskan alasan penolakan yang jelas untuk pengguna..."
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-rose-500"
                            />
                        </div>

                        {rejectError && (
                            <p className="text-rose-700 font-semibold">{rejectError}</p>
                        )}

                        <div className="pt-2 flex items-center justify-end space-x-3 border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => setRejectModalTx(null)}
                                className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900 transition"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={processingId === rejectModalTx.id}
                                className="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-button bg-rose-600 hover:bg-rose-700 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                {processingId === rejectModalTx.id ? (
                                    <>
                                        <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                        <span>Menolak...</span>
                                    </>
                                ) : (
                                    <>
                                        <XCircle className="w-3.5 h-3.5" />
                                        <span>Ya, Tolak Pembayaran</span>
                                    </>
                                )}
                            </button>
                        </div>
                    </form>
                )}
            </Modal>
        </DashboardLayout>
    );
}
