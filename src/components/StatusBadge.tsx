import React from 'react';
import { CheckCircle2, AlertCircle, Clock, XCircle, RefreshCw } from 'lucide-react';

interface StatusBadgeProps {
  status:
    | 'active'
    | 'building'
    | 'suspended'
    | 'idle'
    | 'success'
    | 'failed'
    | 'paid'
    | 'unpaid'
    | 'waiting_verification'
    | 'rejected'
    | 'expired';
  size?: 'sm' | 'md';
}

export const StatusBadge: React.FC<StatusBadgeProps> = ({ status, size = 'md' }) => {
  const getBadgeConfig = () => {
    switch (status) {
      case 'active':
        return {
          label: 'Aktif Normal',
          bg: 'bg-emerald-500/15',
          text: 'text-emerald-400',
          icon: <CheckCircle2 className="w-3.5 h-3.5" />,
        };
      case 'success':
        return {
          label: 'Berhasil Lengkap',
          bg: 'bg-emerald-500/15',
          text: 'text-emerald-400',
          icon: <CheckCircle2 className="w-3.5 h-3.5" />,
        };
      case 'paid':
        return {
          label: 'Terbayar Lunas',
          bg: 'bg-emerald-500/15',
          text: 'text-emerald-400',
          icon: <CheckCircle2 className="w-3.5 h-3.5" />,
        };
      case 'building':
        return {
          label: 'Sedang Proses',
          bg: 'bg-amber-500/15',
          text: 'text-amber-300',
          icon: <RefreshCw className="w-3.5 h-3.5 animate-spin" />,
        };
      case 'waiting_verification':
        return {
          label: 'Menunggu Verifikasi',
          bg: 'bg-amber-500/15',
          text: 'text-amber-300',
          icon: <Clock className="w-3.5 h-3.5" />,
        };
      case 'unpaid':
        return {
          label: 'Belum Dibayar',
          bg: 'bg-orange-500/15',
          text: 'text-orange-300',
          icon: <Clock className="w-3.5 h-3.5" />,
        };
      case 'expired':
        return {
          label: 'Kedaluwarsa',
          bg: 'bg-slate-500/15',
          text: 'text-slate-400',
          icon: <Clock className="w-3.5 h-3.5" />,
        };
      case 'rejected':
      case 'failed':
      case 'suspended':
        return {
          label: 'Gagal / Ditolak',
          bg: 'bg-rose-500/15',
          text: 'text-rose-300',
          icon: <XCircle className="w-3.5 h-3.5" />,
        };
      case 'idle':
      default:
        return {
          label: 'Siap Dikompilasi',
          bg: 'bg-white/10',
          text: 'text-white/80',
          icon: <AlertCircle className="w-3.5 h-3.5" />,
        };
    }
  };

  const config = getBadgeConfig();
  const paddingClass = size === 'sm' ? 'px-2 py-0.5 text-xs' : 'px-2.5 py-1 text-xs';

  return (
    <span
      className={`inline-flex items-center gap-1.5 font-medium rounded-button ${config.bg} ${config.text} ${paddingClass}`}
    >
      {config.icon}
      <span>{config.label}</span>
    </span>
  );
};
