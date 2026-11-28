import React from 'react';
import { CheckCircle2, Clock, XCircle, AlertCircle, Loader2 } from 'lucide-react';

export default function StatusBadge({ status, label }) {
    let bg = 'bg-slate-100 text-slate-700 border-slate-200';
    let Icon = Clock;
    let text = label || status;

    switch (status) {
        case 'active':
        case 'paid':
        case 'ready':
        case 'success':
            bg = 'bg-emerald-50 text-emerald-800 border-emerald-200';
            Icon = CheckCircle2;
            text = label || 'Aktif';
            break;
        case 'pending':
        case 'waiting':
        case 'waiting_verification':
            bg = 'bg-amber-50 text-amber-800 border-amber-200';
            Icon = Clock;
            text = label || 'Sedang Diproses';
            break;
        case 'exhausted':
            bg = 'bg-amber-50 text-amber-800 border-amber-200';
            Icon = AlertCircle;
            text = label || 'Kuota Habis';
            break;
        case 'rate_limited':
            bg = 'bg-purple-50 text-purple-800 border-purple-200';
            Icon = Clock;
            text = label || 'Batas Frekuensi';
            break;
        case 'down':
            bg = 'bg-rose-50 text-rose-800 border-rose-200';
            Icon = XCircle;
            text = label || 'Tidak Aktif';
            break;
        case 'building':
        case 'processing':
            bg = 'bg-blue-50 text-blue-800 border-blue-200';
            Icon = Loader2;
            text = label || 'Sedang Proses';
            break;
        case 'failed':
        case 'expired':
        case 'rejected':
            bg = 'bg-rose-50 text-rose-800 border-rose-200';
            Icon = XCircle;
            text = label || 'Ditolak';
            break;
        default:
            bg = 'bg-slate-100 text-slate-700 border-slate-200';
            Icon = AlertCircle;
            text = label || status;
    }

    return (
        <span className={`inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-button text-xs font-bold border ${bg}`}>
            <Icon className={`w-3.5 h-3.5 ${status === 'building' || status === 'processing' ? 'animate-spin' : ''}`} />
            <span>{text}</span>
        </span>
    );
}
