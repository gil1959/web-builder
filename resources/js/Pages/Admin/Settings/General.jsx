import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '../../../Components/DashboardLayout';
import GoogleIndexingManager from '../../../Components/GoogleIndexingManager';
import Modal from '../../../Components/Modal';
import axios from 'axios';
import {
    Globe,
    Search,
    Phone,
    CreditCard,
    Activity,
    Send,
    Plug,
    Save,
    CheckCircle2,
    AlertCircle,
    Upload,
    Trash2,
    Plus,
    Power,
    Copy,
    Check,
    Mail,
    KeyRound,
    Loader2,
    Server,
    RefreshCw,
    Building2,
    Pencil,
} from 'lucide-react';

const TABS = [
    { key: 'identity', label: 'Identitas Web', icon: Globe },
    { key: 'seo', label: 'SEO Global', icon: Search },
    { key: 'contact', label: 'Kontak & Footer', icon: Phone },
    { key: 'payment', label: 'Pembayaran', icon: CreditCard },
    { key: 'tracking', label: 'Global Tracking', icon: Activity },
    { key: 'submit_url', label: 'Submit URL', icon: Send },
    { key: 'integrasi', label: 'Integrasi', icon: Plug },
];

export default function General({
    initialTab = 'identity',
    identity: initIdentity = {},
    seo: initSeo = {},
    contact: initContact = {},
    paymentOffline: initOffline = {},
    bankAccounts: initBanks = [],
    paymentTripay: initTripay = {},
    tracking: initTracking = {},
    submitUrl: initSubmitUrl = {},
    indexingDashboard = {},
    indexingOAuth = {},
    smtpConfig: initSmtp = {},
    googleAuth: initGoogle = {},
    hostingSubdomain: initSubdomain = {},
}) {
    const [activeTab, setActiveTab] = useState(
        TABS.some((t) => t.key === initialTab) ? initialTab : 'identity'
    );
    const [alert, setAlert] = useState(null);
    const [copiedKey, setCopiedKey] = useState(null);

    // 1. Identity States
    const [identity, setIdentity] = useState(initIdentity);
    const [logoFile, setLogoFile] = useState(null);
    const [faviconFile, setFaviconFile] = useState(null);
    const [savingIdentity, setSavingIdentity] = useState(false);

    // 2. SEO States
    const [seo, setSeo] = useState(initSeo);
    const [ogImageFile, setOgImageFile] = useState(null);
    const [savingSeo, setSavingSeo] = useState(false);

    // 3. Contact & Footer States
    const [contact, setContact] = useState({
        ...initContact,
        footer_col1_title: initContact.footer_col1_title ?? 'Fitur Inti',
        footer_col1_items: Array.isArray(initContact.footer_col1_items) ? initContact.footer_col1_items : [],
        footer_col2_title: initContact.footer_col2_title ?? 'Informasi & Legal',
        footer_col2_items: Array.isArray(initContact.footer_col2_items) ? initContact.footer_col2_items : [],
        footer_col3_title: initContact.footer_col3_title ?? 'Akses Portal',
        footer_col3_items: Array.isArray(initContact.footer_col3_items) ? initContact.footer_col3_items : [],
        footer_bottom_right_1: initContact.footer_bottom_right_1 ?? 'Standar Rekayasa Perangkat Lunak Indonesia',
        footer_bottom_right_2: initContact.footer_bottom_right_2 ?? 'Server Wilayah Indonesia',
    });
    const [savingContact, setSavingContact] = useState(false);

    // 4. Payment States (Offline + Manual Bank + TriPay)
    const [offline, setOffline] = useState({
        is_enabled: initOffline.is_enabled ?? true,
        unique_code_min: initOffline.unique_code_min ?? 101,
        unique_code_max: initOffline.unique_code_max ?? 999,
    });
    const [savingOffline, setSavingOffline] = useState(false);
    const [banks, setBanks] = useState(initBanks);
    const [newBank, setNewBank] = useState({
        bank_name: '',
        account_number: '',
        account_holder: '',
        swift_code: '',
        is_active: true,
    });
    const [newBankLogo, setNewBankLogo] = useState(null);
    const [savingBank, setSavingBank] = useState(false);
    const [editingBank, setEditingBank] = useState(null);
    const [editBankLogo, setEditBankLogo] = useState(null);
    const [savingEditBank, setSavingEditBank] = useState(false);

    const [tripay, setTripay] = useState({
        is_enabled: initTripay.is_enabled ?? true,
        merchant_code: initTripay.merchant_code || '',
        api_key: initTripay.api_key || '',
        private_key: initTripay.private_key || '',
        is_production: initTripay.is_production ?? false,
        callback_url: initTripay.callback_url || '',
    });
    const [savingTripay, setSavingTripay] = useState(false);
    const [testingTripay, setTestingTripay] = useState(false);

    // 5. Tracking States
    const [tracking, setTracking] = useState(initTracking);
    const [savingTracking, setSavingTracking] = useState(false);

    // 7. Integrasi States (SMTP + Google Login)
    const [smtp, setSmtp] = useState({
        mailer: initSmtp.mailer || 'log',
        host: initSmtp.host || '127.0.0.1',
        port: initSmtp.port || 2525,
        username: initSmtp.username || '',
        password: initSmtp.password || '',
        encryption: initSmtp.encryption || 'tls',
        from_address: initSmtp.from_address || 'noreply@vibecoder.my.id',
        from_name: initSmtp.from_name || 'VibeCoder PaaS',
    });
    const [savingSmtp, setSavingSmtp] = useState(false);
    const [testRecipient, setTestRecipient] = useState('');
    const [testingSmtp, setTestingSmtp] = useState(false);

    const [googleAuth, setGoogleAuth] = useState({
        is_enabled: initGoogle.is_enabled ?? false,
        client_id: initGoogle.client_id || '',
        client_secret: initGoogle.client_secret || '',
        redirect_uri: initGoogle.redirect_uri || '',
    });
    const [savingGoogle, setSavingGoogle] = useState(false);

    const [subdomainCfg, setSubdomainCfg] = useState({
        mode: initSubdomain.mode || 'path_live',
        root_domain: initSubdomain.root_domain || '',
        cpanel_host: initSubdomain.cpanel_host || '',
        cpanel_port: initSubdomain.cpanel_port || 2083,
        cpanel_username: initSubdomain.cpanel_username || '',
        cpanel_api_token: initSubdomain.cpanel_api_token || '',
        cpanel_document_root: initSubdomain.cpanel_document_root || 'public_html',
        nameserver_1: initSubdomain.nameserver_1 || '',
        nameserver_2: initSubdomain.nameserver_2 || '',
    });
    const [savingSubdomain, setSavingSubdomain] = useState(false);
    const [testingCpanel, setTestingCpanel] = useState(false);
    const [syncingSubdomains, setSyncingSubdomains] = useState(false);
    const [cpanelTestResult, setCpanelTestResult] = useState(null);

    const showNotice = (type, text) => {
        setAlert({ type, text });
    };

    const copyText = (val, key) => {
        navigator.clipboard?.writeText(val);
        setCopiedKey(key);
        setTimeout(() => setCopiedKey(null), 1800);
    };

    const handleSaveIdentity = async (e) => {
        e.preventDefault();
        setSavingIdentity(true);
        setAlert(null);
        try {
            const fd = new FormData();
            fd.append('site_name', identity.site_name || '');
            fd.append('site_badge', identity.site_badge || '');
            fd.append('site_tagline', identity.site_tagline || '');
            if (logoFile) fd.append('logo', logoFile);
            if (faviconFile) fd.append('favicon', faviconFile);

            const res = await axios.post('/admin/settings/general/identity', fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            if (res.data?.status === 'success') {
                setIdentity(res.data.identity);
                setLogoFile(null);
                setFaviconFile(null);
                showNotice('success', res.data.message);
                router.reload({ only: ['site_settings'] });
            }
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menyimpan identitas web.');
        } finally {
            setSavingIdentity(false);
        }
    };

    const handleRemoveIdentityAsset = async (field) => {
        setSavingIdentity(true);
        try {
            const fd = new FormData();
            fd.append('site_name', identity.site_name || 'VibeCoder PaaS');
            fd.append(field === 'logo' ? 'remove_logo' : 'remove_favicon', '1');
            const res = await axios.post('/admin/settings/general/identity', fd);
            if (res.data?.status === 'success') {
                setIdentity(res.data.identity);
                showNotice('success', 'Gambar berhasil dihapus.');
                router.reload({ only: ['site_settings'] });
            }
        } finally {
            setSavingIdentity(false);
        }
    };

    const handleSaveSeo = async (e) => {
        e.preventDefault();
        setSavingSeo(true);
        setAlert(null);
        try {
            const fd = new FormData();
            fd.append('meta_title', seo.meta_title || '');
            fd.append('meta_description', seo.meta_description || '');
            fd.append('meta_keywords', seo.meta_keywords || '');
            fd.append('meta_robots', seo.meta_robots || 'index, follow');
            if (ogImageFile) fd.append('og_image', ogImageFile);

            const res = await axios.post('/admin/settings/general/seo', fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            if (res.data?.status === 'success') {
                setSeo(res.data.seo);
                setOgImageFile(null);
                showNotice('success', res.data.message);
                router.reload({ only: ['site_settings'] });
            }
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menyimpan SEO Global.');
        } finally {
            setSavingSeo(false);
        }
    };

    const updateFooterColItem = (colKey, idx, field, val) => {
        setContact((prev) => {
            const list = Array.isArray(prev[colKey]) ? [...prev[colKey]] : [];
            list[idx] = { ...(list[idx] || { label: '', url: '' }), [field]: val };
            return { ...prev, [colKey]: list };
        });
    };

    const addFooterColItem = (colKey) => {
        setContact((prev) => {
            const list = Array.isArray(prev[colKey]) ? [...prev[colKey]] : [];
            list.push({ label: '', url: '' });
            return { ...prev, [colKey]: list };
        });
    };

    const removeFooterColItem = (colKey, idx) => {
        setContact((prev) => {
            const list = Array.isArray(prev[colKey]) ? [...prev[colKey]] : [];
            list.splice(idx, 1);
            return { ...prev, [colKey]: list };
        });
    };

    const handleSaveContact = async (e) => {
        e.preventDefault();
        setSavingContact(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/settings/general/contact', contact);
            if (res.data?.status === 'success') {
                if (res.data.contact) {
                    setContact(res.data.contact);
                }
                showNotice('success', res.data.message);
                router.reload({ only: ['site_settings'] });
            }
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menyimpan Kontak & Footer.');
        } finally {
            setSavingContact(false);
        }
    };

    const handleSaveOffline = async (e) => {
        e.preventDefault();
        setSavingOffline(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/settings/general/offline-payment', offline);
            showNotice('success', res.data.message);
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menyimpan kode unik pembayaran offline.');
        } finally {
            setSavingOffline(false);
        }
    };

    const handleAddBank = async (e) => {
        e.preventDefault();
        setSavingBank(true);
        setAlert(null);
        try {
            const fd = new FormData();
            fd.append('bank_name', newBank.bank_name);
            fd.append('account_number', newBank.account_number);
            fd.append('account_holder', newBank.account_holder);
            fd.append('swift_code', newBank.swift_code || '');
            fd.append('is_active', newBank.is_active ? '1' : '0');
            if (newBankLogo) {
                fd.append('logo', newBankLogo);
            }

            const res = await axios.post('/admin/bank-accounts', fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            if (res.data?.status === 'success') {
                setBanks((prev) => [res.data.bank, ...prev]);
                setNewBank({ bank_name: '', account_number: '', account_holder: '', swift_code: '', is_active: true });
                setNewBankLogo(null);
                showNotice('success', res.data.message || 'Rekening bank berhasil ditambahkan.');
            }
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menambahkan rekening bank.');
        } finally {
            setSavingBank(false);
        }
    };

    const handleUpdateBank = async (e) => {
        e.preventDefault();
        if (!editingBank) return;
        setSavingEditBank(true);
        setAlert(null);
        try {
            const fd = new FormData();
            fd.append('bank_name', editingBank.bank_name || '');
            fd.append('account_number', editingBank.account_number || '');
            fd.append('account_holder', editingBank.account_holder || '');
            fd.append('swift_code', editingBank.swift_code || '');
            fd.append('is_active', editingBank.is_active ? '1' : '0');
            if (editingBank.remove_logo) {
                fd.append('remove_logo', '1');
            }
            if (editBankLogo) {
                fd.append('logo', editBankLogo);
            }

            const res = await axios.post(`/admin/bank-accounts/${editingBank.id}`, fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            if (res.data?.status === 'success') {
                setBanks((prev) => prev.map((b) => (b.id === editingBank.id ? res.data.bank : b)));
                setEditingBank(null);
                setEditBankLogo(null);
                showNotice('success', res.data.message);
            }
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal memperbarui rekening bank.');
        } finally {
            setSavingEditBank(false);
        }
    };

    const handleToggleBank = async (bank) => {
        try {
            const res = await axios.post(`/admin/bank-accounts/${bank.id}/toggle`);
            if (res.data?.status === 'success') {
                setBanks((prev) => prev.map((b) => (b.id === bank.id ? { ...b, is_active: res.data.is_active } : b)));
            }
        } catch (err) {
            showNotice('error', 'Gagal mengubah status rekening.');
        }
    };

    const handleDeleteBank = async (bank) => {
        try {
            const res = await axios.delete(`/admin/bank-accounts/${bank.id}`);
            if (res.data?.status === 'success') {
                setBanks((prev) => prev.filter((b) => b.id !== bank.id));
                showNotice('success', res.data.message);
            }
        } catch (err) {
            showNotice('error', 'Gagal menghapus rekening bank.');
        }
    };

    const handleSaveTripay = async (e) => {
        e.preventDefault();
        setSavingTripay(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/settings/general/tripay-payment', tripay);
            showNotice('success', res.data.message);
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menyimpan pengaturan TriPay.');
        } finally {
            setSavingTripay(false);
        }
    };

    const handleTestTripay = async () => {
        if (!tripay.api_key) {
            showNotice('error', 'Isi API Key TriPay terlebih dahulu sebelum menguji koneksi.');
            return;
        }
        setTestingTripay(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/settings/general/tripay-test', {
                api_key: tripay.api_key,
                is_production: tripay.is_production,
            });
            showNotice('success', res.data.message);
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Pengujian koneksi TriPay gagal.');
        } finally {
            setTestingTripay(false);
        }
    };

    const handleSaveTracking = async (e) => {
        e.preventDefault();
        setSavingTracking(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/settings/general/tracking', tracking);
            showNotice('success', res.data.message);
            router.reload({ only: ['site_settings'] });
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menyimpan tracking script.');
        } finally {
            setSavingTracking(false);
        }
    };

    const handleSaveSmtp = async (e) => {
        e.preventDefault();
        setSavingSmtp(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/settings/general/smtp', smtp);
            showNotice('success', res.data.message);
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menyimpan pengaturan SMTP.');
        } finally {
            setSavingSmtp(false);
        }
    };

    const handleTestSmtp = async (e) => {
        e.preventDefault();
        if (!testRecipient) return;
        setTestingSmtp(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/settings/general/smtp-test', { recipient: testRecipient });
            showNotice('success', res.data.message);
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal mengirim email uji coba.');
        } finally {
            setTestingSmtp(false);
        }
    };

    const handleSaveGoogleAuth = async (e) => {
        e.preventDefault();
        setSavingGoogle(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/settings/general/google-auth', googleAuth);
            showNotice('success', res.data.message);
            router.reload({ only: ['site_settings', 'indexingOAuth', 'indexingDashboard'] });
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menyimpan pengaturan Google Login.');
        } finally {
            setSavingGoogle(false);
        }
    };

    const handleSaveSubdomain = async (e) => {
        e.preventDefault();
        setSavingSubdomain(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/settings/general/subdomain', subdomainCfg);
            if (res.data?.hostingSubdomain) {
                setSubdomainCfg(res.data.hostingSubdomain);
            }
            showNotice('success', res.data.message);
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menyimpan konfigurasi subdomain real.');
        } finally {
            setSavingSubdomain(false);
        }
    };

    const handleTestCpanel = async () => {
        setTestingCpanel(true);
        setCpanelTestResult(null);
        try {
            const res = await axios.post('/admin/settings/general/subdomain-test-cpanel', {
                cpanel_host: subdomainCfg.cpanel_host,
                cpanel_port: subdomainCfg.cpanel_port,
                cpanel_username: subdomainCfg.cpanel_username,
                cpanel_api_token: subdomainCfg.cpanel_api_token,
            });
            setCpanelTestResult({
                type: 'success',
                text: res.data.message,
                domains: res.data.domains || [],
                nameservers: res.data.nameservers || [],
            });
            if (Array.isArray(res.data?.nameservers) && res.data.nameservers.length > 0) {
                setSubdomainCfg((prev) => ({
                    ...prev,
                    nameserver_1: prev.nameserver_1 || res.data.nameservers[0] || '',
                    nameserver_2: prev.nameserver_2 || res.data.nameservers[1] || '',
                }));
            }
        } catch (err) {
            setCpanelTestResult({ type: 'error', text: err.response?.data?.message || 'Gagal terhubung ke cPanel UAPI.' });
        } finally {
            setTestingCpanel(false);
        }
    };

    const handleSyncSubdomains = async () => {
        setSyncingSubdomains(true);
        setAlert(null);
        try {
            const res = await axios.post('/admin/settings/general/subdomain-sync-all');
            showNotice('success', res.data.message);
        } catch (err) {
            showNotice('error', err.response?.data?.message || 'Gagal menyinkronkan proyek ke cPanel.');
        } finally {
            setSyncingSubdomains(false);
        }
    };

    return (
        <DashboardLayout activeTab="settings-general" isAdmin={true} pageTitle="Pengaturan General">
            <Head title="Admin | Pengaturan General" />

            <div className="space-y-6">
                {/* Horizontal Tab Navigation */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] p-2 shadow-soft overflow-x-auto">
                    <div className="flex items-center space-x-1 min-w-max">
                        {TABS.map((tab) => {
                            const Icon = tab.icon;
                            const isActive = activeTab === tab.key;
                            return (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => {
                                        setActiveTab(tab.key);
                                        setAlert(null);
                                    }}
                                    className={`flex items-center space-x-2 px-4 py-2.5 rounded-button text-xs font-bold transition ${
                                        isActive
                                            ? 'bg-honk-blue text-white shadow-soft'
                                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                                    }`}
                                >
                                    <Icon className="w-4 h-4" />
                                    <span>{tab.label}</span>
                                </button>
                            );
                        })}
                    </div>
                </div>

                {alert && (
                    <div
                        className={`p-4 rounded-[12px] text-xs font-semibold border flex items-center space-x-2 ${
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

                {/* TAB 1: IDENTITAS WEB */}
                {activeTab === 'identity' && (
                    <form
                        onSubmit={handleSaveIdentity}
                        className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-6 text-xs"
                    >
                        <div className="border-b border-slate-100 pb-4">
                            <h2 className="text-base font-bold text-slate-900">Identitas Website</h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Atur nama brand, tagline, logo navbar, serta ikon favicon browser secara mandiri.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Nama Website
                                </label>
                                <input
                                    type="text"
                                    value={identity.site_name || ''}
                                    onChange={(e) => setIdentity({ ...identity, site_name: e.target.value })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                                />
                            </div>

                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Badge Label (Opsional)
                                </label>
                                <input
                                    type="text"
                                    value={identity.site_badge || ''}
                                    onChange={(e) => setIdentity({ ...identity, site_badge: e.target.value })}
                                    placeholder="Contoh: PaaS"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Tagline Website
                            </label>
                            <input
                                type="text"
                                value={identity.site_tagline || ''}
                                onChange={(e) => setIdentity({ ...identity, site_tagline: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                            />
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                            {/* Upload Logo */}
                            <div className="p-4 rounded-[12px] bg-slate-50 border border-slate-200 space-y-3">
                                <label className="block font-bold uppercase tracking-wider text-slate-700">
                                    Logo Website
                                </label>
                                {(logoFile || identity.logo_url) && (
                                    <div className="p-3 bg-white rounded-button border border-slate-200 flex items-center justify-between">
                                        <img
                                            src={logoFile ? URL.createObjectURL(logoFile) : identity.logo_url}
                                            alt="Logo Preview"
                                            className="h-12 object-contain"
                                        />
                                        {identity.logo_url && !logoFile && (
                                            <button
                                                type="button"
                                                onClick={() => handleRemoveIdentityAsset('logo')}
                                                className="text-rose-600 hover:text-rose-700 p-1.5"
                                                title="Hapus Logo"
                                            >
                                                <Trash2 className="w-4 h-4" />
                                            </button>
                                        )}
                                    </div>
                                )}
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                    onChange={(e) => setLogoFile(e.target.files?.[0] || null)}
                                    className="w-full text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-button file:border-0 file:text-xs file:font-bold file:bg-honk-blue file:text-white cursor-pointer"
                                />
                                <p className="text-[11px] text-slate-400">Format PNG, JPG, SVG, WebP. Maksimal 4 MB.</p>
                            </div>

                            {/* Upload Favicon */}
                            <div className="p-4 rounded-[12px] bg-slate-50 border border-slate-200 space-y-3">
                                <label className="block font-bold uppercase tracking-wider text-slate-700">
                                    Favicon Browser
                                </label>
                                {(faviconFile || identity.favicon_url) && (
                                    <div className="p-3 bg-white rounded-button border border-slate-200 flex items-center justify-between">
                                        <img
                                            src={faviconFile ? URL.createObjectURL(faviconFile) : identity.favicon_url}
                                            alt="Favicon Preview"
                                            className="w-10 h-10 object-contain"
                                        />
                                        {identity.favicon_url && !faviconFile && (
                                            <button
                                                type="button"
                                                onClick={() => handleRemoveIdentityAsset('favicon')}
                                                className="text-rose-600 hover:text-rose-700 p-1.5"
                                                title="Hapus Favicon"
                                            >
                                                <Trash2 className="w-4 h-4" />
                                            </button>
                                        )}
                                    </div>
                                )}
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/x-icon,image/webp,image/svg+xml"
                                    onChange={(e) => setFaviconFile(e.target.files?.[0] || null)}
                                    className="w-full text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-button file:border-0 file:text-xs file:font-bold file:bg-honk-blue file:text-white cursor-pointer"
                                />
                                <p className="text-[11px] text-slate-400">Rekomendasi 32x32 atau 64x64 (.png / .ico).</p>
                            </div>
                        </div>

                        <div className="flex justify-end pt-2 border-t border-slate-100">
                            <button
                                type="submit"
                                disabled={savingIdentity}
                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                <Save className="w-4 h-4" />
                                <span>{savingIdentity ? 'Menyimpan...' : 'Simpan Identitas Web'}</span>
                            </button>
                        </div>
                    </form>
                )}

                {/* TAB 2: SEO GLOBAL */}
                {activeTab === 'seo' && (
                    <form
                        onSubmit={handleSaveSeo}
                        className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5 text-xs"
                    >
                        <div className="border-b border-slate-100 pb-4">
                            <h2 className="text-base font-bold text-slate-900">SEO Global</h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Meta tag bawaan yang disuntikkan ke seluruh halaman publik untuk optimasi mesin pencari dan pratinjau media sosial.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Meta Title Bawaan
                                </label>
                                <input
                                    type="text"
                                    value={seo.meta_title || ''}
                                    onChange={(e) => setSeo({ ...seo, meta_title: e.target.value })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Meta Robots
                                </label>
                                <select
                                    value={seo.meta_robots || 'index, follow'}
                                    onChange={(e) => setSeo({ ...seo, meta_robots: e.target.value })}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                                >
                                    <option value="index, follow">index, follow (Direkomendasikan)</option>
                                    <option value="noindex, follow">noindex, follow</option>
                                    <option value="noindex, nofollow">noindex, nofollow</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Meta Description
                            </label>
                            <textarea
                                rows="3"
                                value={seo.meta_description || ''}
                                onChange={(e) => setSeo({ ...seo, meta_description: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                            />
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Meta Keywords (Pisahkan dengan koma)
                            </label>
                            <input
                                type="text"
                                value={seo.meta_keywords || ''}
                                onChange={(e) => setSeo({ ...seo, meta_keywords: e.target.value })}
                                placeholder="web builder, ai builder, aplikasi web, paas indonesia"
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue"
                            />
                        </div>

                        <div className="p-4 rounded-[12px] bg-slate-50 border border-slate-200 space-y-3">
                            <label className="block font-bold uppercase tracking-wider text-slate-700">
                                OG Image Global (Otomatis diubah ke 1200x630px)
                            </label>
                            {(ogImageFile || seo.og_image_url) && (
                                <img
                                    src={ogImageFile ? URL.createObjectURL(ogImageFile) : seo.og_image_url}
                                    alt="OG Preview"
                                    className="max-h-44 rounded-button border border-slate-200 object-cover"
                                />
                            )}
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                onChange={(e) => setOgImageFile(e.target.files?.[0] || null)}
                                className="w-full text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-button file:border-0 file:text-xs file:font-bold file:bg-honk-blue file:text-white cursor-pointer"
                            />
                        </div>

                        <div className="flex justify-end pt-2 border-t border-slate-100">
                            <button
                                type="submit"
                                disabled={savingSeo}
                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                <Save className="w-4 h-4" />
                                <span>{savingSeo ? 'Menyimpan...' : 'Simpan SEO Global'}</span>
                            </button>
                        </div>
                    </form>
                )}

                {/* TAB 3: KONTAK & FOOTER */}
                {activeTab === 'contact' && (
                    <form
                        onSubmit={handleSaveContact}
                        className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5 text-xs"
                    >
                        <div className="border-b border-slate-100 pb-4">
                            <h2 className="text-base font-bold text-slate-900">Kontak & Footer</h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Informasi kontak resmi dan teks footer yang ditampilkan di halaman publik.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Email Dukungan
                                </label>
                                <input
                                    type="email"
                                    value={contact.email || ''}
                                    onChange={(e) => setContact({ ...contact, email: e.target.value })}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Nomor Telepon
                                </label>
                                <input
                                    type="text"
                                    value={contact.phone || ''}
                                    onChange={(e) => setContact({ ...contact, phone: e.target.value })}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Nomor WhatsApp (62...)
                                </label>
                                <input
                                    type="text"
                                    value={contact.whatsapp || ''}
                                    onChange={(e) => setContact({ ...contact, whatsapp: e.target.value })}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Alamat Kantor
                            </label>
                            <input
                                type="text"
                                value={contact.address || ''}
                                onChange={(e) => setContact({ ...contact, address: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Deskripsi Singkat Footer
                            </label>
                            <textarea
                                rows="3"
                                value={contact.footer_description || ''}
                                onChange={(e) => setContact({ ...contact, footer_description: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Teks Copyright
                                </label>
                                <input
                                    type="text"
                                    value={contact.footer_copyright || ''}
                                    onChange={(e) => setContact({ ...contact, footer_copyright: e.target.value })}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Badge Keamanan Footer
                                </label>
                                <input
                                    type="text"
                                    value={contact.footer_badge || ''}
                                    onChange={(e) => setContact({ ...contact, footer_badge: e.target.value })}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Teks Kanan Bawah 1
                                </label>
                                <input
                                    type="text"
                                    value={contact.footer_bottom_right_1 || ''}
                                    onChange={(e) => setContact({ ...contact, footer_bottom_right_1: e.target.value })}
                                    placeholder="Standar Rekayasa Perangkat Lunak Indonesia"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Teks Kanan Bawah 2
                                </label>
                                <input
                                    type="text"
                                    value={contact.footer_bottom_right_2 || ''}
                                    onChange={(e) => setContact({ ...contact, footer_bottom_right_2: e.target.value })}
                                    placeholder="Server Wilayah Indonesia"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>
                        </div>

                        {/* Editor Kolom Navigasi & Daftar Footer */}
                        <div className="pt-4 border-t border-slate-100 space-y-4">
                            <div>
                                <h3 className="text-sm font-bold text-slate-900">Kolom Menu &amp; Tautan Footer</h3>
                                <p className="text-xs text-slate-500 mt-0.5">
                                    Ubah judul kolom, tambah/hapus item, dan atur URL tujuan (kosongkan URL jika hanya ingin menampilkan teks biasa).
                                </p>
                            </div>

                            <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
                                {[
                                    { titleKey: 'footer_col1_title', itemsKey: 'footer_col1_items', heading: 'Kolom 1' },
                                    { titleKey: 'footer_col2_title', itemsKey: 'footer_col2_items', heading: 'Kolom 2' },
                                    { titleKey: 'footer_col3_title', itemsKey: 'footer_col3_items', heading: 'Kolom 3' },
                                ].map((col) => {
                                    const items = Array.isArray(contact[col.itemsKey]) ? contact[col.itemsKey] : [];
                                    return (
                                        <div
                                            key={col.itemsKey}
                                            className="p-4 rounded-[12px] bg-slate-50 border border-slate-200 space-y-3"
                                        >
                                            <div className="flex items-center justify-between">
                                                <span className="text-[11px] font-bold uppercase tracking-wider text-honk-blue">
                                                    {col.heading}
                                                </span>
                                                <button
                                                    type="button"
                                                    onClick={() => addFooterColItem(col.itemsKey)}
                                                    className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-button bg-white border border-slate-200 hover:bg-blue-50 hover:border-honk-blue text-slate-700 font-bold text-[11px] transition"
                                                >
                                                    <Plus className="w-3 h-3" />
                                                    <span>Tambah</span>
                                                </button>
                                            </div>

                                            <div>
                                                <label className="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                                    Judul Kolom
                                                </label>
                                                <input
                                                    type="text"
                                                    value={contact[col.titleKey] || ''}
                                                    onChange={(e) =>
                                                        setContact({ ...contact, [col.titleKey]: e.target.value })
                                                    }
                                                    className="w-full p-2 bg-white border border-slate-300 rounded-button text-slate-900 font-bold"
                                                />
                                            </div>

                                            <div className="space-y-2">
                                                {items.map((item, idx) => (
                                                    <div
                                                        key={idx}
                                                        className="p-2.5 rounded-button bg-white border border-slate-200 space-y-1.5"
                                                    >
                                                        <div className="flex items-center space-x-1.5">
                                                            <input
                                                                type="text"
                                                                value={item?.label || ''}
                                                                onChange={(e) =>
                                                                    updateFooterColItem(col.itemsKey, idx, 'label', e.target.value)
                                                                }
                                                                placeholder="Teks item / tautan"
                                                                className="flex-1 p-1.5 bg-slate-50 border border-slate-200 rounded text-slate-900 text-xs"
                                                            />
                                                            <button
                                                                type="button"
                                                                onClick={() => removeFooterColItem(col.itemsKey, idx)}
                                                                className="p-1.5 rounded bg-rose-50 hover:bg-rose-100 text-rose-600 transition"
                                                                title="Hapus Item"
                                                            >
                                                                <Trash2 className="w-3.5 h-3.5" />
                                                            </button>
                                                        </div>
                                                        <input
                                                            type="text"
                                                            value={item?.url || ''}
                                                            onChange={(e) =>
                                                                updateFooterColItem(col.itemsKey, idx, 'url', e.target.value)
                                                            }
                                                            placeholder="URL opsional (contoh: /artikel atau https://...)"
                                                            className="w-full p-1.5 bg-slate-50 border border-slate-200 rounded font-mono text-[11px] text-slate-600"
                                                        />
                                                    </div>
                                                ))}
                                                {items.length === 0 && (
                                                    <p className="text-[11px] text-slate-400 text-center py-2">
                                                        Belum ada item pada kolom ini.
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="flex justify-end pt-2 border-t border-slate-100">
                            <button
                                type="submit"
                                disabled={savingContact}
                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                <Save className="w-4 h-4" />
                                <span>{savingContact ? 'Menyimpan...' : 'Simpan Kontak & Footer'}</span>
                            </button>
                        </div>
                    </form>
                )}

                {/* TAB 4: PEMBAYARAN (Offline Manual + Bank Accounts + TriPay Gateway) */}
                {activeTab === 'payment' && (
                    <div className="space-y-6 text-xs">
                        {/* Section 1: Pengaturan Pembayaran Offline & Kode Unik */}
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-6">
                            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                                <div>
                                    <h2 className="text-base font-bold text-slate-900">Pengaturan Pembayaran Offline</h2>
                                    <p className="text-xs text-slate-500 mt-0.5">
                                        Atur rekening manual dan konfigurasi kode unik pembayaran.
                                    </p>
                                </div>
                                <label className="inline-flex items-center space-x-2 cursor-pointer bg-slate-50 px-3 py-2 rounded-button border border-slate-200">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(offline.is_enabled)}
                                        onChange={(e) => setOffline({ ...offline, is_enabled: e.target.checked })}
                                        className="rounded border-slate-300 text-honk-blue focus:ring-honk-blue w-4 h-4"
                                    />
                                    <span className="font-bold text-slate-800">Aktifkan Pembayaran Offline</span>
                                </label>
                            </div>

                            {/* Kode Unik Transfer Manual */}
                            <form onSubmit={handleSaveOffline} className="p-4 rounded-[12px] bg-slate-50 border border-slate-200 space-y-4">
                                <div>
                                    <h3 className="font-bold text-sm text-slate-900">Kode Unik Transfer Manual</h3>
                                    <p className="text-xs text-slate-500 mt-0.5">
                                        Total transfer = total invoice + kode unik (contoh: 1.500.000 → 1.500.198).
                                    </p>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                                    <div>
                                        <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                            Min
                                        </label>
                                        <input
                                            type="number"
                                            min="1"
                                            max="9999"
                                            value={offline.unique_code_min}
                                            onChange={(e) => setOffline({ ...offline, unique_code_min: parseInt(e.target.value) || 1 })}
                                            required
                                            className="w-full p-2.5 bg-white border border-slate-300 rounded-button text-slate-900 font-mono"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                            Max
                                        </label>
                                        <input
                                            type="number"
                                            min="1"
                                            max="9999"
                                            value={offline.unique_code_max}
                                            onChange={(e) => setOffline({ ...offline, unique_code_max: parseInt(e.target.value) || 999 })}
                                            required
                                            className="w-full p-2.5 bg-white border border-slate-300 rounded-button text-slate-900 font-mono"
                                        />
                                    </div>
                                    <div>
                                        <button
                                            type="submit"
                                            disabled={savingOffline}
                                            className="w-full py-2.5 px-4 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                                        >
                                            {savingOffline ? 'Menyimpan...' : 'Simpan Kode Unik'}
                                        </button>
                                    </div>
                                </div>
                            </form>

                            {/* Bank Transfer Manual: Tambah Rekening Baru + List */}
                            <div className="space-y-4 pt-2">
                                <div>
                                    <h3 className="font-bold text-sm text-slate-900">Bank Transfer Manual</h3>
                                    <p className="text-xs text-slate-500 mt-0.5">
                                        Tambah Rekening Baru — Isi data rekening bank untuk pembayaran manual.
                                    </p>
                                </div>

                                <form onSubmit={handleAddBank} className="p-4 rounded-[12px] bg-slate-50 border border-slate-200 space-y-4">
                                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                        <div>
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                                Nama Bank
                                            </label>
                                            <input
                                                type="text"
                                                value={newBank.bank_name}
                                                onChange={(e) => setNewBank({ ...newBank, bank_name: e.target.value })}
                                                placeholder="Contoh: BCA"
                                                required
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button text-slate-900"
                                            />
                                        </div>
                                        <div>
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                                Nomor Rekening
                                            </label>
                                            <input
                                                type="text"
                                                value={newBank.account_number}
                                                onChange={(e) => setNewBank({ ...newBank, account_number: e.target.value })}
                                                placeholder="Contoh: 1234567890"
                                                required
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button text-slate-900 font-mono"
                                            />
                                        </div>
                                        <div>
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                                Atas Nama
                                            </label>
                                            <input
                                                type="text"
                                                value={newBank.account_holder}
                                                onChange={(e) => setNewBank({ ...newBank, account_holder: e.target.value })}
                                                placeholder="Contoh: PT VibeCoder Indonesia"
                                                required
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button text-slate-900"
                                            />
                                        </div>
                                        <div>
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                                SWIFT Code (Opsional)
                                            </label>
                                            <input
                                                type="text"
                                                value={newBank.swift_code}
                                                onChange={(e) => setNewBank({ ...newBank, swift_code: e.target.value })}
                                                placeholder="Contoh: BMRIIIDJAXXX"
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button text-slate-900 font-mono"
                                            />
                                            <p className="text-[10px] text-slate-400 mt-1">
                                                Dipakai untuk transfer internasional (wire transfer).
                                            </p>
                                        </div>
                                    </div>

                                    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                                        <div className="flex items-center space-x-3">
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700">
                                                Logo Bank (Opsional):
                                            </label>
                                            <input
                                                type="file"
                                                accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                                onChange={(e) => setNewBankLogo(e.target.files?.[0] || null)}
                                                className="text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-button file:border-0 file:text-xs file:font-bold file:bg-slate-200 file:text-slate-800 hover:file:bg-slate-300 cursor-pointer"
                                            />
                                        </div>
                                        {newBankLogo && (
                                            <span className="text-[11px] font-semibold text-honk-blue">
                                                Terpilih: {newBankLogo.name}
                                            </span>
                                        )}
                                    </div>

                                    <div className="flex items-center justify-between pt-2">
                                        <label className="inline-flex items-center space-x-2 cursor-pointer">
                                            <input
                                                type="checkbox"
                                                checked={Boolean(newBank.is_active)}
                                                onChange={(e) => setNewBank({ ...newBank, is_active: e.target.checked })}
                                                className="rounded border-slate-300 text-honk-blue w-4 h-4"
                                            />
                                            <span className="font-bold text-slate-700">Aktif</span>
                                        </label>

                                        <button
                                            type="submit"
                                            disabled={savingBank}
                                            className="inline-flex items-center space-x-1.5 px-4 py-2 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                                        >
                                            <Plus className="w-3.5 h-3.5" />
                                            <span>{savingBank ? 'Menambahkan...' : 'Tambah Rekening'}</span>
                                        </button>
                                    </div>
                                </form>

                                {/* Daftar Rekening Terdaftar */}
                                <div className="border border-slate-200 rounded-[12px] overflow-hidden">
                                    <table className="w-full text-left text-xs text-slate-700">
                                        <thead className="bg-slate-50 text-[10px] uppercase font-bold text-slate-500 border-b border-slate-200">
                                            <tr>
                                                <th className="p-3.5">Logo &amp; Bank</th>
                                                <th className="p-3.5">Nomor Rekening</th>
                                                <th className="p-3.5">Atas Nama</th>
                                                <th className="p-3.5">SWIFT Code</th>
                                                <th className="p-3.5">Status</th>
                                                <th className="p-3.5 text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {banks.map((b) => (
                                                <tr key={b.id} className="hover:bg-slate-50/70">
                                                    <td className="p-3.5">
                                                        <div className="flex items-center space-x-2.5">
                                                            {b.logo_url ? (
                                                                <img
                                                                    src={b.logo_url}
                                                                    alt={b.bank_name}
                                                                    className="w-9 h-7 rounded object-contain bg-white border border-slate-200 p-0.5"
                                                                />
                                                            ) : (
                                                                <div className="w-9 h-7 rounded bg-blue-50 border border-blue-200 text-honk-blue flex items-center justify-center">
                                                                    <Building2 className="w-3.5 h-3.5" />
                                                                </div>
                                                            )}
                                                            <span className="font-bold text-slate-900">{b.bank_name}</span>
                                                        </div>
                                                    </td>
                                                    <td className="p-3.5 font-mono text-honk-blue font-bold">{b.account_number}</td>
                                                    <td className="p-3.5">{b.account_holder}</td>
                                                    <td className="p-3.5 font-mono text-slate-500">{b.swift_code || '-'}</td>
                                                    <td className="p-3.5">
                                                        <span
                                                            className={`text-[10px] font-bold uppercase px-2 py-0.5 rounded ${
                                                                b.is_active
                                                                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                                    : 'bg-slate-100 text-slate-500 border border-slate-200'
                                                            }`}
                                                        >
                                                            {b.is_active ? 'Aktif' : 'Nonaktif'}
                                                        </span>
                                                    </td>
                                                    <td className="p-3.5 text-right">
                                                        <div className="inline-flex items-center space-x-1.5">
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    setEditBankLogo(null);
                                                                    setEditingBank({ ...b, remove_logo: false });
                                                                }}
                                                                className="p-1.5 rounded bg-blue-50 hover:bg-blue-100 text-honk-blue"
                                                                title="Edit Rekening & Logo"
                                                            >
                                                                <Pencil className="w-3.5 h-3.5" />
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => handleToggleBank(b)}
                                                                className="p-1.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700"
                                                                title="Aktif/Nonaktifkan"
                                                            >
                                                                <Power className="w-3.5 h-3.5" />
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => handleDeleteBank(b)}
                                                                className="p-1.5 rounded bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600"
                                                                title="Hapus Rekening"
                                                            >
                                                                <Trash2 className="w-3.5 h-3.5" />
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {/* Section 2: Pengaturan TriPay Gateway */}
                        <form
                            onSubmit={handleSaveTripay}
                            className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5"
                        >
                            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                                <div>
                                    <h2 className="text-base font-bold text-slate-900">Payment Gateway TriPay (Otomatis)</h2>
                                    <p className="text-xs text-slate-500 mt-0.5">
                                        Pembayaran otomatis QRIS dan Virtual Account menggunakan TriPay Webhook.
                                    </p>
                                </div>
                                <label className="inline-flex items-center space-x-2 cursor-pointer bg-slate-50 px-3 py-2 rounded-button border border-slate-200">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(tripay.is_enabled)}
                                        onChange={(e) => setTripay({ ...tripay, is_enabled: e.target.checked })}
                                        className="rounded border-slate-300 text-honk-blue w-4 h-4"
                                    />
                                    <span className="font-bold text-slate-800">Aktifkan TriPay</span>
                                </label>
                            </div>

                            <div className="p-3 bg-blue-50 border border-blue-200 rounded-button flex items-center justify-between gap-2">
                                <div className="min-w-0">
                                    <span className="text-[11px] font-bold text-slate-700 block">URL Callback Webhook TriPay:</span>
                                    <span className="font-mono text-honk-blue font-bold truncate block">{tripay.callback_url}</span>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => copyText(tripay.callback_url, 'tripay_cb')}
                                    className="px-3 py-1.5 rounded bg-white border border-blue-200 font-bold text-honk-blue flex items-center space-x-1 flex-shrink-0"
                                >
                                    {copiedKey === 'tripay_cb' ? <Check className="w-3.5 h-3.5" /> : <Copy className="w-3.5 h-3.5" />}
                                    <span>{copiedKey === 'tripay_cb' ? 'Disalin' : 'Salin'}</span>
                                </button>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Kode Merchant TriPay
                                    </label>
                                    <input
                                        type="text"
                                        value={tripay.merchant_code}
                                        onChange={(e) => setTripay({ ...tripay, merchant_code: e.target.value })}
                                        placeholder="TP18928"
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                    />
                                </div>
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Mode Lingkungan
                                    </label>
                                    <select
                                        value={tripay.is_production ? '1' : '0'}
                                        onChange={(e) => setTripay({ ...tripay, is_production: e.target.value === '1' })}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                    >
                                        <option value="0">Sandbox (Pengujian)</option>
                                        <option value="1">Production (Resmi)</option>
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        API Key TriPay
                                    </label>
                                    <input
                                        type="password"
                                        value={tripay.api_key}
                                        onChange={(e) => setTripay({ ...tripay, api_key: e.target.value })}
                                        placeholder="Masukkan API Key TriPay..."
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                    />
                                </div>
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Private Key TriPay (HMAC SHA256)
                                    </label>
                                    <input
                                        type="password"
                                        value={tripay.private_key}
                                        onChange={(e) => setTripay({ ...tripay, private_key: e.target.value })}
                                        placeholder="Masukkan Private Key TriPay..."
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                    />
                                </div>
                            </div>

                            <div className="flex items-center justify-end space-x-3 pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={handleTestTripay}
                                    disabled={testingTripay}
                                    className="px-4 py-2.5 rounded-button bg-blue-50 hover:bg-blue-100 text-honk-blue border border-blue-200 font-bold uppercase tracking-wider transition disabled:opacity-50"
                                >
                                    {testingTripay ? 'Menguji Koneksi...' : 'Uji Koneksi TriPay'}
                                </button>
                                <button
                                    type="submit"
                                    disabled={savingTripay}
                                    className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                                >
                                    <Save className="w-4 h-4" />
                                    <span>{savingTripay ? 'Menyimpan...' : 'Simpan Konfigurasi TriPay'}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                )}

                {/* TAB 5: GLOBAL TRACKING */}
                {activeTab === 'tracking' && (
                    <form
                        onSubmit={handleSaveTracking}
                        className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5 text-xs"
                    >
                        <div className="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h2 className="text-base font-bold text-slate-900">Global Tracking &amp; Analytics</h2>
                                <p className="text-xs text-slate-500 mt-0.5">
                                    Pasang ID pelacakan Google Analytics 4, Tag Manager, Meta Pixel, TikTok Pixel, atau skrip analitik kustom (bekerja pada muat awal maupun perpindahan halaman SPA).
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-1.5">
                                {[
                                    { label: 'GA4', active: Boolean(tracking.google_analytics_id) },
                                    { label: 'GTM', active: Boolean(tracking.google_tag_manager_id) },
                                    { label: 'Meta Pixel', active: Boolean(tracking.facebook_pixel_id) },
                                    { label: 'TikTok', active: Boolean(tracking.tiktok_pixel_id) },
                                ].map((item) => (
                                    <span
                                        key={item.label}
                                        className={`text-[10px] font-bold uppercase px-2 py-0.5 rounded-button border ${
                                            item.active
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                : 'bg-slate-50 text-slate-400 border-slate-200'
                                        }`}
                                    >
                                        {item.label}: {item.active ? 'Aktif' : 'Kosong'}
                                    </span>
                                ))}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Google Analytics 4 ID
                                </label>
                                <input
                                    type="text"
                                    value={tracking.google_analytics_id || ''}
                                    onChange={(e) => setTracking({ ...tracking, google_analytics_id: e.target.value })}
                                    placeholder="Contoh: G-XXXXXXXXXX"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900 focus:bg-white focus:border-honk-blue"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Google Tag Manager ID
                                </label>
                                <input
                                    type="text"
                                    value={tracking.google_tag_manager_id || ''}
                                    onChange={(e) => setTracking({ ...tracking, google_tag_manager_id: e.target.value })}
                                    placeholder="Contoh: GTM-XXXXXXX"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900 focus:bg-white focus:border-honk-blue"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Meta / Facebook Pixel ID
                                </label>
                                <input
                                    type="text"
                                    value={tracking.facebook_pixel_id || ''}
                                    onChange={(e) => setTracking({ ...tracking, facebook_pixel_id: e.target.value })}
                                    placeholder="Contoh: 123456789012345"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900 focus:bg-white focus:border-honk-blue"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    TikTok Pixel ID
                                </label>
                                <input
                                    type="text"
                                    value={tracking.tiktok_pixel_id || ''}
                                    onChange={(e) => setTracking({ ...tracking, tiktok_pixel_id: e.target.value })}
                                    placeholder="Contoh: CXXXXXXXXXXXXXX"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900 focus:bg-white focus:border-honk-blue"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Custom Script di &lt;head&gt;
                            </label>
                            <textarea
                                rows="4"
                                value={tracking.custom_head_script || ''}
                                onChange={(e) => setTracking({ ...tracking, custom_head_script: e.target.value })}
                                placeholder="<script>...</script>"
                                className="w-full p-2.5 bg-slate-50 text-slate-900 border border-slate-300 rounded-button font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue"
                            />
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Custom Script sebelum &lt;/body&gt;
                            </label>
                            <textarea
                                rows="4"
                                value={tracking.custom_body_script || ''}
                                onChange={(e) => setTracking({ ...tracking, custom_body_script: e.target.value })}
                                placeholder="<script>...</script>"
                                className="w-full p-2.5 bg-slate-50 text-slate-900 border border-slate-300 rounded-button font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue"
                            />
                        </div>

                        <div className="flex justify-end pt-2 border-t border-slate-100">
                            <button
                                type="submit"
                                disabled={savingTracking}
                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                <Save className="w-4 h-4" />
                                <span>{savingTracking ? 'Menyimpan...' : 'Simpan Global Tracking'}</span>
                            </button>
                        </div>
                    </form>
                )}

                {/* TAB 6: SUBMIT URL (Google Indexing API Bulk Manager) */}
                {activeTab === 'submit_url' && (
                    <GoogleIndexingManager
                        initialDashboard={indexingDashboard}
                        initialOAuth={indexingOAuth}
                        initialSubmitCfg={initSubmitUrl}
                        onNotify={showNotice}
                    />
                )}

                {/* TAB 7: INTEGRASI (Subdomain Real cPanel + SMTP Email + Login via Google OAuth) */}
                {activeTab === 'integrasi' && (
                    <div className="space-y-6 text-xs">
                        {/* Integrasi 0: Subdomain Real Proyek & cPanel AutoSSL */}
                        <form
                            onSubmit={handleSaveSubdomain}
                            className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5"
                        >
                            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                                <div className="flex items-center space-x-3">
                                    <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center">
                                        <Globe className="w-5 h-5" />
                                    </div>
                                    <div>
                                        <h2 className="text-base font-bold text-slate-900">Subdomain Real Proyek &amp; Integrasi cPanel (AutoSSL)</h2>
                                        <p className="text-xs text-slate-500 mt-0.5">
                                            Aktifkan alamat subdomain produksi asli seperti <span className="font-mono font-bold text-slate-700">namaprojek.{subdomainCfg.root_domain || 'domainanda.com'}</span> yang aman HTTPS tanpa error sertifikat di cPanel.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Mode Alamat Live Proyek
                                    </label>
                                    <select
                                        value={subdomainCfg.mode}
                                        onChange={(e) => setSubdomainCfg({ ...subdomainCfg, mode: e.target.value })}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-semibold"
                                    >
                                        <option value="subdomain_cpanel">Subdomain Real Otomatis cPanel + AutoSSL (Direkomendasikan di cPanel)</option>
                                        <option value="subdomain_wildcard">Subdomain Real Wildcard DNS (* + Cloudflare / Wildcard SSL)</option>
                                        <option value="path_live">Jalur Path Aman HTTPS (/live/namaprojek)</option>
                                    </select>
                                </div>

                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Domain Induk Subdomain
                                    </label>
                                    <input
                                        type="text"
                                        value={subdomainCfg.root_domain}
                                        onChange={(e) => setSubdomainCfg({ ...subdomainCfg, root_domain: e.target.value })}
                                        placeholder="sividev.com atau app.sividev.com"
                                        required
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                    />
                                    <p className="text-[11px] text-slate-500 mt-1">
                                        Contoh hasil URL proyek: <span className="font-mono font-bold text-honk-blue">https://kos.{subdomainCfg.root_domain || 'sividev.com'}</span>
                                    </p>
                                </div>
                            </div>

                            {subdomainCfg.mode === 'subdomain_cpanel' && (
                                <div className="p-4 rounded-[12px] bg-slate-50 border border-slate-200 space-y-4">
                                    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                        <div>
                                            <h3 className="font-bold text-slate-900 text-xs">Kredensial cPanel UAPI (Otomatis Buat Subdomain &amp; Picu AutoSSL)</h3>
                                            <p className="text-[11px] text-slate-500">
                                                Buat token di cPanel -&gt; Manage API Tokens, lalu isi detail di bawah agar setiap proyek baru otomatis terdaftar dan mendapat HTTPS resmi cPanel.
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={handleTestCpanel}
                                            disabled={testingCpanel}
                                            className="inline-flex items-center space-x-1.5 px-3 py-2 rounded-button bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-bold text-[11px] transition shrink-0 disabled:opacity-50"
                                        >
                                            {testingCpanel ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <RefreshCw className="w-3.5 h-3.5 text-honk-blue" />}
                                            <span>{testingCpanel ? 'Menguji...' : 'Uji Koneksi cPanel'}</span>
                                        </button>
                                    </div>

                                    {cpanelTestResult && (
                                        <div
                                            className={`p-3 rounded-button border text-[11px] font-semibold ${
                                                cpanelTestResult.type === 'success'
                                                    ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                                    : 'bg-rose-50 border-rose-200 text-rose-800'
                                            }`}
                                        >
                                            <div>{cpanelTestResult.text}</div>
                                            {cpanelTestResult.domains && cpanelTestResult.domains.length > 0 && (
                                                <div className="mt-1 font-mono text-[10px] text-emerald-700">
                                                    Domain terdeteksi: {cpanelTestResult.domains.slice(0, 8).join(', ')}
                                                </div>
                                            )}
                                        </div>
                                    )}

                                    <div className="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                        <div className="sm:col-span-2">
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                                Host cPanel / Server
                                            </label>
                                            <input
                                                type="text"
                                                value={subdomainCfg.cpanel_host}
                                                onChange={(e) => setSubdomainCfg({ ...subdomainCfg, cpanel_host: e.target.value })}
                                                placeholder="sividev.com atau cs76.koneksiaman.net"
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button font-mono text-slate-900"
                                            />
                                        </div>
                                        <div>
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                                Port UAPI
                                            </label>
                                            <input
                                                type="number"
                                                value={subdomainCfg.cpanel_port}
                                                onChange={(e) => setSubdomainCfg({ ...subdomainCfg, cpanel_port: parseInt(e.target.value, 10) || 2083 })}
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button font-mono text-slate-900"
                                            />
                                        </div>
                                        <div>
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                                Document Root
                                            </label>
                                            <input
                                                type="text"
                                                value={subdomainCfg.cpanel_document_root}
                                                onChange={(e) => setSubdomainCfg({ ...subdomainCfg, cpanel_document_root: e.target.value })}
                                                placeholder="public_html"
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button font-mono text-slate-900"
                                            />
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                                Username cPanel
                                            </label>
                                            <input
                                                type="text"
                                                value={subdomainCfg.cpanel_username}
                                                onChange={(e) => setSubdomainCfg({ ...subdomainCfg, cpanel_username: e.target.value })}
                                                placeholder="appsividev"
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button font-mono text-slate-900"
                                            />
                                        </div>
                                        <div>
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                                cPanel API Token
                                            </label>
                                            <input
                                                type="password"
                                                value={subdomainCfg.cpanel_api_token}
                                                onChange={(e) => setSubdomainCfg({ ...subdomainCfg, cpanel_api_token: e.target.value })}
                                                placeholder="Tempel cPanel API Token di sini"
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button font-mono text-slate-900"
                                            />
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-200/80">
                                        <div>
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                                Nameserver 1 (NS1) untuk Custom Domain
                                            </label>
                                            <input
                                                type="text"
                                                value={subdomainCfg.nameserver_1}
                                                onChange={(e) => setSubdomainCfg({ ...subdomainCfg, nameserver_1: e.target.value })}
                                                placeholder="contoh: ns1.hostinganda.com (otomatis terdeteksi dari cPanel)"
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button font-mono text-slate-900"
                                            />
                                        </div>
                                        <div>
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                                Nameserver 2 (NS2) untuk Custom Domain
                                            </label>
                                            <input
                                                type="text"
                                                value={subdomainCfg.nameserver_2}
                                                onChange={(e) => setSubdomainCfg({ ...subdomainCfg, nameserver_2: e.target.value })}
                                                placeholder="contoh: ns2.hostinganda.com (otomatis terdeteksi dari cPanel)"
                                                className="w-full p-2.5 bg-white border border-slate-300 rounded-button font-mono text-slate-900"
                                            />
                                        </div>
                                        <p className="sm:col-span-2 text-[11px] text-slate-500">
                                            Digunakan sebagai panduan ganti Nameserver di pop-up Custom Domain pengguna agar cPanel dapat mendaftarkan domain kustom dan menerbitkan SSL AutoSSL otomatis. Kosongkan jika ingin sistem mendeteksi NS langsung dari Zona DNS cPanel Anda.
                                        </p>
                                    </div>
                                </div>
                            )}

                            {subdomainCfg.mode === 'subdomain_wildcard' && (
                                <div className="p-4 rounded-[12px] bg-amber-50 border border-amber-200 text-[11px] text-amber-900 space-y-1.5">
                                    <div className="font-bold">Konfigurasi Wajib Wildcard DNS (Cloudflare + cPanel tanpa terminal):</div>
                                    <p>
                                        1. Di <strong>Cloudflare DNS</strong>, tambahkan A record wildcard menuju IP server hosting (misal <span className="font-mono font-bold">*</span> untuk <span className="font-mono font-bold">*.sividev.com</span> dengan Proxy Oranye, atau <span className="font-mono font-bold">*.app</span> dengan <strong>DNS Only / Awan Abu-abu</strong> karena Cloudflare Free SSL hanya mendukung wildcard 1 tingkat).
                                    </p>
                                    <p>
                                        2. Di <strong>cPanel -&gt; Domains -&gt; Create A New Domain</strong>, tambahkan <span className="font-mono font-bold">*.{subdomainCfg.root_domain || 'domainanda.com'}</span> dan arahkan Document Root ke <span className="font-mono font-bold">public_html</span> (jangan centang &quot;Share document root&quot; bila diarahkan ke folder lain).
                                    </p>
                                </div>
                            )}

                            <div className="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                                {subdomainCfg.mode === 'subdomain_cpanel' ? (
                                    <button
                                        type="button"
                                        onClick={handleSyncSubdomains}
                                        disabled={syncingSubdomains}
                                        className="inline-flex items-center space-x-2 px-4 py-2.5 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                                    >
                                        {syncingSubdomains ? <Loader2 className="w-4 h-4 animate-spin" /> : <RefreshCw className="w-4 h-4" />}
                                        <span>{syncingSubdomains ? 'Menyinkronkan...' : 'Sinkronkan Semua Proyek ke cPanel'}</span>
                                    </button>
                                ) : (
                                    <div />
                                )}

                                <button
                                    type="submit"
                                    disabled={savingSubdomain}
                                    className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                                >
                                    <Save className="w-4 h-4" />
                                    <span>{savingSubdomain ? 'Menyimpan...' : 'Simpan Pengaturan Subdomain'}</span>
                                </button>
                            </div>
                        </form>

                        {/* Integrasi 1: Login & Registrasi via Google */}
                        <form
                            onSubmit={handleSaveGoogleAuth}
                            className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5"
                        >
                            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                                <div className="flex items-center space-x-3">
                                    <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center">
                                        <KeyRound className="w-5 h-5" />
                                    </div>
                                    <div>
                                        <h2 className="text-base font-bold text-slate-900">Login & Registrasi via Google</h2>
                                        <p className="text-xs text-slate-500 mt-0.5">
                                            Jika diaktifkan, tombol Masuk/Daftar dengan Google otomatis tampil pada halaman Login dan Register.
                                        </p>
                                    </div>
                                </div>

                                <label className="inline-flex items-center space-x-2 cursor-pointer bg-slate-50 px-3 py-2 rounded-button border border-slate-200">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(googleAuth.is_enabled)}
                                        onChange={(e) => setGoogleAuth({ ...googleAuth, is_enabled: e.target.checked })}
                                        className="rounded border-slate-300 text-honk-blue w-4 h-4"
                                    />
                                    <span className="font-bold text-slate-800">Aktifkan Login Google</span>
                                </label>
                            </div>

                            <div className="p-3 bg-blue-50 border border-blue-200 rounded-button flex items-center justify-between gap-2">
                                <div className="min-w-0">
                                    <span className="text-[11px] font-bold text-slate-700 block">
                                        Authorized Redirect URI (Masukkan di Google Cloud Console):
                                    </span>
                                    <span className="font-mono text-honk-blue font-bold truncate block">
                                        {googleAuth.redirect_uri}
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => copyText(googleAuth.redirect_uri, 'google_uri')}
                                    className="px-3 py-1.5 rounded bg-white border border-blue-200 font-bold text-honk-blue flex items-center space-x-1 flex-shrink-0"
                                >
                                    {copiedKey === 'google_uri' ? <Check className="w-3.5 h-3.5" /> : <Copy className="w-3.5 h-3.5" />}
                                    <span>{copiedKey === 'google_uri' ? 'Disalin' : 'Salin'}</span>
                                </button>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Google Client ID
                                    </label>
                                    <input
                                        type="text"
                                        value={googleAuth.client_id}
                                        onChange={(e) => setGoogleAuth({ ...googleAuth, client_id: e.target.value })}
                                        placeholder="1234567890-xxxx.apps.googleusercontent.com"
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                    />
                                </div>
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Google Client Secret
                                    </label>
                                    <input
                                        type="password"
                                        value={googleAuth.client_secret}
                                        onChange={(e) => setGoogleAuth({ ...googleAuth, client_secret: e.target.value })}
                                        placeholder="GOCSPX-..."
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                    />
                                </div>
                            </div>

                            <div className="flex justify-end pt-2 border-t border-slate-100">
                                <button
                                    type="submit"
                                    disabled={savingGoogle}
                                    className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                                >
                                    <Save className="w-4 h-4" />
                                    <span>{savingGoogle ? 'Menyimpan...' : 'Simpan Konfigurasi Google'}</span>
                                </button>
                            </div>
                        </form>

                        {/* Integrasi 2: Server Email SMTP (Pindahan dari Sidebar) */}
                        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                            <form
                                onSubmit={handleSaveSmtp}
                                className="lg:col-span-8 bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4"
                            >
                                <div className="flex items-center space-x-2.5 border-b border-slate-100 pb-3">
                                    <Server className="w-4 h-4 text-honk-blue" />
                                    <h3 className="font-bold text-slate-900 text-base">Konfigurasi Server Email SMTP</h3>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                            Mailer Driver
                                        </label>
                                        <select
                                            value={smtp.mailer}
                                            onChange={(e) => setSmtp({ ...smtp, mailer: e.target.value })}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        >
                                            <option value="smtp">SMTP (Protokol Standar)</option>
                                            <option value="log">Log Sistem (Pengujian Lokal)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                            Enkripsi
                                        </label>
                                        <select
                                            value={smtp.encryption}
                                            onChange={(e) => setSmtp({ ...smtp, encryption: e.target.value })}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        >
                                            <option value="tls">TLS (Port 587)</option>
                                            <option value="ssl">SSL (Port 465)</option>
                                            <option value="none">Tanpa Enkripsi</option>
                                        </select>
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div className="sm:col-span-2">
                                        <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                            Host SMTP
                                        </label>
                                        <input
                                            type="text"
                                            value={smtp.host}
                                            onChange={(e) => setSmtp({ ...smtp, host: e.target.value })}
                                            required
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                            Port
                                        </label>
                                        <input
                                            type="number"
                                            value={smtp.port}
                                            onChange={(e) => setSmtp({ ...smtp, port: parseInt(e.target.value) || 587 })}
                                            required
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                        />
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                            Username
                                        </label>
                                        <input
                                            type="text"
                                            value={smtp.username}
                                            onChange={(e) => setSmtp({ ...smtp, username: e.target.value })}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                            Password
                                        </label>
                                        <input
                                            type="password"
                                            value={smtp.password}
                                            onChange={(e) => setSmtp({ ...smtp, password: e.target.value })}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                        />
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                                    <div>
                                        <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                            Email Pengirim (From Address)
                                        </label>
                                        <input
                                            type="email"
                                            value={smtp.from_address}
                                            onChange={(e) => setSmtp({ ...smtp, from_address: e.target.value })}
                                            required
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                            Nama Pengirim (From Name)
                                        </label>
                                        <input
                                            type="text"
                                            value={smtp.from_name}
                                            onChange={(e) => setSmtp({ ...smtp, from_name: e.target.value })}
                                            required
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                </div>

                                <div className="flex justify-end pt-2">
                                    <button
                                        type="submit"
                                        disabled={savingSmtp}
                                        className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                                    >
                                        <Save className="w-4 h-4" />
                                        <span>{savingSmtp ? 'Menyimpan...' : 'Simpan Pengaturan SMTP'}</span>
                                    </button>
                                </div>
                            </form>

                            <form
                                onSubmit={handleTestSmtp}
                                className="lg:col-span-4 bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4 h-fit"
                            >
                                <div className="flex items-center space-x-2 border-b border-slate-100 pb-3">
                                    <Mail className="w-4 h-4 text-honk-blue" />
                                    <h3 className="font-bold text-slate-900 text-sm">Uji Kirim Email SMTP</h3>
                                </div>
                                <p className="text-slate-500 leading-relaxed">
                                    Pastikan konfigurasi pengiriman kode OTP registrasi &amp; keamanan profil berfungsi dengan baik.
                                </p>
                                <div>
                                    <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Email Penerima Uji Coba
                                    </label>
                                    <input
                                        type="email"
                                        value={testRecipient}
                                        onChange={(e) => setTestRecipient(e.target.value)}
                                        placeholder="admin@domain.com"
                                        required
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    disabled={testingSmtp || !testRecipient}
                                    className="w-full py-2.5 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold uppercase tracking-wider flex items-center justify-center space-x-2 transition disabled:opacity-50"
                                >
                                    {testingSmtp ? <Loader2 className="w-4 h-4 animate-spin" /> : <Send className="w-4 h-4" />}
                                    <span>{testingSmtp ? 'Mengirim...' : 'Kirim Email Uji Coba'}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                )}
            </div>

            {/* Modal Edit Rekening Bank Manual */}
            <Modal
                isOpen={editingBank !== null}
                onClose={() => setEditingBank(null)}
                title={`Edit Rekening: ${editingBank?.bank_name || ''}`}
                maxWidth="max-w-md"
            >
                {editingBank && (
                    <form onSubmit={handleUpdateBank} className="space-y-4 text-xs">
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nama Bank
                            </label>
                            <input
                                type="text"
                                value={editingBank.bank_name || ''}
                                onChange={(e) => setEditingBank({ ...editingBank, bank_name: e.target.value })}
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Nomor Rekening
                                </label>
                                <input
                                    type="text"
                                    value={editingBank.account_number || ''}
                                    onChange={(e) => setEditingBank({ ...editingBank, account_number: e.target.value })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Atas Nama
                                </label>
                                <input
                                    type="text"
                                    value={editingBank.account_holder || ''}
                                    onChange={(e) => setEditingBank({ ...editingBank, account_holder: e.target.value })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                SWIFT Code (Opsional)
                            </label>
                            <input
                                type="text"
                                value={editingBank.swift_code || ''}
                                onChange={(e) => setEditingBank({ ...editingBank, swift_code: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono"
                            />
                        </div>

                        <div className="p-3 rounded-button bg-slate-50 border border-slate-200 space-y-2">
                            <label className="block font-semibold uppercase tracking-wider text-slate-700">
                                Logo Bank
                            </label>
                            {(editBankLogo || (editingBank.logo_url && !editingBank.remove_logo)) && (
                                <div className="flex items-center space-x-3">
                                    <img
                                        src={editBankLogo ? URL.createObjectURL(editBankLogo) : editingBank.logo_url}
                                        alt="Logo Bank"
                                        className="w-12 h-9 object-contain bg-white border border-slate-200 rounded p-0.5"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setEditBankLogo(null);
                                            setEditingBank({ ...editingBank, remove_logo: true });
                                        }}
                                        className="text-[11px] font-bold text-rose-600 hover:underline"
                                    >
                                        Hapus Logo
                                    </button>
                                </div>
                            )}
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                onChange={(e) => {
                                    setEditBankLogo(e.target.files?.[0] || null);
                                    setEditingBank({ ...editingBank, remove_logo: false });
                                }}
                                className="w-full text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-button file:border-0 file:text-xs file:font-bold file:bg-honk-blue file:text-white cursor-pointer"
                            />
                        </div>

                        <div className="flex items-center justify-between pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => setEditingBank(null)}
                                className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={savingEditBank}
                                className="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                <Save className="w-3.5 h-3.5" />
                                <span>{savingEditBank ? 'Menyimpan...' : 'Simpan Perubahan'}</span>
                            </button>
                        </div>
                    </form>
                )}
            </Modal>
        </DashboardLayout>
    );
}
