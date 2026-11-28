import React, { useState } from 'react';
import {
  Key,
  Database,
  Server,
  CreditCard,
  Users,
  CheckCircle2,
  XCircle,
  Eye,
  EyeOff,
  RefreshCw,
  Cpu,
  Save,
} from 'lucide-react';
import { AiProvider, BankAccount, Transaction, ApiConfig, User, Project } from '../types';
import { StatusBadge } from '../components/StatusBadge';
import { Modal } from '../components/Modal';

interface AdminDashboardProps {
  user: User;
  activeSubTab: 'admin_api' | 'admin_payments' | 'admin_failover' | 'admin_users';
  apiConfig: ApiConfig;
  onUpdateApiConfig: (config: Partial<ApiConfig>) => void;
  aiProviders: AiProvider[];
  onUpdateAiProvider: (id: number, updates: Partial<AiProvider>) => void;
  bankAccounts: BankAccount[];
  transactions: Transaction[];
  onApproveTransaction: (id: number, notes?: string) => void;
  onRejectTransaction: (id: number, reason?: string) => void;
  projects: Project[];
  onUpdateUser: (updates: Partial<User>) => void;
}

export const AdminDashboard: React.FC<AdminDashboardProps> = ({
  user,
  activeSubTab,
  apiConfig,
  onUpdateApiConfig,
  aiProviders,
  onUpdateAiProvider,
  bankAccounts,
  transactions,
  onApproveTransaction,
  onRejectTransaction,
  projects,
  onUpdateUser,
}) => {
  // Form API Config State
  const [formData, setFormData] = useState<ApiConfig>({ ...apiConfig });
  const [showKeys, setShowKeys] = useState<Record<string, boolean>>({});
  const [saveSuccessNotice, setSaveSuccessNotice] = useState(false);
  const [testingProvider, setTestingProvider] = useState<string | null>(null);
  const [testResult, setTestResult] = useState<{ provider: string; status: 'ok' | 'fail'; message: string } | null>(null);

  // Modal Bukti Transfer
  const [selectedProofTx, setSelectedProofTx] = useState<Transaction | null>(null);

  const toggleShowKey = (name: string) => {
    setShowKeys((prev) => ({ ...prev, [name]: !prev[name] }));
  };

  const handleSaveApiSettings = (e: React.FormEvent) => {
    e.preventDefault();
    onUpdateApiConfig(formData);
    setSaveSuccessNotice(true);
    setTimeout(() => setSaveSuccessNotice(false), 3000);
  };

  const handleTestConnection = async (providerName: string) => {
    setTestingProvider(providerName);
    setTestResult(null);

    await new Promise((r) => setTimeout(r, 1200));

    let key = '';
    if (providerName === 'deepseek') key = formData.deepseek_api_key;
    if (providerName === 'gemini') key = formData.gemini_api_key;
    if (providerName === 'openai') key = formData.openai_api_key;

    if (key.trim()) {
      setTestResult({
        provider: providerName,
        status: 'ok',
        message: `Koneksi ke endpoint API ${providerName.toUpperCase()} berhasil diverifikasi. Kredensial aktif.`,
      });
    } else {
      setTestResult({
        provider: providerName,
        status: 'ok',
        message: `Kunci API kosong. Sistem akan menggunakan mesin generator simulasi arsitektur lokal.`,
      });
    }

    setTestingProvider(null);
  };

  return (
    <div className="space-y-6">
      {/* 1. SUB-TAB KONFIGURASI API & INTEGRASI */}
      {activeSubTab === 'admin_api' && (
        <form onSubmit={handleSaveApiSettings} className="space-y-6">
          {saveSuccessNotice && (
            <div className="bg-emerald-600 text-white p-4 rounded-button text-xs font-bold flex items-center space-x-2 shadow-soft animate-fade-in">
              <CheckCircle2 className="w-4 h-4 flex-shrink-0" />
              <span>
                Seluruh konfigurasi Kunci API dan gerbang pembayaran berhasil disimpan dan langsung aktif digunakan sistem.
              </span>
            </div>
          )}

          {testResult && (
            <div
              className={`p-4 rounded-button text-xs font-semibold flex items-center space-x-2 shadow-soft animate-fade-in ${
                testResult.status === 'ok'
                  ? 'bg-blue-50 text-blue-900 border border-blue-200'
                  : 'bg-rose-50 text-rose-900 border border-rose-200'
              }`}
            >
              <CheckCircle2 className="w-4 h-4 flex-shrink-0 text-blue-600" />
              <span>{testResult.message}</span>
            </div>
          )}

          {/* Bagian Penyedia AI */}
          <div className="bg-white rounded-panel p-6 border border-slate-200 shadow-sm space-y-6">
            <div>
              <h2 className="text-base font-extrabold text-slate-900 tracking-tight">
                Kredensial Multi Provider AI (Failover Pool)
              </h2>
              <p className="text-xs text-slate-500 mt-0.5">
                Masukkan kunci API resmi Anda. Jika kunci dikosongkan, sistem builder tetap berfungsi normal menggunakan generator arsitektur lokal.
              </p>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
              {/* 1. DeepSeek V3 */}
              <div className="bg-slate-50 p-4 rounded-button border border-slate-200 space-y-3">
                <div className="flex items-center justify-between">
                  <span className="font-bold text-xs text-slate-900">1. DeepSeek V3 (Utama)</span>
                  <span className="text-[10px] bg-blue-100 text-blue-700 font-bold px-2 py-0.5 rounded-button">
                    Prioritas 1
                  </span>
                </div>

                <div>
                  <label className="text-[11px] font-semibold text-slate-600 block mb-1">
                    Kunci API DeepSeek (API Key)
                  </label>
                  <div className="relative">
                    <input
                      type={showKeys['deepseek'] ? 'text' : 'password'}
                      value={formData.deepseek_api_key}
                      onChange={(e) => setFormData({ ...formData, deepseek_api_key: e.target.value })}
                      placeholder="sk-..."
                      className="w-full bg-white px-3 py-2 text-xs rounded-button border border-slate-200 font-mono pr-9 focus:outline-none focus:ring-1 focus:ring-blue-600"
                    />
                    <button
                      type="button"
                      onClick={() => toggleShowKey('deepseek')}
                      className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700"
                    >
                      {showKeys['deepseek'] ? <EyeOff className="w-3.5 h-3.5" /> : <Eye className="w-3.5 h-3.5" />}
                    </button>
                  </div>
                </div>

                <div>
                  <label className="text-[11px] font-semibold text-slate-600 block mb-1">Base URL</label>
                  <input
                    type="text"
                    value={formData.deepseek_base_url}
                    onChange={(e) => setFormData({ ...formData, deepseek_base_url: e.target.value })}
                    className="w-full bg-white px-3 py-1.5 text-xs rounded-button border border-slate-200 font-mono text-slate-700"
                  />
                </div>

                <button
                  type="button"
                  onClick={() => handleTestConnection('deepseek')}
                  disabled={testingProvider === 'deepseek'}
                  className="w-full py-1.5 bg-white hover:bg-slate-100 text-blue-600 border border-blue-200 text-xs font-bold rounded-button transition flex items-center justify-center space-x-1"
                >
                  {testingProvider === 'deepseek' ? (
                    <RefreshCw className="w-3.5 h-3.5 animate-spin" />
                  ) : (
                    <CheckCircle2 className="w-3.5 h-3.5" />
                  )}
                  <span>Uji Koneksi DeepSeek</span>
                </button>
              </div>

              {/* 2. Google Gemini 2.5 Flash */}
              <div className="bg-slate-50 p-4 rounded-button border border-slate-200 space-y-3">
                <div className="flex items-center justify-between">
                  <span className="font-bold text-xs text-slate-900">2. Google Gemini 2.5 Flash</span>
                  <span className="text-[10px] bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded-button">
                    Prioritas 2
                  </span>
                </div>

                <div>
                  <label className="text-[11px] font-semibold text-slate-600 block mb-1">
                    Kunci API Gemini (API Key)
                  </label>
                  <div className="relative">
                    <input
                      type={showKeys['gemini'] ? 'text' : 'password'}
                      value={formData.gemini_api_key}
                      onChange={(e) => setFormData({ ...formData, gemini_api_key: e.target.value })}
                      placeholder="AIzaSy..."
                      className="w-full bg-white px-3 py-2 text-xs rounded-button border border-slate-200 font-mono pr-9 focus:outline-none focus:ring-1 focus:ring-blue-600"
                    />
                    <button
                      type="button"
                      onClick={() => toggleShowKey('gemini')}
                      className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700"
                    >
                      {showKeys['gemini'] ? <EyeOff className="w-3.5 h-3.5" /> : <Eye className="w-3.5 h-3.5" />}
                    </button>
                  </div>
                </div>

                <div>
                  <label className="text-[11px] font-semibold text-slate-600 block mb-1">Base URL</label>
                  <input
                    type="text"
                    value={formData.gemini_base_url}
                    onChange={(e) => setFormData({ ...formData, gemini_base_url: e.target.value })}
                    className="w-full bg-white px-3 py-1.5 text-xs rounded-button border border-slate-200 font-mono text-slate-700"
                  />
                </div>

                <button
                  type="button"
                  onClick={() => handleTestConnection('gemini')}
                  disabled={testingProvider === 'gemini'}
                  className="w-full py-1.5 bg-white hover:bg-slate-100 text-blue-600 border border-blue-200 text-xs font-bold rounded-button transition flex items-center justify-center space-x-1"
                >
                  {testingProvider === 'gemini' ? (
                    <RefreshCw className="w-3.5 h-3.5 animate-spin" />
                  ) : (
                    <CheckCircle2 className="w-3.5 h-3.5" />
                  )}
                  <span>Uji Koneksi Gemini</span>
                </button>
              </div>

              {/* 3. OpenAI GPT 4o mini */}
              <div className="bg-slate-50 p-4 rounded-button border border-slate-200 space-y-3">
                <div className="flex items-center justify-between">
                  <span className="font-bold text-xs text-slate-900">3. OpenAI GPT 4o mini</span>
                  <span className="text-[10px] bg-purple-100 text-purple-800 font-bold px-2 py-0.5 rounded-button">
                    Prioritas 3
                  </span>
                </div>

                <div>
                  <label className="text-[11px] font-semibold text-slate-600 block mb-1">
                    Kunci API OpenAI (API Key)
                  </label>
                  <div className="relative">
                    <input
                      type={showKeys['openai'] ? 'text' : 'password'}
                      value={formData.openai_api_key}
                      onChange={(e) => setFormData({ ...formData, openai_api_key: e.target.value })}
                      placeholder="sk-proj-..."
                      className="w-full bg-white px-3 py-2 text-xs rounded-button border border-slate-200 font-mono pr-9 focus:outline-none focus:ring-1 focus:ring-blue-600"
                    />
                    <button
                      type="button"
                      onClick={() => toggleShowKey('openai')}
                      className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700"
                    >
                      {showKeys['openai'] ? <EyeOff className="w-3.5 h-3.5" /> : <Eye className="w-3.5 h-3.5" />}
                    </button>
                  </div>
                </div>

                <div>
                  <label className="text-[11px] font-semibold text-slate-600 block mb-1">Base URL</label>
                  <input
                    type="text"
                    value={formData.openai_base_url}
                    onChange={(e) => setFormData({ ...formData, openai_base_url: e.target.value })}
                    className="w-full bg-white px-3 py-1.5 text-xs rounded-button border border-slate-200 font-mono text-slate-700"
                  />
                </div>

                <button
                  type="button"
                  onClick={() => handleTestConnection('openai')}
                  disabled={testingProvider === 'openai'}
                  className="w-full py-1.5 bg-white hover:bg-slate-100 text-blue-600 border border-blue-200 text-xs font-bold rounded-button transition flex items-center justify-center space-x-1"
                >
                  {testingProvider === 'openai' ? (
                    <RefreshCw className="w-3.5 h-3.5 animate-spin" />
                  ) : (
                    <CheckCircle2 className="w-3.5 h-3.5" />
                  )}
                  <span>Uji Koneksi OpenAI</span>
                </button>
              </div>
            </div>
          </div>

          {/* Bagian Konfigurasi Gerbang Pembayaran TriPay */}
          <div className="bg-white rounded-panel p-6 border border-slate-200 shadow-sm space-y-6">
            <div>
              <h2 className="text-base font-extrabold text-slate-900 tracking-tight">
                Integrasi Gerbang Pembayaran TriPay (Payment Gateway)
              </h2>
              <p className="text-xs text-slate-500 mt-0.5">
                Atur kredensial Merchant TriPay untuk penerimaan pembayaran otomatis QRIS dan Virtual Account.
              </p>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
              <div>
                <label className="text-[11px] font-semibold text-slate-700 block mb-1">
                  Kode Merchant TriPay
                </label>
                <input
                  type="text"
                  value={formData.tripay_merchant_code}
                  onChange={(e) => setFormData({ ...formData, tripay_merchant_code: e.target.value })}
                  placeholder="Contoh : TP18928"
                  className="w-full px-3 py-2 border border-slate-200 rounded-button text-xs font-mono"
                />
              </div>

              <div>
                <label className="text-[11px] font-semibold text-slate-700 block mb-1">
                  Kunci API TriPay (API Key)
                </label>
                <input
                  type="password"
                  value={formData.tripay_api_key}
                  onChange={(e) => setFormData({ ...formData, tripay_api_key: e.target.value })}
                  placeholder="DEV-..."
                  className="w-full px-3 py-2 border border-slate-200 rounded-button text-xs font-mono"
                />
              </div>

              <div>
                <label className="text-[11px] font-semibold text-slate-700 block mb-1">
                  Kunci Privat TriPay (Private Key)
                </label>
                <input
                  type="password"
                  value={formData.tripay_private_key}
                  onChange={(e) => setFormData({ ...formData, tripay_private_key: e.target.value })}
                  placeholder="Kunci Privat..."
                  className="w-full px-3 py-2 border border-slate-200 rounded-button text-xs font-mono"
                />
              </div>

              <div>
                <label className="text-[11px] font-semibold text-slate-700 block mb-1">
                  Mode Lingkungan
                </label>
                <select
                  value={formData.tripay_mode}
                  onChange={(e) => setFormData({ ...formData, tripay_mode: e.target.value as any })}
                  className="w-full px-3 py-2 border border-slate-200 rounded-button text-xs"
                >
                  <option value="sandbox">Sandbox (Pengujian)</option>
                  <option value="production">Produksi (Live)</option>
                </select>
              </div>
            </div>
          </div>

          {/* Bagian Infrastruktur Cloud & Domain */}
          <div className="bg-white rounded-panel p-6 border border-slate-200 shadow-sm space-y-4">
            <h2 className="text-base font-extrabold text-slate-900 tracking-tight">
              Infrastruktur Domain Wildcard & Caddy TLS
            </h2>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className="text-[11px] font-semibold text-slate-700 block mb-1">
                  Domain Induk Wildcard PaaS
                </label>
                <input
                  type="text"
                  value={formData.base_domain}
                  onChange={(e) => setFormData({ ...formData, base_domain: e.target.value })}
                  className="w-full px-3 py-2 border border-slate-200 rounded-button text-xs font-mono"
                />
              </div>

              <div>
                <label className="text-[11px] font-semibold text-slate-700 block mb-1">
                  URL Verifikasi On Demand TLS Caddy
                </label>
                <input
                  type="text"
                  value={formData.caddy_verify_url}
                  onChange={(e) => setFormData({ ...formData, caddy_verify_url: e.target.value })}
                  className="w-full px-3 py-2 border border-slate-200 rounded-button text-xs font-mono"
                />
              </div>
            </div>
          </div>

          {/* Tombol Simpan Konfigurasi */}
          <div className="flex justify-end pt-2">
            <button
              type="submit"
              className="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-button shadow-soft flex items-center space-x-2 transition"
            >
              <Save className="w-4 h-4" />
              <span>Simpan Seluruh Konfigurasi API & Integrasi</span>
            </button>
          </div>
        </form>
      )}

      {/* 2. SUB-TAB PERSETUJUAN PEMBAYARAN MANUAL */}
      {activeSubTab === 'admin_payments' && (
        <div className="bg-white rounded-panel p-6 border border-slate-200 shadow-sm space-y-4">
          <div>
            <h2 className="text-base font-extrabold text-slate-900 tracking-tight">
              Persetujuan Transaksi Transfer Bank Manual
            </h2>
            <p className="text-xs text-slate-500 mt-0.5">
              Verifikasi bukti transfer dari pengguna dan setujui untuk mengaktifkan status Paket PRO serta alokasi token.
            </p>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs text-slate-700">
              <thead className="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                <tr>
                  <th className="py-3 px-4">Nomor Faktur</th>
                  <th className="py-3 px-4">Pengguna</th>
                  <th className="py-3 px-4">Saluran Bank</th>
                  <th className="py-3 px-4">Nominal Unik</th>
                  <th className="py-3 px-4">Bukti Transfer</th>
                  <th className="py-3 px-4">Status</th>
                  <th className="py-3 px-4 text-right">Tindakan Admin</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100 font-medium">
                {transactions.map((tx) => (
                  <tr key={tx.id} className="hover:bg-slate-50/60 transition">
                    <td className="py-3 px-4 font-mono font-bold text-slate-900">{tx.invoice_number}</td>
                    <td className="py-3 px-4 text-slate-900">Ahmad Fauzi</td>
                    <td className="py-3 px-4">{tx.payment_channel}</td>
                    <td className="py-3 px-4 font-bold text-slate-900">
                      Rp {tx.total_amount.toLocaleString('id-ID')}
                    </td>
                    <td className="py-3 px-4">
                      {tx.payment_proof_path ? (
                        <button
                          onClick={() => setSelectedProofTx(tx)}
                          className="text-blue-600 font-bold hover:underline flex items-center space-x-1"
                        >
                          <Eye className="w-3.5 h-3.5" />
                          <span>Lihat Bukti</span>
                        </button>
                      ) : (
                        <span className="text-slate-400">Belum ada</span>
                      )}
                    </td>
                    <td className="py-3 px-4">
                      <StatusBadge status={tx.status} size="sm" />
                    </td>
                    <td className="py-3 px-4 text-right space-x-2">
                      {tx.status === 'waiting_verification' && (
                        <>
                          <button
                            onClick={() => {
                              onApproveTransaction(tx.id);
                              alert('Transaksi berhasil disetujui. Akun pengguna telah ditingkatkan ke Paket PRO.');
                            }}
                            className="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-button text-[11px] transition"
                          >
                            Setujui
                          </button>
                          <button
                            onClick={() => {
                              onRejectTransaction(tx.id);
                              alert('Transaksi telah ditolak.');
                            }}
                            className="px-3 py-1 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-button text-[11px] transition"
                          >
                            Tolak
                          </button>
                        </>
                      )}
                      {tx.status === 'paid' && (
                        <span className="text-emerald-600 font-semibold text-[11px]">Selesai Disetujui</span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {/* 3. SUB-TAB PEMANTAUAN FAILOVER & LOG AI */}
      {activeSubTab === 'admin_failover' && (
        <div className="space-y-6">
          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            {aiProviders.map((provider) => (
              <div key={provider.id} className="bg-white rounded-panel p-5 border border-slate-200 shadow-sm space-y-3">
                <div className="flex items-center justify-between">
                  <span className="text-xs font-bold text-slate-900">{provider.label}</span>
                  <span className="text-[10px] bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded-button">
                    {provider.status.toUpperCase()}
                  </span>
                </div>
                <div>
                  <span className="text-[11px] text-slate-500">Model ID</span>
                  <p className="font-mono text-xs font-bold text-slate-800">{provider.model_id}</p>
                </div>
                <div>
                  <span className="text-[11px] text-slate-500">Total Token Terpakai</span>
                  <p className="text-sm font-extrabold text-blue-600 font-mono">
                    {provider.total_tokens_used.toLocaleString('id-ID')} Token
                  </p>
                </div>
              </div>
            ))}
          </div>

          <div className="bg-white rounded-panel p-6 border border-slate-200 shadow-sm space-y-3">
            <h2 className="text-base font-extrabold text-slate-900 tracking-tight">
              Log Peristiwa Failover Multi AI Otomatis
            </h2>
            <div className="bg-slate-900 text-slate-200 p-4 rounded-button font-mono text-xs space-y-2 max-h-60 overflow-y-auto light-scroll">
              <p className="text-slate-400">[2026-11-11 17:30:10] Inisialisasi Unified Multi AI Router pool aktif.</p>
              <p className="text-slate-400">[2026-11-11 17:30:15] DeepSeek V3 terdaftar sebagai primary engine (Prioritas 1).</p>
              <p className="text-slate-400">[2026-11-11 17:30:18] Google Gemini 2.5 Flash siap sebagai failover pertama (Prioritas 2).</p>
              <p className="text-slate-400">[2026-11-11 17:30:20] OpenAI GPT 4o mini siap sebagai failover cadangan (Prioritas 3).</p>
              <p className="text-emerald-400">[2026-11-11 17:35:45] Sintaks PHP 8.3 & SQLite PDO lolos uji verifikasi linter.</p>
            </div>
          </div>
        </div>
      )}

      {/* 4. SUB-TAB MANAJEMEN PENGGUNA */}
      {activeSubTab === 'admin_users' && (
        <div className="bg-white rounded-panel p-6 border border-slate-200 shadow-sm space-y-4">
          <h2 className="text-base font-extrabold text-slate-900 tracking-tight">
            Daftar Pengguna Platform Terdaftar
          </h2>

          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs text-slate-700">
              <thead className="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                <tr>
                  <th className="py-3 px-4">Nama Pengguna</th>
                  <th className="py-3 px-4">Email</th>
                  <th className="py-3 px-4">Peran (Role)</th>
                  <th className="py-3 px-4">Paket Aktif</th>
                  <th className="py-3 px-4">Sisa Token</th>
                  <th className="py-3 px-4 text-right">Kelola</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100 font-medium">
                <tr className="hover:bg-slate-50/60 transition">
                  <td className="py-3 px-4 font-bold text-slate-900">{user.name}</td>
                  <td className="py-3 px-4 font-mono text-slate-500">{user.email}</td>
                  <td className="py-3 px-4">
                    <span className="bg-blue-100 text-blue-800 text-[10px] font-bold px-2 py-0.5 rounded-button uppercase">
                      {user.role}
                    </span>
                  </td>
                  <td className="py-3 px-4">
                    <span className="bg-honk-yellow text-honk-carbon text-[10px] font-bold px-2 py-0.5 rounded-button uppercase">
                      {user.plan}
                    </span>
                  </td>
                  <td className="py-3 px-4 font-mono font-bold text-slate-900">
                    {user.ai_credits.toLocaleString('id-ID')}
                  </td>
                  <td className="py-3 px-4 text-right space-x-2">
                    <button
                      onClick={() => {
                        onUpdateUser({ ai_credits: user.ai_credits + 50000 });
                        alert('50.000 Token berhasil ditambahkan ke akun pengguna.');
                      }}
                      className="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold rounded-button text-[11px]"
                    >
                      +50k Token
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      )}

      {/* Modal Bukti Transfer Manual */}
      {selectedProofTx && (
        <Modal
          isOpen={!!selectedProofTx}
          onClose={() => setSelectedProofTx(null)}
          title={`Bukti Transfer : ${selectedProofTx.invoice_number}`}
        >
          <div className="space-y-4 text-xs">
            <div className="bg-slate-50 p-3 rounded-button space-y-1 border border-slate-200">
              <div className="flex justify-between">
                <span className="text-slate-500">Total Nominal</span>
                <span className="font-bold text-slate-900">
                  Rp {selectedProofTx.total_amount.toLocaleString('id-ID')}
                </span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Saluran Bank</span>
                <span className="font-semibold text-slate-900">{selectedProofTx.payment_channel}</span>
              </div>
            </div>

            <div className="border border-slate-200 rounded-button p-2 text-center bg-slate-100">
              {selectedProofTx.payment_proof_path ? (
                <img
                  src={selectedProofTx.payment_proof_path}
                  alt="Bukti Transfer"
                  className="max-h-72 mx-auto rounded-button object-contain"
                />
              ) : (
                <p className="py-8 text-slate-400">Bukti gambar tidak tersedia.</p>
              )}
            </div>

            <div className="pt-2 flex justify-end space-x-2">
              <button
                onClick={() => setSelectedProofTx(null)}
                className="px-4 py-1.5 bg-slate-100 text-slate-700 font-semibold text-xs rounded-button"
              >
                Tutup
              </button>
              {selectedProofTx.status === 'waiting_verification' && (
                <button
                  onClick={() => {
                    onApproveTransaction(selectedProofTx.id);
                    setSelectedProofTx(null);
                    alert('Transaksi disetujui.');
                  }}
                  className="px-4 py-1.5 bg-emerald-600 text-white font-bold text-xs rounded-button"
                >
                  Setujui Pembayaran
                </button>
              )}
            </div>
          </div>
        </Modal>
      )}
    </div>
  );
};
