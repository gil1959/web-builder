import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import StatusBadge from '../../Components/StatusBadge';
import {
    Wallet,
    Users,
    Globe,
    TrendingUp,
    FolderGit2,
    BookOpen,
    Bell,
    Clock,
    ArrowRight,
    CheckSquare,
    Calendar,
} from 'lucide-react';

export default function Dashboard({
    stats = {},
    traffic = { today: 0, week: 0, total: 0, chart_7_days: [] },
    recentTransactions = [],
    recentUsers = [],
}) {
    const [hoveredBar, setHoveredBar] = useState(null);
    const chartData = traffic.chart_7_days || [];
    const maxVisitors = Math.max(10, ...chartData.map((d) => d.visitors || 0));

    return (
        <DashboardLayout activeTab="dashboard" isAdmin={true} pageTitle="Dashboard Analitik">
            <Head title="Admin | Dashboard Utama" />

            <div className="space-y-6">
                {/* 3 Kartu Metrik Utama: Total Pendapatan, Total Pengguna, Trafik Pengunjung */}
                <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {/* Total Pendapatan */}
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft flex flex-col justify-between">
                        <div className="flex items-start justify-between">
                            <div>
                                <span className="text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Total Pendapatan
                                </span>
                                <div className="text-2xl sm:text-3xl font-black text-slate-900 mt-2 font-mono">
                                    Rp {Number(stats.total_revenue || 0).toLocaleString('id-ID')}
                                </div>
                            </div>
                            <div className="w-11 h-11 rounded-button bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100">
                                <Wallet className="w-5 h-5" />
                            </div>
                        </div>

                        <div className="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span className="text-slate-500">
                                Bulan ini:{' '}
                                <strong className="text-slate-800 font-mono">
                                    Rp {Number(stats.monthly_revenue || 0).toLocaleString('id-ID')}
                                </strong>
                            </span>
                            <Link
                                href="/admin/payments"
                                className="font-bold text-honk-blue hover:underline flex items-center space-x-1"
                            >
                                <span>{stats.pending_payments_count || 0} Menunggu</span>
                                <ArrowRight className="w-3 h-3" />
                            </Link>
                        </div>
                    </div>

                    {/* Total Pengguna */}
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft flex flex-col justify-between">
                        <div className="flex items-start justify-between">
                            <div>
                                <span className="text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Total Pengguna
                                </span>
                                <div className="text-2xl sm:text-3xl font-black text-slate-900 mt-2 font-mono">
                                    {Number(stats.total_users || 0).toLocaleString('id-ID')}
                                </div>
                            </div>
                            <div className="w-11 h-11 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center border border-blue-100">
                                <Users className="w-5 h-5" />
                            </div>
                        </div>

                        <div className="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span className="text-slate-500">
                                Akun Pro:{' '}
                                <strong className="text-emerald-700 font-mono">
                                    {Number(stats.pro_users_count || 0).toLocaleString('id-ID')}
                                </strong>
                                <span className="mx-1.5 text-slate-300">|</span>
                                Baru hari ini:{' '}
                                <strong className="text-slate-800 font-mono">+{stats.new_users_today || 0}</strong>
                            </span>
                            <Link
                                href="/admin/users"
                                className="font-bold text-honk-blue hover:underline flex items-center space-x-1"
                            >
                                <span>Kelola</span>
                                <ArrowRight className="w-3 h-3" />
                            </Link>
                        </div>
                    </div>

                    {/* Trafik Pengunjung (Unik IP) */}
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft flex flex-col justify-between">
                        <div className="flex items-start justify-between mb-3">
                            <div>
                                <span className="text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Trafik Pengunjung (Unik IP)
                                </span>
                            </div>
                            <div className="w-9 h-9 rounded-button bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100">
                                <Globe className="w-4 h-4" />
                            </div>
                        </div>

                        <div className="grid grid-cols-3 gap-2 pt-1">
                            <div className="p-2.5 rounded-button bg-slate-50 border border-slate-200/80 text-center">
                                <span className="block text-[10px] font-bold uppercase text-slate-500">Hari Ini</span>
                                <span className="text-lg font-black text-honk-blue font-mono mt-0.5 block">
                                    {Number(traffic.today || 0).toLocaleString('id-ID')}
                                </span>
                            </div>
                            <div className="p-2.5 rounded-button bg-slate-50 border border-slate-200/80 text-center">
                                <span className="block text-[10px] font-bold uppercase text-slate-500">Minggu Ini</span>
                                <span className="text-lg font-black text-slate-900 font-mono mt-0.5 block">
                                    {Number(traffic.week || 0).toLocaleString('id-ID')}
                                </span>
                            </div>
                            <div className="p-2.5 rounded-button bg-slate-50 border border-slate-200/80 text-center">
                                <span className="block text-[10px] font-bold uppercase text-slate-500">Total Keseluruhan</span>
                                <span className="text-lg font-black text-slate-900 font-mono mt-0.5 block">
                                    {Number(traffic.total || 0).toLocaleString('id-ID')}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Strip Metrik Sekunder */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft flex items-center space-x-3">
                        <div className="w-9 h-9 rounded-button bg-purple-50 text-purple-600 flex items-center justify-center">
                            <FolderGit2 className="w-4 h-4" />
                        </div>
                        <div>
                            <span className="text-[11px] font-semibold text-slate-500 block">Total Proyek Web</span>
                            <span className="text-lg font-black text-slate-900 font-mono">
                                {Number(stats.total_projects || 0).toLocaleString('id-ID')}
                            </span>
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft flex items-center space-x-3">
                        <div className="w-9 h-9 rounded-button bg-amber-50 text-amber-600 flex items-center justify-center">
                            <Clock className="w-4 h-4" />
                        </div>
                        <div>
                            <span className="text-[11px] font-semibold text-slate-500 block">Menunggu Approval</span>
                            <span className="text-lg font-black text-slate-900 font-mono">
                                {Number(stats.pending_payments_count || 0).toLocaleString('id-ID')}
                            </span>
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft flex items-center space-x-3">
                        <div className="w-9 h-9 rounded-button bg-sky-50 text-sky-600 flex items-center justify-center">
                            <BookOpen className="w-4 h-4" />
                        </div>
                        <div>
                            <span className="text-[11px] font-semibold text-slate-500 block">Artikel Terbit</span>
                            <span className="text-lg font-black text-slate-900 font-mono">
                                {Number(stats.published_articles || 0).toLocaleString('id-ID')} / {stats.total_articles || 0}
                            </span>
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft flex items-center space-x-3">
                        <div className="w-9 h-9 rounded-button bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <Bell className="w-4 h-4" />
                        </div>
                        <div>
                            <span className="text-[11px] font-semibold text-slate-500 block">Subscriber Notifikasi</span>
                            <span className="text-lg font-black text-slate-900 font-mono">
                                {Number(stats.push_subscribers || 0).toLocaleString('id-ID')}
                            </span>
                        </div>
                    </div>
                </div>

                {/* Grafik Pengunjung (7 Hari Terakhir) */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5">
                    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-4">
                        <div className="flex items-center space-x-2.5">
                            <div className="w-9 h-9 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center">
                                <TrendingUp className="w-4 h-4" />
                            </div>
                            <div>
                                <h2 className="text-base font-bold text-slate-900">
                                    Grafik Pengunjung (7 Hari Terakhir)
                                </h2>
                                <p className="text-xs text-slate-500">
                                    Jumlah pengunjung berdasarkan alamat IP unik harian.
                                </p>
                            </div>
                        </div>

                        <div className="flex items-center space-x-2 text-xs text-slate-500">
                            <Calendar className="w-3.5 h-3.5" />
                            <span>7 Hari Terakhir</span>
                        </div>
                    </div>

                    {/* Responsive SVG Bar Chart */}
                    <div className="relative pt-4">
                        <div className="grid grid-cols-7 gap-3 sm:gap-5 items-end h-56 border-b border-slate-200 pb-2 relative">
                            {/* Grid horizontal lines */}
                            <div className="absolute inset-0 flex flex-col justify-between pointer-events-none pb-2">
                                {[100, 75, 50, 25, 0].map((pct) => (
                                    <div key={pct} className="w-full border-t border-dashed border-slate-100" />
                                ))}
                            </div>

                            {chartData.map((item, idx) => {
                                const heightPct = Math.max(4, Math.round(((item.visitors || 0) / maxVisitors) * 100));
                                const isHovered = hoveredBar === idx;
                                return (
                                    <div
                                        key={item.date || idx}
                                        onMouseEnter={() => setHoveredBar(idx)}
                                        onMouseLeave={() => setHoveredBar(null)}
                                        className="relative h-full flex flex-col justify-end items-center group cursor-pointer z-10"
                                    >
                                        {/* Tooltip / Value badge */}
                                        <div
                                            className={`mb-1.5 px-2 py-0.5 rounded text-[11px] font-mono font-bold transition ${
                                                isHovered
                                                    ? 'bg-honk-blue text-white shadow-sm'
                                                    : 'bg-blue-50 text-honk-blue'
                                            }`}
                                        >
                                            {Number(item.visitors || 0).toLocaleString('id-ID')}
                                        </div>

                                        {/* Bar */}
                                        <div
                                            className={`w-full max-w-[44px] rounded-t-[8px] transition-all duration-300 ${
                                                isHovered
                                                    ? 'bg-blue-600 shadow-md'
                                                    : idx === chartData.length - 1
                                                    ? 'bg-honk-blue'
                                                    : 'bg-honk-blue/75'
                                            }`}
                                            style={{ height: `${heightPct}%` }}
                                        />
                                    </div>
                                );
                            })}
                        </div>

                        {/* X-Axis Labels */}
                        <div className="grid grid-cols-7 gap-3 sm:gap-5 pt-2.5 text-center">
                            {chartData.map((item, idx) => (
                                <div key={item.date || idx} className="text-[11px]">
                                    <span className="font-bold text-slate-700 block">{item.label}</span>
                                    <span className="text-[10px] text-slate-400">{item.day}</span>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>

                {/* Tabel Transaksi & Pengguna Terbaru */}
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    {/* Transaksi Terbaru */}
                    <div className="lg:col-span-7 bg-white border border-slate-200/90 rounded-[16px] shadow-soft overflow-hidden">
                        <div className="p-5 border-b border-slate-100 flex items-center justify-between">
                            <h3 className="font-bold text-sm text-slate-900 flex items-center space-x-2">
                                <CheckSquare className="w-4 h-4 text-honk-blue" />
                                <span>Transaksi Terbaru</span>
                            </h3>
                            <Link href="/admin/payments" className="text-xs font-bold text-honk-blue hover:underline">
                                Lihat Semua
                            </Link>
                        </div>

                        {recentTransactions.length === 0 ? (
                            <div className="p-8 text-center text-xs text-slate-400">
                                Belum ada transaksi tercatat.
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-xs text-slate-700">
                                    <thead className="bg-slate-50 text-[10px] uppercase font-bold text-slate-500 border-b border-slate-100">
                                        <tr>
                                            <th className="p-3.5">Faktur</th>
                                            <th className="p-3.5">Pengguna</th>
                                            <th className="p-3.5">Nominal</th>
                                            <th className="p-3.5">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {recentTransactions.map((tx) => (
                                            <tr key={tx.id} className="hover:bg-slate-50/60">
                                                <td className="p-3.5 font-mono font-bold text-honk-blue">
                                                    {tx.invoice_number}
                                                </td>
                                                <td className="p-3.5">
                                                    <p className="font-semibold text-slate-900">{tx.user?.name || '-'}</p>
                                                    <p className="text-[10px] text-slate-400">{tx.plan?.name || '-'}</p>
                                                </td>
                                                <td className="p-3.5 font-mono font-bold">
                                                    Rp {Number(tx.total_amount || 0).toLocaleString('id-ID')}
                                                </td>
                                                <td className="p-3.5">
                                                    <StatusBadge status={tx.status} />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>

                    {/* Pengguna Terbaru */}
                    <div className="lg:col-span-5 bg-white border border-slate-200/90 rounded-[16px] shadow-soft overflow-hidden">
                        <div className="p-5 border-b border-slate-100 flex items-center justify-between">
                            <h3 className="font-bold text-sm text-slate-900 flex items-center space-x-2">
                                <Users className="w-4 h-4 text-honk-blue" />
                                <span>Pengguna Terbaru</span>
                            </h3>
                            <Link href="/admin/users" className="text-xs font-bold text-honk-blue hover:underline">
                                Kelola Pengguna
                            </Link>
                        </div>

                        <div className="divide-y divide-slate-100">
                            {recentUsers.map((u) => (
                                <div key={u.id} className="p-4 flex items-center justify-between gap-3">
                                    <div className="flex items-center space-x-3 min-w-0">
                                        {u.avatar_url ? (
                                            <img
                                                src={u.avatar_url}
                                                alt={u.name}
                                                className="w-8 h-8 rounded-full object-cover border border-slate-200 flex-shrink-0"
                                            />
                                        ) : (
                                            <div className="w-8 h-8 rounded-full bg-blue-50 text-honk-blue flex items-center justify-center font-bold text-[11px] uppercase flex-shrink-0">
                                                {u.name?.slice(0, 2) || 'US'}
                                            </div>
                                        )}
                                        <div className="min-w-0">
                                            <p className="text-xs font-bold text-slate-900 truncate">{u.name}</p>
                                            <p className="text-[11px] text-slate-400 truncate">{u.email}</p>
                                        </div>
                                    </div>
                                    <span className="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-slate-100 text-slate-700 flex-shrink-0">
                                        {u.plan}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </DashboardLayout>
    );
}
