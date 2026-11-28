import React, { useState } from 'react';
import { Link } from '@inertiajs/react';
import AuthLayout from '../../Components/AuthLayout';
import { Search, Mail, ArrowLeft, ArrowRight, User, CheckCircle2 } from 'lucide-react';

export default function AccountRecovery() {
    const [nameQuery, setNameQuery] = useState('');
    const [isSearching, setIsSearching] = useState(false);
    const [results, setResults] = useState(null);

    const handleSearch = async (e) => {
        e.preventDefault();
        if (!nameQuery.trim() || isSearching) return;

        setIsSearching(true);
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('/account-recovery/search', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ name: nameQuery }),
            });
            const data = await res.json();
            if (data.status === 'success') {
                setResults(data.results);
            }
        } catch (err) {
            alert('Terjadi kendala saat mencari akun.');
        } finally {
            setIsSearching(false);
        }
    };

    return (
        <AuthLayout
            title="Bantuan Pemulihan Akun"
            subtitle="Lupa alamat email yang Anda daftarkan? Cari akun Anda berdasarkan nama lengkap terdaftar."
            headTitle="Bantuan Pencarian Akun"
            backUrl="/login"
            backText="Masuk"
        >
            <div className="space-y-6">
                <form onSubmit={handleSearch} className="space-y-4">
                    <div>
                        <label className="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Nama Lengkap Terdaftar
                        </label>
                        <div className="relative rounded-button">
                            <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <User className="w-4 h-4" />
                            </div>
                            <input
                                type="text"
                                value={nameQuery}
                                onChange={(e) => setNameQuery(e.target.value)}
                                placeholder="Masukkan minimal 3 karakter nama"
                                required
                                className="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-button text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                        </div>
                    </div>

                    <button
                        type="submit"
                        disabled={isSearching || nameQuery.trim().length < 3}
                        className="w-full flex items-center justify-center space-x-2 py-3 px-4 rounded-button font-bold text-xs uppercase tracking-wider bg-honk-blue text-white hover:bg-blue-600 transition shadow-soft disabled:opacity-50"
                    >
                        <Search className="w-4 h-4" />
                        <span>{isSearching ? 'Mencari Akun...' : 'Cari Data Akun'}</span>
                    </button>
                </form>

                {results !== null && (
                    <div className="pt-4 border-t border-slate-200 space-y-3">
                        <h4 className="text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Hasil Pencarian Akun
                        </h4>
                        {results.length === 0 ? (
                            <p className="text-xs text-slate-500">
                                Tidak ditemukan akun yang cocok dengan nama tersebut.
                            </p>
                        ) : (
                            <div className="space-y-2">
                                {results.map((acc, idx) => (
                                    <div
                                        key={idx}
                                        className="p-3.5 bg-slate-50 border border-slate-200 rounded-button text-xs flex items-center justify-between"
                                    >
                                        <div>
                                            <p className="font-bold text-slate-900">{acc.name}</p>
                                            <p className="text-[11px] font-mono text-honk-blue font-semibold mt-0.5">
                                                {acc.masked_email}
                                            </p>
                                            <p className="text-[10px] text-slate-500 mt-0.5">
                                                Bergabung sejak {acc.joined_at}
                                            </p>
                                        </div>
                                        <Link
                                            href={`/forgot-password`}
                                            className="px-3 py-1.5 bg-honk-blue text-white font-bold text-[11px] uppercase tracking-wider rounded-button shadow-soft hover:bg-blue-600 transition flex items-center space-x-1"
                                        >
                                            <span>Pulihkan</span>
                                            <ArrowRight className="w-3 h-3" />
                                        </Link>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                )}

                <div className="pt-4 border-t border-slate-200 text-center text-xs">
                    <Link
                        href="/login"
                        className="text-slate-600 hover:text-slate-900 font-semibold transition inline-flex items-center space-x-1"
                    >
                        <ArrowLeft className="w-3.5 h-3.5" />
                        <span>Kembali ke Halaman Masuk</span>
                    </Link>
                </div>
            </div>
        </AuthLayout>
    );
}
