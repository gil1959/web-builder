import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import { Layers, ShieldCheck, Globe, Mail, Phone, MapPin } from 'lucide-react';

function FooterColumnList({ items = [] }) {
    if (!Array.isArray(items) || items.length === 0) {
        return null;
    }

    return (
        <ul className="space-y-2 text-sm text-blue-200/75">
            {items.map((item, idx) => {
                const label = typeof item === 'string' ? item : item?.label || '';
                const url = typeof item === 'object' ? (item?.url || '').trim() : '';
                if (!label) return null;

                const isExternal =
                    url.startsWith('http://') ||
                    url.startsWith('https://') ||
                    url.startsWith('mailto:') ||
                    url.startsWith('tel:');

                return (
                    <li key={idx}>
                        {url ? (
                            isExternal ? (
                                <a
                                    href={url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="hover:text-white transition"
                                >
                                    {label}
                                </a>
                            ) : (
                                <Link href={url} className="hover:text-white transition">
                                    {label}
                                </Link>
                            )
                        ) : (
                            <span>{label}</span>
                        )}
                    </li>
                );
            })}
        </ul>
    );
}

export default function LandingFooter() {
    const { site_settings } = usePage().props;
    const identity = site_settings?.identity || {};
    const contact = site_settings?.contact || {};

    const siteName = identity.site_name || 'VIBECODER PAAS';
    const footerDescription =
        contact.footer_description ||
        'Platform otomasi rekayasa aplikasi web cerdas berbasis kecerdasan buatan terpadu dengan failover multi provider, kompilasi berkas Android APK AAB, serta infrastruktur runtime PHP 8.3 SQLite mandiri.';
    const footerCopyright =
        contact.footer_copyright ||
        '© 2026 VibeCoder AI Platform. Seluruh hak cipta dilindungi undang undang.';
    const footerBadge =
        contact.footer_badge || 'Infrastruktur Terisolasi dengan Enkripsi SSL TLS Penuh';

    const col1Title = contact.footer_col1_title || 'Fitur Inti';
    const col1Items = Array.isArray(contact.footer_col1_items)
        ? contact.footer_col1_items
        : [
              { label: 'Multi AI Router Failover', url: '' },
              { label: 'Ruang Kerja PHP 8.3 SQLite', url: '' },
              { label: 'Kompilator Android APK AAB', url: '' },
              { label: 'Wildcard Subdomain Caddy', url: '' },
              { label: 'Ekspor Arsip ZIP Sumber Kode', url: '' },
          ];

    const col2Title = contact.footer_col2_title || 'Informasi & Legal';
    const col2Items = Array.isArray(contact.footer_col2_items)
        ? contact.footer_col2_items
        : [
              { label: 'Artikel & Panduan', url: '/artikel' },
              { label: 'Kebijakan Privasi', url: '/kebijakan-privasi' },
              { label: 'Syarat & Ketentuan', url: '/syarat-ketentuan' },
          ];

    const col3Title = contact.footer_col3_title || 'Akses Portal';
    const col3Items = Array.isArray(contact.footer_col3_items)
        ? contact.footer_col3_items
        : [
              { label: 'Masuk ke Akun', url: '/login' },
              { label: 'Registrasi Pengguna Baru', url: '/register' },
              { label: 'Portal Administrator', url: '/login' },
          ];

    const bottomRight1 = contact.footer_bottom_right_1 ?? 'Standar Rekayasa Perangkat Lunak Indonesia';
    const bottomRight2 = contact.footer_bottom_right_2 ?? 'Server Wilayah Indonesia';

    return (
        <footer className="w-full bg-[#091e3a] text-blue-100/80 border-t border-blue-900/60">
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10">
                    {/* Kolom Profil Perusahaan */}
                    <div className="lg:col-span-2 space-y-4">
                        <div className="flex items-center space-x-3">
                            {identity.logo_url ? (
                                <img
                                    src={identity.logo_url}
                                    alt={siteName}
                                    className="h-9 w-auto max-w-[140px] object-contain"
                                />
                            ) : (
                                <div className="w-9 h-9 bg-honk-blue text-white rounded-button flex items-center justify-center">
                                    <Layers className="w-5 h-5" />
                                </div>
                            )}
                            <span className="font-extrabold text-lg text-white uppercase tracking-tight">
                                {siteName}
                            </span>
                        </div>
                        <p className="text-sm text-blue-200/75 leading-relaxed max-w-sm">
                            {footerDescription}
                        </p>

                        {/* Informasi Kontak Dinamis dari Admin */}
                        <div className="space-y-1.5 text-xs text-blue-200/75 pt-1">
                            {contact.email && (
                                <div className="flex items-center space-x-2">
                                    <Mail className="w-3.5 h-3.5 text-sky-400 flex-shrink-0" />
                                    <span>{contact.email}</span>
                                </div>
                            )}
                            {contact.phone && (
                                <div className="flex items-center space-x-2">
                                    <Phone className="w-3.5 h-3.5 text-sky-400 flex-shrink-0" />
                                    <span>{contact.phone}</span>
                                </div>
                            )}
                            {contact.address && (
                                <div className="flex items-center space-x-2">
                                    <MapPin className="w-3.5 h-3.5 text-sky-400 flex-shrink-0" />
                                    <span>{contact.address}</span>
                                </div>
                            )}
                        </div>

                        {footerBadge && (
                            <div className="pt-2 flex items-center space-x-2.5 text-xs text-blue-200/75">
                                <ShieldCheck className="w-4 h-4 text-sky-400 flex-shrink-0" />
                                <span>{footerBadge}</span>
                            </div>
                        )}
                    </div>

                    {/* Kolom Footer 1 */}
                    <div className="space-y-3">
                        <h4 className="text-xs font-bold text-white uppercase tracking-wider">{col1Title}</h4>
                        <FooterColumnList items={col1Items} />
                    </div>

                    {/* Kolom Footer 2 */}
                    <div className="space-y-3">
                        <h4 className="text-xs font-bold text-white uppercase tracking-wider">{col2Title}</h4>
                        <FooterColumnList items={col2Items} />
                    </div>

                    {/* Kolom Footer 3 */}
                    <div className="space-y-3">
                        <h4 className="text-xs font-bold text-white uppercase tracking-wider">{col3Title}</h4>
                        <FooterColumnList items={col3Items} />
                    </div>
                </div>

                {/* Garis Pembatas Bawah */}
                <div className="mt-12 pt-8 border-t border-blue-900/60 flex flex-col sm:flex-row items-center justify-between text-xs text-blue-200/60">
                    <p>{footerCopyright}</p>
                    {(bottomRight1 || bottomRight2) && (
                        <div className="mt-4 sm:mt-0 flex items-center space-x-6">
                            {bottomRight1 && <span>{bottomRight1}</span>}
                            {bottomRight2 && (
                                <div className="flex items-center space-x-1.5 text-blue-200/75">
                                    <Globe className="w-3.5 h-3.5" />
                                    <span>{bottomRight2}</span>
                                </div>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </footer>
    );
}
