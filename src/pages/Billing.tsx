import React, { useState } from 'react';
import {
  CreditCard,
  QrCode,
  Building,
  CheckCircle2,
  Clock,
  Sparkles,
  Upload,
  ArrowRight,
  ShieldCheck,
  Copy,
} from 'lucide-react';
import { Plan, User, BankAccount, Transaction } from '../types';
import { StatusBadge } from '../components/StatusBadge';
import { Modal } from '../components/Modal';

interface BillingProps {
  user: User;
  plans: Plan[];
  bankAccounts: BankAccount[];
  transactions: Transaction[];
  onCreateTransaction: (
    planId: number,
    paymentType: 'tripay' | 'manual_transfer',
    paymentChannel: string,
    bankAccountId?: number
  ) => Transaction;
  onApproveTransaction: (id: number) => void;
  onUpgradeUserPro: () => void;
}

export const Billing: React.FC<BillingProps> = ({
  user,
  plans,
  bankAccounts,
  transactions,
  onCreateTransaction,
  onApproveTransaction,
  onUpgradeUserPro,
}) => {
  const [selectedPlanForCheckout, setSelectedPlanForCheckout] = useState<Plan | null>(null);
  const [paymentMethod, setPaymentMethod] = useState<'tripay' | 'manual_transfer'>('tripay');
  const [tripayChannel, setTripayChannel] = useState<'QRIS' | 'BCAVA' | 'BRIVA' | 'MANDIRIVA'>('QRIS');
  const [selectedBankId, setSelectedBankId] = useState<number>(bankAccounts[0]?.id || 1);
  const [activeInvoice, setActiveInvoice] = useState<Transaction | null>(null);
  const [proofImageUploaded, setProofImageUploaded] = useState(false);
  const [copyNotice, setCopyNotice] = useState<string | null>(null);

  const handleStartCheckout = (plan: Plan) => {
    if (plan.price === 0) {
      alert('Anda saat ini telah terdaftar pada paket ini.');
      return;
    }
    setSelectedPlanForCheckout(plan);
    setActiveInvoice(null);
    setProofImageUploaded(false);
  };

  const handleConfirmOrder = () => {
    if (!selectedPlanForCheckout) return;

    const channelName =
      paymentMethod === 'tripay'
        ? `TriPay ${tripayChannel}`
        : `Transfer Manual ${bankAccounts.find((b) => b.id === selectedBankId)?.bank_name || 'Bank'}`;

    const tx = onCreateTransaction(
      selectedPlanForCheckout.id,
      paymentMethod,
      channelName,
      paymentMethod === 'manual_transfer' ? selectedBankId : undefined
    );

    setActiveInvoice(tx);
  };

  const handleSimulateTripaySuccess = () => {
    if (!activeInvoice) return;
    onApproveTransaction(activeInvoice.id);
    setActiveInvoice((prev) => (prev ? { ...prev, status: 'paid' } : null));
    alert('Simulasi Webhook TriPay Berhasil : Pembayaran terverifikasi dan paket aktif!');
  };

  const handleCopyText = (text: string, label: string) => {
    navigator.clipboard.writeText(text);
    setCopyNotice(label);
    setTimeout(() => setCopyNotice(null), 2000);
  };

  const selectedBank = bankAccounts.find((b) => b.id === selectedBankId) || bankAccounts[0];

  return (
    <div className="space-y-8">
      {/* Pilihan Paket Langganan */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
        {plans.map((plan) => {
          const isPro = plan.slug === 'pro_monthly';
          return (
            <div
              key={plan.id}
              className={`bg-white rounded-panel p-6 shadow-sm flex flex-col justify-between transition relative border ${
                isPro ? 'border-blue-600 ring-1 ring-blue-600' : 'border-slate-200'
              }`}
            >
              {isPro && (
                <div className="absolute -top-3 left-6 bg-blue-600 text-white text-[10px] font-bold px-2.5 py-0.5 rounded-button uppercase tracking-wider">
                  Rekomendasi Utama
                </div>
              )}

              <div>
                <h3 className="text-base font-extrabold text-slate-900">{plan.name}</h3>
                <div className="mt-3 flex items-baseline">
                  <span className="text-2xl font-extrabold text-slate-900">
                    {plan.price === 0 ? 'Gratis' : `Rp ${plan.price.toLocaleString('id-ID')}`}
                  </span>
                  {plan.duration_days && (
                    <span className="ml-1 text-xs text-slate-500">/ {plan.duration_days} Hari</span>
                  )}
                </div>
                <p className="text-xs text-blue-600 font-semibold mt-1">
                  Bonus Kredit : {plan.ai_credits_bonus.toLocaleString('id-ID')} Token
                </p>

                <div className="mt-5 pt-4 border-t border-slate-100 space-y-2.5">
                  {plan.features.map((feat, idx) => (
                    <div key={idx} className="flex items-start space-x-2 text-xs text-slate-700">
                      <CheckCircle2 className="w-3.5 h-3.5 text-blue-600 flex-shrink-0 mt-0.5" />
                      <span>{feat}</span>
                    </div>
                  ))}
                </div>
              </div>

              <div className="mt-6 pt-4 border-t border-slate-100">
                <button
                  onClick={() => handleStartCheckout(plan)}
                  className={`w-full py-2.5 rounded-button text-xs font-bold transition flex items-center justify-center space-x-1.5 ${
                    isPro
                      ? 'bg-blue-600 hover:bg-blue-700 text-white shadow-soft'
                      : 'bg-slate-100 hover:bg-slate-200 text-slate-800'
                  }`}
                >
                  <span>{plan.price === 0 ? 'Sedang Digunakan' : 'Beli Paket Ini'}</span>
                  {plan.price > 0 && <ArrowRight className="w-3.5 h-3.5" />}
                </button>
              </div>
            </div>
          );
        })}
      </div>

      {/* Tabel Riwayat Transaksi */}
      <div className="bg-white rounded-panel p-6 border border-slate-200 shadow-sm space-y-4">
        <div>
          <h2 className="text-base font-extrabold text-slate-900 tracking-tight">
            Riwayat Transaksi Penagihan
          </h2>
          <p className="text-xs text-slate-500 mt-0.5">
            Daftar semua pembayaran melalui TriPay otomatis dan Transfer Bank Manual.
          </p>
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs text-slate-700">
            <thead className="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
              <tr>
                <th className="py-3 px-4">Nomor Faktur</th>
                <th className="py-3 px-4">Metode Bayar</th>
                <th className="py-3 px-4">Total Tagihan</th>
                <th className="py-3 px-4">Status</th>
                <th className="py-3 px-4">Tanggal Buat</th>
                <th className="py-3 px-4">Keterangan</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100 font-medium">
              {transactions.map((tx) => (
                <tr key={tx.id} className="hover:bg-slate-50/60 transition">
                  <td className="py-3 px-4 font-mono font-bold text-slate-900">{tx.invoice_number}</td>
                  <td className="py-3 px-4">{tx.payment_channel}</td>
                  <td className="py-3 px-4 font-bold text-slate-900">
                    Rp {tx.total_amount.toLocaleString('id-ID')}
                  </td>
                  <td className="py-3 px-4">
                    <StatusBadge status={tx.status} size="sm" />
                  </td>
                  <td className="py-3 px-4 text-slate-500">{tx.created_at}</td>
                  <td className="py-3 px-4 text-slate-600 text-[11px]">
                    {tx.admin_notes || (tx.status === 'paid' ? 'Lunas' : 'Menunggu')}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      {/* MODAL CHECKOUT & PEMBAYARAN GANDA */}
      {selectedPlanForCheckout && (
        <Modal
          isOpen={!!selectedPlanForCheckout}
          onClose={() => setSelectedPlanForCheckout(null)}
          title={`Proses Pembayaran : ${selectedPlanForCheckout.name}`}
          maxWidth="lg"
        >
          {!activeInvoice ? (
            <div className="space-y-5">
              <div className="bg-slate-50 p-4 rounded-button border border-slate-200 space-y-1">
                <span className="text-[11px] text-slate-500 font-medium">Rincian Paket</span>
                <p className="font-extrabold text-slate-900 text-sm">
                  {selectedPlanForCheckout.name} (
                  {selectedPlanForCheckout.price === 0
                    ? 'Gratis'
                    : `Rp ${selectedPlanForCheckout.price.toLocaleString('id-ID')}`}
                  )
                </p>
                <p className="text-xs text-blue-600 font-semibold">
                  Bonus Token : {selectedPlanForCheckout.ai_credits_bonus.toLocaleString('id-ID')} Kredit
                </p>
              </div>

              <div>
                <label className="text-xs font-bold text-slate-800 block mb-2 uppercase tracking-wider">
                  Pilih Saluran Pembayaran
                </label>
                <div className="grid grid-cols-2 gap-3">
                  <div
                    onClick={() => setPaymentMethod('tripay')}
                    className={`p-3.5 rounded-button cursor-pointer transition border ${
                      paymentMethod === 'tripay'
                        ? 'border-blue-600 bg-blue-50/60 text-blue-900'
                        : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700'
                    }`}
                  >
                    <div className="flex items-center space-x-2">
                      <QrCode className="w-4 h-4 text-blue-600" />
                      <span className="font-bold text-xs">TriPay Otomatis</span>
                    </div>
                    <p className="text-[11px] text-slate-500 mt-1">
                      QRIS Instan & Virtual Account tanpa upload bukti.
                    </p>
                  </div>

                  <div
                    onClick={() => setPaymentMethod('manual_transfer')}
                    className={`p-3.5 rounded-button cursor-pointer transition border ${
                      paymentMethod === 'manual_transfer'
                        ? 'border-blue-600 bg-blue-50/60 text-blue-900'
                        : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700'
                    }`}
                  >
                    <div className="flex items-center space-x-2">
                      <Building className="w-4 h-4 text-blue-600" />
                      <span className="font-bold text-xs">Transfer Bank Manual</span>
                    </div>
                    <p className="text-[11px] text-slate-500 mt-1">
                      Rekening BCA, Mandiri, BRI, BNI dengan kode unik.
                    </p>
                  </div>
                </div>
              </div>

              {paymentMethod === 'tripay' && (
                <div className="space-y-2">
                  <label className="text-xs font-bold text-slate-700 block">Metode TriPay</label>
                  <div className="grid grid-cols-2 gap-2">
                    {['QRIS', 'BCAVA', 'BRIVA', 'MANDIRIVA'].map((ch) => (
                      <button
                        key={ch}
                        type="button"
                        onClick={() => setTripayChannel(ch as any)}
                        className={`py-2 px-3 text-xs font-semibold rounded-button text-left border ${
                          tripayChannel === ch
                            ? 'border-blue-600 bg-blue-50 text-blue-800'
                            : 'border-slate-200 text-slate-700 hover:bg-slate-50'
                        }`}
                      >
                        {ch === 'QRIS' ? 'QRIS (Semua E-Wallet)' : `${ch.replace('VA', '')} Virtual Account`}
                      </button>
                    ))}
                  </div>
                </div>
              )}

              {paymentMethod === 'manual_transfer' && (
                <div className="space-y-2">
                  <label className="text-xs font-bold text-slate-700 block">Pilih Rekening Tujuan</label>
                  <select
                    value={selectedBankId}
                    onChange={(e) => setSelectedBankId(Number(e.target.value))}
                    className="w-full px-3 py-2 border border-slate-200 rounded-button text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-blue-600"
                  >
                    {bankAccounts.map((b) => (
                      <option key={b.id} value={b.id}>
                        {b.bank_name} : {b.account_number} ({b.account_holder})
                      </option>
                    ))}
                  </select>
                </div>
              )}

              <div className="pt-4 border-t border-slate-100 flex justify-end space-x-2">
                <button
                  type="button"
                  onClick={() => setSelectedPlanForCheckout(null)}
                  className="px-4 py-2 bg-slate-100 text-slate-700 font-semibold text-xs rounded-button"
                >
                  Batal
                </button>
                <button
                  type="button"
                  onClick={handleConfirmOrder}
                  className="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-button shadow-soft flex items-center space-x-1"
                >
                  <span>Lanjutkan ke Pembayaran</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              </div>
            </div>
          ) : (
            <div className="space-y-5">
              <div className="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                  <span className="text-[10px] text-slate-500 font-medium">Nomor Tagihan</span>
                  <p className="font-mono font-bold text-slate-900 text-xs">
                    {activeInvoice.invoice_number}
                  </p>
                </div>
                <StatusBadge status={activeInvoice.status} size="sm" />
              </div>

              {activeInvoice.payment_type === 'tripay' ? (
                <div className="space-y-4">
                  <div className="bg-slate-50 p-4 rounded-button text-center space-y-3 border border-slate-200">
                    <span className="text-xs font-bold text-slate-700 block">
                      Pindai Kode QRIS Melalui Aplikasi M-Banking atau Dompet Digital
                    </span>

                    <div className="w-48 h-48 mx-auto bg-white p-3 rounded-button border border-slate-200 flex flex-col items-center justify-center shadow-sm">
                      <div className="w-full h-full bg-slate-900 flex flex-col items-center justify-center rounded-button text-white p-2 text-center">
                        <QrCode className="w-24 h-24 text-white" />
                        <span className="text-[10px] font-mono text-honk-yellow mt-1">QRIS RESMI TRIPAY</span>
                      </div>
                    </div>

                    <div className="space-y-1">
                      <span className="text-xs text-slate-500">Total Nominal Tagihan</span>
                      <p className="text-xl font-extrabold text-blue-600">
                        Rp {activeInvoice.total_amount.toLocaleString('id-ID')}
                      </p>
                    </div>
                  </div>

                  <div className="bg-blue-50 border border-blue-200 p-3 rounded-button text-xs text-blue-900 space-y-2">
                    <p className="font-semibold">Simulasi Webhook TriPay Otomatis :</p>
                    <p className="text-[11px] text-blue-700">
                      Tekan tombol simulasi di bawah untuk menguji penerimaan callback TriPay dan aktivasi instan:
                    </p>
                    <button
                      type="button"
                      onClick={handleSimulateTripaySuccess}
                      className="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-button transition"
                    >
                      Simulasikan Notifikasi Pembayaran Berhasil
                    </button>
                  </div>
                </div>
              ) : (
                <div className="space-y-4">
                  <div className="bg-slate-50 p-4 rounded-button space-y-3 border border-slate-200">
                    <span className="text-xs font-bold text-slate-800 block uppercase tracking-wider">
                      Instruksi Transfer Bank Resmi
                    </span>

                    <div className="bg-white p-3 rounded-button border border-slate-200 space-y-2 text-xs">
                      <div className="flex justify-between items-center">
                        <span className="text-slate-500">Nama Bank</span>
                        <span className="font-bold text-slate-900">{selectedBank.bank_name}</span>
                      </div>
                      <div className="flex justify-between items-center">
                        <span className="text-slate-500">Nomor Rekening</span>
                        <div className="flex items-center space-x-1.5">
                          <span className="font-mono font-bold text-blue-600 text-sm">
                            {selectedBank.account_number}
                          </span>
                          <button
                            onClick={() => handleCopyText(selectedBank.account_number, 'Rekening')}
                            className="p-1 hover:bg-slate-100 rounded-button text-slate-500"
                          >
                            <Copy className="w-3.5 h-3.5" />
                          </button>
                        </div>
                      </div>
                      <div className="flex justify-between items-center">
                        <span className="text-slate-500">Pemilik Rekening</span>
                        <span className="font-bold text-slate-900">{selectedBank.account_holder}</span>
                      </div>
                    </div>

                    <div className="bg-amber-50 border border-amber-200 p-3 rounded-button space-y-1 text-xs text-amber-900">
                      <span className="font-bold block">PENTING : Transfer Sesuai Kode Unik 3 Digit</span>
                      <p className="text-sm font-extrabold text-amber-800 font-mono">
                        Rp {activeInvoice.total_amount.toLocaleString('id-ID')}
                      </p>
                      <p className="text-[11px] text-amber-700">
                        Pastikan 3 digit terakhir ({activeInvoice.unique_code}) sesuai untuk mempercepat proses persetujuan verifikasi oleh admin.
                      </p>
                    </div>

                    <div className="pt-2">
                      <label className="text-xs font-bold text-slate-800 block mb-1">
                        Unggah Bukti Transfer
                      </label>
                      <div
                        onClick={() => setProofImageUploaded(true)}
                        className={`p-4 border-2 border-dashed rounded-button text-center cursor-pointer transition ${
                          proofImageUploaded
                            ? 'border-emerald-500 bg-emerald-50/50 text-emerald-800'
                            : 'border-slate-300 hover:border-blue-500 bg-white text-slate-600'
                        }`}
                      >
                        {proofImageUploaded ? (
                          <div className="flex items-center justify-center space-x-2 text-xs font-bold">
                            <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                            <span>Bukti transfer berhasil dipilih (struk_transfer.jpg)</span>
                          </div>
                        ) : (
                          <div className="flex flex-col items-center space-x-2 text-xs">
                            <Upload className="w-5 h-5 text-slate-400 mb-1" />
                            <span className="font-semibold">Klik untuk memilih berkas bukti transfer gambar</span>
                            <span className="text-[10px] text-slate-400 mt-0.5">Format JPG, PNG, atau PDF</span>
                          </div>
                        )}
                      </div>
                    </div>
                  </div>
                </div>
              )}

              <div className="pt-3 border-t border-slate-100 flex justify-end">
                <button
                  type="button"
                  onClick={() => setSelectedPlanForCheckout(null)}
                  className="px-5 py-2 bg-slate-800 text-white font-bold text-xs rounded-button hover:bg-slate-700 transition"
                >
                  Tutup Jendela Pembayaran
                </button>
              </div>
            </div>
          )}
        </Modal>
      )}
    </div>
  );
};
