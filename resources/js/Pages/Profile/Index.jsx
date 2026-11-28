import React, { useRef, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import axios from 'axios';
import {
    User,
    Camera,
    Trash2,
    Save,
    Mail,
    Lock,
    ShieldCheck,
    CheckCircle2,
    AlertCircle,
    MapPin,
    Phone,
    Loader2,
    KeyRound,
} from 'lucide-react';

export default function Index({ isAdminScope = false, profileUser = {} }) {
    const fileInputRef = useRef(null);

    // Avatar States
    const [avatarUrl, setAvatarUrl] = useState(profileUser.avatar_url || null);
    const [isUploadingAvatar, setIsUploadingAvatar] = useState(false);
    const [avatarAlert, setAvatarAlert] = useState(null);

    // Personal Info States
    const [infoForm, setInfoForm] = useState({
        name: profileUser.name || '',
        phone: profileUser.phone || '',
        city: profileUser.city || '',
        address: profileUser.address || '',
        bio: profileUser.bio || '',
    });
    const [isSavingInfo, setIsSavingInfo] = useState(false);
    const [infoAlert, setInfoAlert] = useState(null);

    // Email Change (with OTP) States
    const [emailStep, setEmailStep] = useState(1); // 1 = request, 2 = verify OTP
    const [newEmail, setNewEmail] = useState('');
    const [emailCurrentPassword, setEmailCurrentPassword] = useState('');
    const [emailOtp, setEmailOtp] = useState('');
    const [emailDevOtp, setEmailDevOtp] = useState(null);
    const [isEmailBusy, setIsEmailBusy] = useState(false);
    const [emailAlert, setEmailAlert] = useState(null);

    // Password Change (with OTP) States
    const [passStep, setPassStep] = useState(1); // 1 = request, 2 = verify OTP
    const [currentPassword, setCurrentPassword] = useState('');
    const [newPassword, setNewPassword] = useState('');
    const [newPasswordConfirmation, setNewPasswordConfirmation] = useState('');
    const [passOtp, setPassOtp] = useState('');
    const [passDevOtp, setPassDevOtp] = useState(null);
    const [isPassBusy, setIsPassBusy] = useState(false);
    const [passAlert, setPassAlert] = useState(null);

    const handleAvatarSelect = async (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        setIsUploadingAvatar(true);
        setAvatarAlert(null);

        try {
            const fd = new FormData();
            fd.append('avatar', file);
            const res = await axios.post('/profile/avatar', fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            if (res.data?.status === 'success') {
                setAvatarUrl(res.data.avatar_url);
                setAvatarAlert({ type: 'success', text: res.data.message });
                router.reload({ only: ['auth'] });
            }
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal mengunggah foto profil.';
            setAvatarAlert({ type: 'error', text: msg });
        } finally {
            setIsUploadingAvatar(false);
            e.target.value = '';
        }
    };

    const handleRemoveAvatar = async () => {
        setIsUploadingAvatar(true);
        setAvatarAlert(null);
        try {
            const res = await axios.post('/profile/avatar', { remove: true });
            if (res.data?.status === 'success') {
                setAvatarUrl(res.data.avatar_url);
                setAvatarAlert({ type: 'success', text: res.data.message });
                router.reload({ only: ['auth'] });
            }
        } catch (err) {
            setAvatarAlert({ type: 'error', text: 'Gagal menghapus foto profil.' });
        } finally {
            setIsUploadingAvatar(false);
        }
    };

    const handleSaveInfo = async (e) => {
        e.preventDefault();
        setIsSavingInfo(true);
        setInfoAlert(null);
        try {
            const res = await axios.post('/profile', infoForm);
            if (res.data?.status === 'success') {
                setInfoAlert({ type: 'success', text: res.data.message });
                router.reload({ only: ['auth'] });
            }
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal memperbarui data profil.';
            setInfoAlert({ type: 'error', text: msg });
        } finally {
            setIsSavingInfo(false);
        }
    };

    const handleRequestEmailOtp = async (e) => {
        e.preventDefault();
        setIsEmailBusy(true);
        setEmailAlert(null);
        try {
            const res = await axios.post('/profile/change-email/request', {
                new_email: newEmail,
                current_password: emailCurrentPassword,
            });
            if (res.data?.status === 'success') {
                setEmailStep(2);
                setEmailDevOtp(res.data.dev_otp || null);
                setEmailAlert({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            const msg =
                err.response?.data?.errors?.new_email?.[0] ||
                err.response?.data?.message ||
                'Gagal mengirim kode OTP perubahan email.';
            setEmailAlert({ type: 'error', text: msg });
        } finally {
            setIsEmailBusy(false);
        }
    };

    const handleVerifyEmailOtp = async (e) => {
        e.preventDefault();
        setIsEmailBusy(true);
        setEmailAlert(null);
        try {
            const res = await axios.post('/profile/change-email/verify', { otp: emailOtp });
            if (res.data?.status === 'success') {
                window.location.href = res.data.redirect || '/login';
            }
        } catch (err) {
            const msg = err.response?.data?.message || 'Kode OTP tidak valid.';
            setEmailAlert({ type: 'error', text: msg });
        } finally {
            setIsEmailBusy(false);
        }
    };

    const handleRequestPassOtp = async (e) => {
        e.preventDefault();
        setIsPassBusy(true);
        setPassAlert(null);
        try {
            const res = await axios.post('/profile/change-password/request', {
                current_password: currentPassword,
                new_password: newPassword,
                new_password_confirmation: newPasswordConfirmation,
            });
            if (res.data?.status === 'success') {
                setPassStep(2);
                setPassDevOtp(res.data.dev_otp || null);
                setPassAlert({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            const msg =
                err.response?.data?.errors?.new_password?.[0] ||
                err.response?.data?.message ||
                'Gagal mengirim kode OTP perubahan kata sandi.';
            setPassAlert({ type: 'error', text: msg });
        } finally {
            setIsPassBusy(false);
        }
    };

    const handleVerifyPassOtp = async (e) => {
        e.preventDefault();
        setIsPassBusy(true);
        setPassAlert(null);
        try {
            const res = await axios.post('/profile/change-password/verify', { otp: passOtp });
            if (res.data?.status === 'success') {
                window.location.href = res.data.redirect || '/login';
            }
        } catch (err) {
            const msg = err.response?.data?.message || 'Kode OTP tidak valid.';
            setPassAlert({ type: 'error', text: msg });
        } finally {
            setIsPassBusy(false);
        }
    };

    return (
        <DashboardLayout activeTab="profile" isAdmin={isAdminScope} pageTitle="Profil & Keamanan Akun">
            <Head title="Profil Saya" />

            <div className="space-y-6">
                {/* Foto Profil & Ringkasan Akun */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
                    <div className="flex items-center space-x-5">
                        <div className="relative flex-shrink-0">
                            {avatarUrl ? (
                                <img
                                    src={avatarUrl}
                                    alt={infoForm.name}
                                    className="w-20 h-20 rounded-full object-cover border-2 border-honk-blue/30 shadow-soft"
                                />
                            ) : (
                                <div className="w-20 h-20 rounded-full bg-honk-blue/10 text-honk-blue flex items-center justify-center font-black text-2xl uppercase border-2 border-honk-blue/20">
                                    {infoForm.name ? infoForm.name.slice(0, 2) : 'US'}
                                </div>
                            )}
                            {isUploadingAvatar && (
                                <div className="absolute inset-0 bg-white/75 rounded-full flex items-center justify-center">
                                    <Loader2 className="w-6 h-6 animate-spin text-honk-blue" />
                                </div>
                            )}
                        </div>

                        <div className="space-y-1">
                            <h2 className="text-lg font-extrabold text-slate-900">{infoForm.name || profileUser.name}</h2>
                            <p className="text-xs text-slate-500 font-mono">{profileUser.email}</p>
                            <p className="text-[11px] text-slate-400">
                                Format PNG, JPG, atau WebP maksimal 2 MB. Foto langsung tampil di sidebar dan dasbor.
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center space-x-2.5">
                        <input
                            ref={fileInputRef}
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            onChange={handleAvatarSelect}
                            className="hidden"
                        />
                        <button
                            type="button"
                            onClick={() => fileInputRef.current?.click()}
                            disabled={isUploadingAvatar}
                            className="inline-flex items-center space-x-2 px-4 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold text-xs uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                        >
                            <Camera className="w-4 h-4" />
                            <span>Ubah Foto Profil</span>
                        </button>

                        {avatarUrl && (
                            <button
                                type="button"
                                onClick={handleRemoveAvatar}
                                disabled={isUploadingAvatar}
                                className="inline-flex items-center space-x-1.5 px-3.5 py-2.5 rounded-button bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-xs transition disabled:opacity-50"
                            >
                                <Trash2 className="w-3.5 h-3.5" />
                                <span>Hapus</span>
                            </button>
                        )}
                    </div>
                </div>

                {avatarAlert && (
                    <div
                        className={`p-3.5 rounded-[12px] text-xs font-semibold border flex items-center space-x-2 ${
                            avatarAlert.type === 'success'
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                : 'bg-rose-50 border-rose-200 text-rose-800'
                        }`}
                    >
                        {avatarAlert.type === 'success' ? (
                            <CheckCircle2 className="w-4 h-4 flex-shrink-0" />
                        ) : (
                            <AlertCircle className="w-4 h-4 flex-shrink-0" />
                        )}
                        <span>{avatarAlert.text}</span>
                    </div>
                )}

                {/* Form Data Pribadi */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5">
                    <div className="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <User className="w-4 h-4 text-honk-blue" />
                        <h3 className="font-bold text-slate-900 text-base">Informasi Pribadi & Alamat</h3>
                    </div>

                    {infoAlert && (
                        <div
                            className={`p-3.5 rounded-[12px] text-xs font-semibold border flex items-center space-x-2 ${
                                infoAlert.type === 'success'
                                    ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                    : 'bg-rose-50 border-rose-200 text-rose-800'
                            }`}
                        >
                            {infoAlert.type === 'success' ? (
                                <CheckCircle2 className="w-4 h-4 flex-shrink-0" />
                            ) : (
                                <AlertCircle className="w-4 h-4 flex-shrink-0" />
                            )}
                            <span>{infoAlert.text}</span>
                        </div>
                    )}

                    <form onSubmit={handleSaveInfo} className="space-y-4 text-xs">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Nama Lengkap
                                </label>
                                <input
                                    type="text"
                                    value={infoForm.name}
                                    onChange={(e) => setInfoForm({ ...infoForm, name: e.target.value })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>

                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Nomor Telepon / WhatsApp
                                </label>
                                <div className="relative">
                                    <Phone className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                    <input
                                        type="text"
                                        value={infoForm.phone}
                                        onChange={(e) => setInfoForm({ ...infoForm, phone: e.target.value })}
                                        placeholder="Contoh: +62 812-3456-7890"
                                        className="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                </div>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Kota / Wilayah
                                </label>
                                <div className="relative">
                                    <MapPin className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                    <input
                                        type="text"
                                        value={infoForm.city}
                                        onChange={(e) => setInfoForm({ ...infoForm, city: e.target.value })}
                                        placeholder="Contoh: Jakarta Selatan"
                                        className="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Bio Singkat
                                </label>
                                <input
                                    type="text"
                                    value={infoForm.bio}
                                    onChange={(e) => setInfoForm({ ...infoForm, bio: e.target.value })}
                                    placeholder="Contoh: Full-Stack Developer"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Alamat Lengkap
                            </label>
                            <textarea
                                rows="3"
                                value={infoForm.address}
                                onChange={(e) => setInfoForm({ ...infoForm, address: e.target.value })}
                                placeholder="Jalan, nomor rumah, kecamatan, kota, kode pos..."
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                        </div>

                        <div className="flex justify-end pt-2">
                            <button
                                type="submit"
                                disabled={isSavingInfo}
                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                {isSavingInfo ? <Loader2 className="w-4 h-4 animate-spin" /> : <Save className="w-4 h-4" />}
                                <span>{isSavingInfo ? 'Menyimpan...' : 'Simpan Data Profil'}</span>
                            </button>
                        </div>
                    </form>
                </div>

                {/* Grid Keamanan Sensitif: Ubah Email & Kata Sandi via OTP */}
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {/* Ubah Alamat Email */}
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                        <div className="border-b border-slate-100 pb-3">
                            <h3 className="font-bold text-slate-900 text-base flex items-center space-x-2">
                                <Mail className="w-4 h-4 text-honk-blue" />
                                <span>Ubah Alamat Email (Verifikasi OTP)</span>
                            </h3>
                            <p className="text-[11px] text-slate-500 mt-1">
                                Memerlukan konfirmasi kode OTP ke email baru. Setelah berhasil, Anda wajib masuk ulang.
                            </p>
                        </div>

                        {emailAlert && (
                            <div
                                className={`p-3 rounded-button text-xs font-semibold border ${
                                    emailAlert.type === 'success'
                                        ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                        : 'bg-rose-50 border-rose-200 text-rose-800'
                                }`}
                            >
                                {emailAlert.text}
                            </div>
                        )}

                        {emailDevOtp && (
                            <div className="p-3 rounded-button bg-blue-50 border border-blue-200 text-xs text-blue-900">
                                <span className="font-semibold">Kode OTP Pengujian Lokal: </span>
                                <span className="font-mono font-bold text-honk-blue">{emailDevOtp}</span>
                            </div>
                        )}

                        {emailStep === 1 ? (
                            <form onSubmit={handleRequestEmailOtp} className="space-y-3.5 text-xs">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                        Email Saat Ini
                                    </label>
                                    <input
                                        type="email"
                                        value={profileUser.email || ''}
                                        disabled
                                        className="w-full p-2.5 bg-slate-100 border border-slate-200 rounded-button text-slate-500 font-mono"
                                    />
                                </div>
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                        Alamat Email Baru
                                    </label>
                                    <input
                                        type="email"
                                        value={newEmail}
                                        onChange={(e) => setNewEmail(e.target.value)}
                                        placeholder="emailbaru@domain.com"
                                        required
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                                    />
                                </div>
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                        Konfirmasi Kata Sandi Saat Ini
                                    </label>
                                    <input
                                        type="password"
                                        value={emailCurrentPassword}
                                        onChange={(e) => setEmailCurrentPassword(e.target.value)}
                                        required
                                        placeholder="Masukkan kata sandi saat ini"
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    disabled={isEmailBusy}
                                    className="w-full py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider transition shadow-soft disabled:opacity-50"
                                >
                                    {isEmailBusy ? 'Mengirim Kode OTP...' : 'Kirim Kode OTP ke Email Baru'}
                                </button>
                            </form>
                        ) : (
                            <form onSubmit={handleVerifyEmailOtp} className="space-y-3.5 text-xs">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                        Masukkan 6 Digit Kode OTP
                                    </label>
                                    <input
                                        type="text"
                                        maxLength={6}
                                        value={emailOtp}
                                        onChange={(e) => setEmailOtp(e.target.value.replace(/\D/g, ''))}
                                        placeholder="000000"
                                        required
                                        className="w-full p-3 bg-slate-50 border border-slate-300 rounded-button text-center text-xl font-mono font-bold tracking-[0.4em] text-slate-900 focus:bg-white focus:border-honk-blue"
                                    />
                                </div>
                                <div className="flex items-center space-x-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setEmailStep(1);
                                            setEmailOtp('');
                                        }}
                                        className="px-4 py-2.5 rounded-button bg-slate-100 text-slate-700 font-bold"
                                    >
                                        Kembali
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={isEmailBusy || emailOtp.length !== 6}
                                        className="flex-1 py-2.5 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold uppercase tracking-wider flex items-center justify-center space-x-1.5 disabled:opacity-50"
                                    >
                                        <ShieldCheck className="w-4 h-4" />
                                        <span>{isEmailBusy ? 'Memverifikasi...' : 'Verifikasi & Ubah Email'}</span>
                                    </button>
                                </div>
                            </form>
                        )}
                    </div>

                    {/* Ubah Kata Sandi */}
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                        <div className="border-b border-slate-100 pb-3">
                            <h3 className="font-bold text-slate-900 text-base flex items-center space-x-2">
                                <KeyRound className="w-4 h-4 text-honk-blue" />
                                <span>Ubah Kata Sandi (Verifikasi OTP)</span>
                            </h3>
                            <p className="text-[11px] text-slate-500 mt-1">
                                Memerlukan konfirmasi kode OTP ke email Anda. Setelah berhasil, Anda wajib masuk ulang.
                            </p>
                        </div>

                        {passAlert && (
                            <div
                                className={`p-3 rounded-button text-xs font-semibold border ${
                                    passAlert.type === 'success'
                                        ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                        : 'bg-rose-50 border-rose-200 text-rose-800'
                                }`}
                            >
                                {passAlert.text}
                            </div>
                        )}

                        {passDevOtp && (
                            <div className="p-3 rounded-button bg-blue-50 border border-blue-200 text-xs text-blue-900">
                                <span className="font-semibold">Kode OTP Pengujian Lokal: </span>
                                <span className="font-mono font-bold text-honk-blue">{passDevOtp}</span>
                            </div>
                        )}

                        {passStep === 1 ? (
                            <form onSubmit={handleRequestPassOtp} className="space-y-3.5 text-xs">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                        Kata Sandi Saat Ini
                                    </label>
                                    <input
                                        type="password"
                                        value={currentPassword}
                                        onChange={(e) => setCurrentPassword(e.target.value)}
                                        required
                                        placeholder="Masukkan kata sandi saat ini"
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                                    />
                                </div>
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                        Kata Sandi Baru (Min. 8 Karakter)
                                    </label>
                                    <input
                                        type="password"
                                        value={newPassword}
                                        onChange={(e) => setNewPassword(e.target.value)}
                                        required
                                        minLength={8}
                                        placeholder="Masukkan kata sandi baru"
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                                    />
                                </div>
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                        Konfirmasi Kata Sandi Baru
                                    </label>
                                    <input
                                        type="password"
                                        value={newPasswordConfirmation}
                                        onChange={(e) => setNewPasswordConfirmation(e.target.value)}
                                        required
                                        minLength={8}
                                        placeholder="Ulangi kata sandi baru"
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    disabled={isPassBusy}
                                    className="w-full py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider transition shadow-soft disabled:opacity-50"
                                >
                                    {isPassBusy ? 'Mengirim Kode OTP...' : 'Kirim Kode OTP Konfirmasi'}
                                </button>
                            </form>
                        ) : (
                            <form onSubmit={handleVerifyPassOtp} className="space-y-3.5 text-xs">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                        Masukkan 6 Digit Kode OTP
                                    </label>
                                    <input
                                        type="text"
                                        maxLength={6}
                                        value={passOtp}
                                        onChange={(e) => setPassOtp(e.target.value.replace(/\D/g, ''))}
                                        placeholder="000000"
                                        required
                                        className="w-full p-3 bg-slate-50 border border-slate-300 rounded-button text-center text-xl font-mono font-bold tracking-[0.4em] text-slate-900 focus:bg-white focus:border-honk-blue"
                                    />
                                </div>
                                <div className="flex items-center space-x-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setPassStep(1);
                                            setPassOtp('');
                                        }}
                                        className="px-4 py-2.5 rounded-button bg-slate-100 text-slate-700 font-bold"
                                    >
                                        Kembali
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={isPassBusy || passOtp.length !== 6}
                                        className="flex-1 py-2.5 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold uppercase tracking-wider flex items-center justify-center space-x-1.5 disabled:opacity-50"
                                    >
                                        <Lock className="w-4 h-4" />
                                        <span>{isPassBusy ? 'Memverifikasi...' : 'Verifikasi & Ubah Kata Sandi'}</span>
                                    </button>
                                </div>
                            </form>
                        )}
                    </div>
                </div>
            </div>
        </DashboardLayout>
    );
}
