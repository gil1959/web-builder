import React from 'react';
import { RotateCcw } from 'lucide-react';

const PRESET_SWATCHES = [
    '#008fff',
    '#ffffff',
    '#f8fafc',
    '#0f172a',
    '#1e293b',
    '#ffe400',
    '#10b981',
    '#6366f1',
    '#f43f5e',
];

export default function ColorPicker({ label, value = '#ffffff', defaultValue = '#ffffff', onChange, helper }) {
    const safeColor = /^#[0-9A-Fa-f]{6}$/.test(value || '') ? value : '#ffffff';

    return (
        <div className="space-y-1.5">
            {label && (
                <label className="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                    {label}
                </label>
            )}
            <div className="flex items-center space-x-2">
                <div className="relative w-10 h-9 rounded-button border border-slate-300 overflow-hidden flex-shrink-0 shadow-xs">
                    <input
                        type="color"
                        value={safeColor}
                        onChange={(e) => onChange(e.target.value)}
                        className="absolute inset-[-4px] w-[calc(100%+8px)] h-[calc(100%+8px)] cursor-pointer border-0"
                    />
                </div>
                <input
                    type="text"
                    value={value || ''}
                    onChange={(e) => onChange(e.target.value)}
                    placeholder="#008fff"
                    className="w-28 px-2.5 py-2 bg-slate-50 border border-slate-300 rounded-button text-xs font-mono text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                />
                <div className="flex flex-wrap items-center gap-1">
                    {PRESET_SWATCHES.map((hex) => (
                        <button
                            key={hex}
                            type="button"
                            onClick={() => onChange(hex)}
                            title={hex}
                            className={`w-5 h-5 rounded-full border transition ${
                                value?.toLowerCase() === hex.toLowerCase()
                                    ? 'ring-2 ring-honk-blue ring-offset-1 border-slate-400'
                                    : 'border-slate-300 hover:scale-110'
                            }`}
                            style={{ backgroundColor: hex }}
                        />
                    ))}
                </div>
                {defaultValue && (
                    <button
                        type="button"
                        onClick={() => onChange(defaultValue)}
                        title="Kembalikan ke warna standar"
                        className="p-1.5 rounded-button text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition"
                    >
                        <RotateCcw className="w-3.5 h-3.5" />
                    </button>
                )}
            </div>
            {helper && <p className="text-[11px] text-slate-400">{helper}</p>}
        </div>
    );
}
