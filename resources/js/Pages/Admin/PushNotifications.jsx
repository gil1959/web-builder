import React, { useEffect, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import ColorPicker from '../../Components/ColorPicker';
import axios from 'axios';
import {
    Bell,
    Send,
    Save,
    Key,
    CheckCircle2,
    AlertCircle,
    Loader2,
    Radio,
    RefreshCw,
    Search,
    X,
    UserCheck,
} from 'lucide-react';

export default function PushNotifications({
    widgetConfig: initConfig = {},
    notifications: initNotifications = [],
    stats = {},
    users: initialUsers = [],
}) {
    const [widget, setWidget] = useState(initConfig);
    const [notifications, setNotifications] = useState(initNotifications);
    const [savingWidget, setSavingWidget] = useState(false);
    const [regeneratingKeys, setRegeneratingKeys] = useState(false);

    // Send Notification Form States
    const [title, setTitle] = useState('');
    const [body, setBody] = useState('');
    const [actionUrl, setActionUrl] = useState('/');
    const [target, setTarget] = useState('all');
    const [targetUserId, setTargetUserId] = useState('');
    const [selectedUser, setSelectedUser] = useState(null);
    const [userQuery, setUserQuery] = useState('');
    const [userResults, setUserResults] = useState(initialUsers.slice(0, 12));
    const [searchingUsers, setSearchingUsers] = useState(false);
    const [dropdownOpen, setDropdownOpen] = useState(false);
    const [iconFile, setIconFile] = useState(null);
    const [sending, setSending] = useState(false);

    const [alert, setAlert] = useState(null);

    useEffect(() => {
        if (target !== 'specific') return;
        const timer = setTimeout(async () => {
            setSearchingUsers(true);
            try {
                const res = await axios.get('/admin/push-notifications/search-users', {
                    params: { q: userQuery },
                });
                if (res.data?.users) {
                    setUserResults(res.data.users);
                }
            } catch (e) {
                const qLower = userQuery.trim().toLowerCase();
                setUserResults(
                    initialUsers
                        .filter(
                            (u) =>
                                !qLower ||
                                u.name?.toLowerCase().includes(qLower) ||
                                u.email?.toLowerCase().includes(qLower)
                        )
                        .slice(0, 15)
                );
            } finally {
                setSearchingUsers(false);
            }
        }, 250);

        return () => clearTimeout(timer);
    }, [userQuery, target]);

    const handleSaveWidget = async (e) => {
        e.preventDefault();
        setSavingWidget(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/push-notifications/settings', widget);
            if (res.data?.status === 'success') {
                setAlert({ type: 'success', text: res.data.message });
                router.reload({ only: ['site_settings'] });
            }
        } catch (err) {
            setAlert({ type: 'error', text: err.response?.data?.message || 'Gagal menyimpan pengaturan widget.' });
        } finally {
            setSavingWidget(false);
        }
    };

    const handleRegenerateKeys = async () => {
        if (!window.confirm('Membuat ulang kunci VAPID akan meminta subscriber lama berlangganan ulang. Lanjutkan?')) return;
        setRegeneratingKeys(true);
        try {
            const res = await axios.post('/admin/push-notifications/regenerate-keys');
            if (res.data?.status === 'success') {
                setWidget((prev) => ({ ...prev, vapid_public_key: res.data.public_key }));
                setAlert({ type: 'success', text: res.data.message });
            }
        } finally {
            setRegeneratingKeys(false);
        }
    };

    const handleSendNotification = async (e) => {
        e.preventDefault();
        if (target === 'specific' && !targetUserId) {
            setAlert({ type: 'error', text: 'Silakan cari dan pilih pengguna tujuan terlebih dahulu.' });
            return;
        }
        setSending(true);
        setAlert(null);

        try {
            const fd = new FormData();
            fd.append('title', title);
            fd.append('body', body);
            fd.append('action_url', actionUrl);
            fd.append('target', target);
            if (target === 'specific' && targetUserId) {
                fd.append('target_user_id', targetUserId);
            }
            if (iconFile) {
                fd.append('icon_file', iconFile);
            }

            const res = await axios.post('/admin/push-notifications/send', fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });

            if (res.data?.status === 'success') {
                setNotifications((prev) => [res.data.notification, ...prev]);
                setTitle('');
                setBody('');
                setActionUrl('/');
                setIconFile(null);
                setAlert({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlert({ type: 'error', text: err.response?.data?.message || 'Gagal mengirim push notifikasi.' });
        } finally {
            setSending(false);
        }
    };

    return (
        <DashboardLayout activeTab="push-notifications" isAdmin={true} pageTitle="Push Notifikasi & Widget">
            <Head title="Admin | Push Notifikasi & Widget" />

            <div className="space-y-6 text-xs">
                {/* Summary Stats */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft">
                        <span className="text-[11px] font-bold uppercase text-slate-500">Subscriber Browser Aktif</span>
                        <p className="text-2xl font-black text-honk-blue font-mono mt-1">
                            {stats.active_subscribers || 0}
                        </p>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft">
                        <span className="text-[11px] font-bold uppercase text-slate-500">Pengguna Terdaftar</span>
                        <p className="text-2xl font-black text-emerald-600 font-mono mt-1">
                            {stats.registered_subscribers || 0}
                        </p>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft">
                        <span className="text-[11px] font-bold uppercase text-slate-500">Pengunjung Tamu</span>
                        <p className="text-2xl font-black text-slate-900 font-mono mt-1">
                            {stats.guest_subscribers || 0}
                        </p>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft">
                        <span className="text-[11px] font-bold uppercase text-slate-500">Notifikasi Terkirim</span>
                        <p className="text-2xl font-black text-indigo-600 font-mono mt-1">
                            {stats.total_sent || 0}
                        </p>
                    </div>
                </div>

                {alert && (
                    <div
                        className={`p-4 rounded-[12px] font-semibold border flex items-center space-x-2 ${
                            alert.type === 'success'
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                : 'bg-rose-50 border-rose-200 text-rose-800'
                        }`}
                    >
                        {alert.type === 'success' ? (
                            <CheckCircle2 className="w-4 h-4 flex-shrink-0" />
                        ) : (
                            <AlertCircle className="w-4 h-4 flex-shrink-0" />
                        )}
                        <span>{alert.text}</span>
                    </div>
                )}

                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    {/* Kiri: Kirim Notifikasi Baru */}
                    <form
                        onSubmit={handleSendNotification}
                        className="lg:col-span-7 bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4"
                    >
                        <div className="flex items-center space-x-2.5 border-b border-slate-100 pb-3">
                            <div className="w-9 h-9 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center">
                                <Send className="w-4 h-4" />
                            </div>
                            <div>
                                <h2 className="text-base font-bold text-slate-900">Kirim Push Notifikasi Baru</h2>
                                <p className="text-slate-500">Kirim notifikasi langsung ke browser perangkat subscriber dan widget pengumuman.</p>
                            </div>
                        </div>

                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Judul Notifikasi
                            </label>
                            <input
                                type="text"
                                value={title}
                                onChange={(e) => setTitle(e.target.value)}
                                placeholder="Contoh: Pembaruan Model AI Gemini Terbaru Telah Hadir"
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-semibold focus:bg-white focus:border-honk-blue"
                            />
                        </div>

                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Isi Pesan Notifikasi
                            </label>
                            <textarea
                                rows="3"
                                value={body}
                                onChange={(e) => setBody(e.target.value)}
                                placeholder="Tuliskan pesan singkat yang menarik perhatian pengguna..."
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                            />
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Target Penerima
                                </label>
                                <select
                                    value={target}
                                    onChange={(e) => {
                                        setTarget(e.target.value);
                                        if (e.target.value !== 'specific') {
                                            setDropdownOpen(false);
                                        }
                                    }}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                                >
                                    <option value="all">Semua Pengunjung &amp; Pengguna</option>
                                    <option value="registered">Pengguna Terdaftar Saja</option>
                                    <option value="pro">Pelanggan Paket Pro</option>
                                    <option value="starter">Pengguna Paket Pemula</option>
                                    <option value="specific">Pengguna Tertentu (Cari Nama / Email)</option>
                                </select>
                            </div>

                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    URL Tujuan saat Diklik
                                </label>
                                <input
                                    type="text"
                                    value={actionUrl}
                                    onChange={(e) => setActionUrl(e.target.value)}
                                    placeholder="/artikel atau https://domain.com/promo"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900 focus:bg-white focus:border-honk-blue"
                                />
                            </div>
                        </div>

                        {target === 'specific' && (
                            <div className="p-4 rounded-[12px] bg-blue-50/50 border border-blue-200/80 space-y-2.5 relative">
                                <label className="block font-bold uppercase tracking-wider text-slate-700">
                                    Cari &amp; Pilih Pengguna Tujuan (Nama atau Email)
                                </label>

                                {selectedUser ? (
                                    <div className="flex items-center justify-between p-2.5 rounded-button bg-white border border-honk-blue shadow-xs">
                                        <div className="flex items-center space-x-2.5 min-w-0">
                                            {selectedUser.avatar_url ? (
                                                <img
                                                    src={selectedUser.avatar_url}
                                                    alt={selectedUser.name}
                                                    className="w-8 h-8 rounded-full object-cover flex-shrink-0"
                                                />
                                            ) : (
                                                <div className="w-8 h-8 rounded-full bg-blue-100 text-honk-blue font-bold flex items-center justify-center uppercase flex-shrink-0">
                                                    {selectedUser.name?.slice(0, 2) || 'US'}
                                                </div>
                                            )}
                                            <div className="min-w-0">
                                                <p className="font-bold text-slate-900 truncate flex items-center space-x-1">
                                                    <UserCheck className="w-3.5 h-3.5 text-emerald-600 flex-shrink-0" />
                                                    <span>{selectedUser.name}</span>
                                                </p>
                                                <p className="text-[11px] text-slate-500 font-mono truncate">{selectedUser.email}</p>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setSelectedUser(null);
                                                setTargetUserId('');
                                                setDropdownOpen(true);
                                            }}
                                            className="p-1.5 rounded bg-slate-100 hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition"
                                            title="Ganti Pengguna"
                                        >
                                            <X className="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                ) : (
                                    <div className="relative">
                                        <div className="relative">
                                            <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                            <input
                                                type="text"
                                                value={userQuery}
                                                onFocus={() => setDropdownOpen(true)}
                                                onChange={(e) => {
                                                    setUserQuery(e.target.value);
                                                    setDropdownOpen(true);
                                                }}
                                                placeholder="Ketik nama atau alamat email pengguna..."
                                                className="w-full pl-9 pr-9 py-2.5 bg-white border border-slate-300 rounded-button text-slate-900 focus:border-honk-blue focus:ring-1 focus:ring-honk-blue"
                                            />
                                            {searchingUsers && (
                                                <Loader2 className="w-4 h-4 text-honk-blue animate-spin absolute right-3 top-1/2 -translate-y-1/2" />
                                            )}
                                        </div>

                                        {dropdownOpen && (
                                            <div className="mt-1.5 max-h-52 overflow-y-auto bg-white border border-slate-200 rounded-button shadow-lg divide-y divide-slate-100 z-20">
                                                {userResults.length === 0 ? (
                                                    <div className="p-3 text-center text-slate-400">
                                                        Tidak ada pengguna yang cocok dengan "{userQuery}".
                                                    </div>
                                                ) : (
                                                    userResults.map((u) => (
                                                        <button
                                                            key={u.id}
                                                            type="button"
                                                            onClick={() => {
                                                                setSelectedUser(u);
                                                                setTargetUserId(String(u.id));
                                                                setDropdownOpen(false);
                                                            }}
                                                            className="w-full p-2.5 text-left hover:bg-blue-50 flex items-center justify-between gap-2 transition"
                                                        >
                                                            <div className="flex items-center space-x-2.5 min-w-0">
                                                                {u.avatar_url ? (
                                                                    <img
                                                                        src={u.avatar_url}
                                                                        alt={u.name}
                                                                        className="w-7 h-7 rounded-full object-cover flex-shrink-0"
                                                                    />
                                                                ) : (
                                                                    <div className="w-7 h-7 rounded-full bg-blue-50 text-honk-blue font-bold text-[10px] flex items-center justify-center uppercase flex-shrink-0">
                                                                        {u.name?.slice(0, 2) || 'US'}
                                                                    </div>
                                                                )}
                                                                <div className="min-w-0">
                                                                    <p className="font-bold text-slate-900 truncate">{u.name}</p>
                                                                    <p className="text-[11px] text-slate-500 font-mono truncate">{u.email}</p>
                                                                </div>
                                                            </div>
                                                            <span className="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold uppercase flex-shrink-0">
                                                                {u.plan || 'starter'}
                                                            </span>
                                                        </button>
                                                    ))
                                                )}
                                            </div>
                                        )}
                                    </div>
                                )}
                            </div>
                        )}

                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Ikon Notifikasi (Opsional)
                            </label>
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                onChange={(e) => setIconFile(e.target.files?.[0] || null)}
                                className="w-full text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-button file:border-0 file:text-[11px] file:font-bold file:bg-blue-50 file:text-honk-blue cursor-pointer"
                            />
                        </div>

                        <div className="pt-2 flex justify-end">
                            <button
                                type="submit"
                                disabled={sending}
                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                {sending ? <Loader2 className="w-4 h-4 animate-spin" /> : <Radio className="w-4 h-4" />}
                                <span>{sending ? 'Mengirimkan...' : 'Kirim Push Notifikasi'}</span>
                            </button>
                        </div>
                    </form>

                    {/* Kanan: Pengaturan Widget Push Notifikasi */}
                    <form
                        onSubmit={handleSaveWidget}
                        className="lg:col-span-5 bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4"
                    >
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div className="flex items-center space-x-2">
                                <Bell className="w-4 h-4 text-honk-blue" />
                                <h3 className="font-bold text-base text-slate-900">Pengaturan Widget</h3>
                            </div>
                            <label className="inline-flex items-center space-x-2 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={Boolean(widget.is_enabled)}
                                    onChange={(e) => setWidget({ ...widget, is_enabled: e.target.checked })}
                                    className="rounded border-slate-300 text-honk-blue w-4 h-4"
                                />
                                <span className="font-bold text-slate-700">Aktif</span>
                            </label>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">Posisi Floating Widget</label>
                            <select
                                value={widget.position || 'bottom-right'}
                                onChange={(e) => setWidget({ ...widget, position: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            >
                                <option value="bottom-right">Kanan Bawah (Bottom Right)</option>
                                <option value="bottom-left">Kiri Bawah (Bottom Left)</option>
                            </select>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">Judul Widget</label>
                            <input
                                type="text"
                                value={widget.title || ''}
                                onChange={(e) => setWidget({ ...widget, title: e.target.value })}
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>

                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">Teks Ajakan Langganan</label>
                            <textarea
                                rows="3"
                                value={widget.prompt_text || ''}
                                onChange={(e) => setWidget({ ...widget, prompt_text: e.target.value })}
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>

                        <ColorPicker
                            label="Warna Aksen Widget"
                            value={widget.accent_color || '#008fff'}
                            defaultValue="#008fff"
                            onChange={(val) => setWidget({ ...widget, accent_color: val })}
                        />

                        <div className="p-3 bg-slate-50 border border-slate-200 rounded-button space-y-2">
                            <div className="flex items-center justify-between">
                                <span className="font-bold text-slate-700 flex items-center space-x-1">
                                    <Key className="w-3.5 h-3.5 text-honk-blue" />
                                    <span>VAPID Public Key</span>
                                </span>
                                <button
                                    type="button"
                                    onClick={handleRegenerateKeys}
                                    disabled={regeneratingKeys}
                                    className="text-[11px] font-bold text-honk-blue hover:underline flex items-center space-x-1"
                                >
                                    <RefreshCw className={`w-3 h-3 ${regeneratingKeys ? 'animate-spin' : ''}`} />
                                    <span>Regenerate</span>
                                </button>
                            </div>
                            <p className="font-mono text-[10px] text-slate-500 break-all">
                                {widget.vapid_public_key || 'Belum dibuat'}
                            </p>
                        </div>

                        <button
                            type="submit"
                            disabled={savingWidget}
                            className="w-full py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition flex items-center justify-center space-x-2 disabled:opacity-50"
                        >
                            <Save className="w-4 h-4" />
                            <span>{savingWidget ? 'Menyimpan...' : 'Simpan Widget Settings'}</span>
                        </button>
                    </form>
                </div>

                {/* Riwayat Notifikasi Terkirim */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] shadow-soft overflow-hidden">
                    <div className="p-5 border-b border-slate-100">
                        <h3 className="font-bold text-sm text-slate-900">Riwayat Push Notifikasi Terkirim</h3>
                    </div>

                    {notifications.length === 0 ? (
                        <div className="p-10 text-center text-slate-400">
                            Belum ada push notifikasi yang dikirimkan.
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-xs text-slate-700">
                                <thead className="bg-slate-50 text-[10px] uppercase font-bold text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th className="p-4">Judul &amp; Pesan</th>
                                        <th className="p-4">Target</th>
                                        <th className="p-4">URL Tujuan</th>
                                        <th className="p-4">Web Push Terkirim</th>
                                        <th className="p-4">Waktu</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {notifications.map((n) => (
                                        <tr key={n.id} className="hover:bg-slate-50/70">
                                            <td className="p-4">
                                                <p className="font-bold text-slate-900">{n.title}</p>
                                                <p className="text-[11px] text-slate-500 line-clamp-2 mt-0.5">{n.body}</p>
                                            </td>
                                            <td className="p-4">
                                                <span className="px-2 py-0.5 rounded bg-blue-50 text-honk-blue font-bold uppercase text-[10px]">
                                                    {n.target}
                                                </span>
                                                {n.target === 'specific' && n.target_user && (
                                                    <p className="text-[11px] text-slate-600 mt-1 font-medium">
                                                        {n.target_user.name} ({n.target_user.email})
                                                    </p>
                                                )}
                                            </td>
                                            <td className="p-4 font-mono text-honk-blue">{n.action_url || '/'}</td>
                                            <td className="p-4 font-mono">
                                                <span className="text-emerald-700 font-bold">{n.sent_count} Sukses</span>
                                                {n.failed_count > 0 && (
                                                    <span className="text-rose-600 ml-2">{n.failed_count} Gagal</span>
                                                )}
                                            </td>
                                            <td className="p-4 text-slate-500">
                                                {new Date(n.sent_at || n.created_at).toLocaleString('id-ID')}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>
        </DashboardLayout>
    );
}
