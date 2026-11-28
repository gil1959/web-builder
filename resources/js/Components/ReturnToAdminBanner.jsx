import React, { useState } from 'react';
import { usePage, router } from '@inertiajs/react';
import { ShieldAlert, ArrowLeftRight } from 'lucide-react';

export default function ReturnToAdminBanner() {
    const { impersonation, auth } = usePage().props;
    const [returning, setReturning] = useState(false);

    if (!impersonation?.active) {
        return null;
    }

    const handleReturn = () => {
        setReturning(true);
        router.post('/impersonate/return', {}, {
            onFinish: () => setReturning(false),
        });
    };

    return (
        <div className="bg-honk-blue text-white px-4 sm:px-6 py-2.5 border-b border-blue-600 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 z-50 shadow-sm">
            <div className="flex items-center space-x-2.5 text-xs font-bold">
                <ShieldAlert className="w-4 h-4 text-white flex-shrink-0" />
                <span>
                    Mode Login As Aktif: Anda sedang masuk sebagai{' '}
                    <strong className="underline">{auth?.user?.name}</strong> ({auth?.user?.email})
                </span>
            </div>

            <button
                type="button"
                onClick={handleReturn}
                disabled={returning}
                className="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-button bg-white hover:bg-blue-50 text-honk-blue font-bold text-xs uppercase tracking-wider transition shadow-soft disabled:opacity-50 self-start sm:self-auto"
            >
                <ArrowLeftRight className="w-3.5 h-3.5 text-honk-blue" />
                <span>{returning ? 'Mengalihkan...' : `Kembali ke Admin (${impersonation.admin_name || 'Admin'})`}</span>
            </button>
        </div>
    );
}
