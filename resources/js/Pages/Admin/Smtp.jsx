import React, { useState } from 'react';
import { Head } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import {
    Mail,
    Send,
    CheckCircle2,
    AlertCircle,
    Server,
    Shield,
    Save,
    Loader2,
} from 'lucide-react';

export default function Smtp({ smtpConfig = {} }) {
    const [formData, setFormData] = useState({
        mailer: smtpConfig.mailer || 'smtp',
        host: smtpConfig.host || '127.0.0.1',
        port: smtpConfig.port || 2525,
        username: smtpConfig.username || '',
        password: smtpConfig.password || '',
        encryption: smtpConfig.encryption || 'tls',
        from_address: smtpConfig.from_address || 'noreply@vibecoder.my.id',
        from_name: smtpConfig.from_name || 'VibeCoder AI',
    });

    const [isSaving, setIsSaving] = useState(false);
    const [saveAlert, setSaveAlert] = useState(null);

    // Uji Koneksi States
    const [testRecipient, setTestRecipient] = useState('');
    const [isTesting, setIsTesting] = useState(false);
    const [testAlert, setTestAlert] = useState(null);

    const handleSave = async (e) => {
        e.preventDefault();
        setIsSaving(true);
        setSaveAlert(null);

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        try {
            const res = await fetch('/admin/smtp', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(formData),
            });

            const data = await res.json();
            if (data.status === 'success') {
                setSaveAlert({ type: 'success', text: data.message });
            } else {
                setSaveAlert({ type: 'error', text: data.message || 'Gagal menyimpan konfigurasi.' });
            }
        } catch (err) {
            setSaveAlert({ type: 'error', text: 'Koneksi jaringan terputus.' });
        } finally {
            setIsSaving(false);
        }
    };

    const handleTest = async (e) => {
        e.preventDefault();
        if (!testRecipient) return;

        setIsTesting(true);
        setTestAlert(null);

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        try {
            const res = await fetch('/admin/smtp/test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ recipient: testRecipient }),
            });

            const data = await res.json();
            if (data.status === 'success') {
                setTestAlert({ type: 'success', text: data.message });
            } else {
                setTestAlert({ type: 'error', text: data.message || 'Gagal mengirim email uji coba.' });
            }
        } catch (err) {
            setTestAlert({ type: 'error', text: 'Koneksi jaringan terputus.' });
        } finally {
            setIsTesting(false);
        }
    };

    return (
        <DashboardLayout activeTab="smtp" isAdmin={true} pageTitle="Pengaturan Server Email SMTP">
            <Head title="Admin | Konfigurasi Server Email SMTP" />

            <div className="space-y-6">
                {/* Header Information Card */}
                <div className="p-6 rounded-[16px] bg-white border border-slate-200/90 shadow-soft">
                    <div className="flex items-center space-x-3">
                        <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center shadow-soft">
                            <Mail className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-lg font-bold text-slate-900 tracking-tight">
                                Konfigurasi Server Email SMTP
                            </h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Kelola parameter pengiriman email otomatis untuk kode verifikasi OTP registrasi dan pemulihan kata sandi akun pengguna.
                            </p>
                        </div>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    {/* Formulir Konfigurasi Utama */}
                    <div className="lg:col-span-8 bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-6">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h3 className="font-bold text-slate-900 text-base flex items-center space-x-2">
                                <Server className="w-4 h-4 text-honk-blue" />
                                <span>Parameter Server Email</span>
                            </h3>
                            <span className="text-[11px] font-mono text-slate-400">
                                Standar RFC 5321
                            </span>
                        </div>

                        {saveAlert && (
                            <div
                                className={`p-4 rounded-[12px] text-xs font-semibold border flex items-center space-x-2 ${
                                    saveAlert.type === 'success'
                                        ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                        : 'bg-rose-50 border-rose-200 text-rose-800'
                                }`}
                            >
                                {saveAlert.type === 'success' ? (
                                    <CheckCircle2 className="w-4 h-4 flex-shrink-0" />
                                ) : (
                                    <AlertCircle className="w-4 h-4 flex-shrink-0" />
                                )}
                                <span>{saveAlert.text}</span>
                            </div>
                        )}

                        <form onSubmit={handleSave} className="space-y-4 text-xs">
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Pengemudi Email (Mailer)
                                    </label>
                                    <select
                                        value={formData.mailer}
                                        onChange={(e) => setFormData({ ...formData, mailer: e.target.value })}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    >
                                        <option value="smtp">SMTP (Protokol Standar)</option>
                                        <option value="log">Log Sistem (Mode Kotak Pasir Lokal)</option>
                                    </select>
                                </div>

                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Protokol Enkripsi
                                    </label>
                                    <select
                                        value={formData.encryption}
                                        onChange={(e) => setFormData({ ...formData, encryption: e.target.value })}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    >
                                        <option value="tls">TLS (Direkomendasikan)</option>
                                        <option value="ssl">SSL Penuh</option>
                                        <option value="none">Tanpa Enkripsi</option>
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div className="sm:col-span-2">
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Nama Host Server SMTP
                                    </label>
                                    <input
                                        type="text"
                                        value={formData.host}
                                        onChange={(e) => setFormData({ ...formData, host: e.target.value })}
                                        placeholder="Contoh: smtp.mailgun.org"
                                        required
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                </div>

                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Port Server
                                    </label>
                                    <input
                                        type="number"
                                        value={formData.port}
                                        onChange={(e) => setFormData({ ...formData, port: parseInt(e.target.value) || 587 })}
                                        placeholder="587"
                                        required
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Nama Pengguna (Username)
                                    </label>
                                    <input
                                        type="text"
                                        value={formData.username}
                                        onChange={(e) => setFormData({ ...formData, username: e.target.value })}
                                        placeholder="Contoh: postmaster@domain.com"
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                </div>

                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Kata Sandi (Password)
                                    </label>
                                    <input
                                        type="password"
                                        value={formData.password}
                                        onChange={(e) => setFormData({ ...formData, password: e.target.value })}
                                        placeholder="Masukkan kata sandi..."
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Alamat Email Pengirim (From Email)
                                    </label>
                                    <input
                                        type="email"
                                        value={formData.from_address}
                                        onChange={(e) => setFormData({ ...formData, from_address: e.target.value })}
                                        placeholder="noreply@perusahaan.com"
                                        required
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                </div>

                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Nama Tampilan Pengirim (From Name)
                                    </label>
                                    <input
                                        type="text"
                                        value={formData.from_name}
                                        onChange={(e) => setFormData({ ...formData, from_name: e.target.value })}
                                        placeholder="Contoh: VibeCoder AI"
                                        required
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                </div>
                            </div>

                            <div className="pt-4 flex justify-end">
                                <button
                                    type="submit"
                                    disabled={isSaving}
                                    className="px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold transition flex items-center space-x-2 shadow-soft disabled:opacity-50"
                                >
                                    {isSaving ? (
                                        <>
                                            <Loader2 className="w-4 h-4 animate-spin" />
                                            <span>Menyimpan Konfigurasi...</span>
                                        </>
                                    ) : (
                                        <>
                                            <Save className="w-4 h-4" />
                                            <span>Simpan Pengaturan SMTP</span>
                                        </>
                                    )}
                                </button>
                            </div>
                        </form>
                    </div>

                    {/* Panel Uji Koneksi Email */}
                    <div className="lg:col-span-4 space-y-6">
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                            <div className="flex items-center space-x-2 border-b border-slate-100 pb-3">
                                <Send className="w-4 h-4 text-honk-blue" />
                                <h3 className="font-bold text-slate-900 text-sm">
                                    Uji Koneksi Pengiriman Email
                                </h3>
                            </div>
                            <p className="text-xs text-slate-500 leading-relaxed">
                                Kirimkan email uji coba langsung ke alamat email Anda untuk memastikan parameter host dan port berfungsi tanpa kendala.
                            </p>

                            {testAlert && (
                                <div
                                    className={`p-3 rounded-button text-xs font-semibold border flex items-center space-x-2 ${
                                        testAlert.type === 'success'
                                            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                            : 'bg-rose-50 border-rose-200 text-rose-800'
                                    }`}
                                >
                                    {testAlert.type === 'success' ? (
                                        <CheckCircle2 className="w-4 h-4 flex-shrink-0" />
                                    ) : (
                                        <AlertCircle className="w-4 h-4 flex-shrink-0" />
                                    )}
                                    <span>{testAlert.text}</span>
                                </div>
                            )}

                            <form onSubmit={handleTest} className="space-y-3 text-xs">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Alamat Email Penerima Uji Coba
                                    </label>
                                    <input
                                        type="email"
                                        value={testRecipient}
                                        onChange={(e) => setTestRecipient(e.target.value)}
                                        placeholder="admin@perusahaan.com"
                                        required
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                </div>

                                <button
                                    type="submit"
                                    disabled={isTesting || !testRecipient}
                                    className="w-full py-2.5 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition flex items-center justify-center space-x-2 shadow-soft disabled:opacity-50"
                                >
                                    {isTesting ? (
                                        <>
                                            <Loader2 className="w-4 h-4 animate-spin" />
                                            <span>Mengirimkan Email...</span>
                                        </>
                                    ) : (
                                        <>
                                            <Send className="w-4 h-4" />
                                            <span>Kirim Email Uji Coba</span>
                                        </>
                                    )}
                                </button>
                            </form>
                        </div>

                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 text-xs text-slate-600 space-y-2 shadow-soft">
                            <h4 className="font-bold text-slate-900 text-xs uppercase tracking-wider flex items-center space-x-1.5">
                                <Shield className="w-3.5 h-3.5 text-honk-blue" />
                                <span>Rekomendasi Port</span>
                            </h4>
                            <ul className="space-y-1.5 text-[11px] leading-relaxed">
                                <li>• <strong>Port 587</strong> : Direkomendasikan untuk enkripsi TLS</li>
                                <li>• <strong>Port 465</strong> : Digunakan untuk enkripsi SSL penuh</li>
                                <li>• <strong>Port 2525</strong> : Alternatif jika port 587 diblokir penyedia ISP</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </DashboardLayout>
    );
}
