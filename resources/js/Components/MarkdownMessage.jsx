import React, { useState } from 'react';
import { Copy, Check, Terminal, FileCode } from 'lucide-react';

/**
 * Komponen Renderer Markdown Interaktif & Rapi untuk Pesan Asisten AI
 * Menghilangkan tanda asteris liar (* / **) dan merendernya menjadi HTML terformat (bold, italic, code block, list).
 */
export default function MarkdownMessage({ content = '' }) {
    if (!content) return null;

    // Pisahkan konten berdasarkan blok kode berpagar (```lang ... ```)
    const parts = parseCodeBlocks(content);

    return (
        <div className="space-y-3 text-xs leading-relaxed text-slate-800 w-full min-w-0 max-w-full break-words [overflow-wrap:anywhere]">
            {parts.map((part, index) => {
                if (part.type === 'code') {
                    return (
                        <CodeBlock
                            key={index}
                            language={part.language}
                            code={part.code}
                        />
                    );
                }
                return <TextBlock key={index} text={part.text} />;
            })}
        </div>
    );
}

/**
 * Parser blok kode markdown (```language ... ```)
 */
function parseCodeBlocks(text) {
    const regex = /```([a-zA-Z0-9_\-\.]*)\n([\s\S]*?)```/g;
    const parts = [];
    let lastIndex = 0;
    let match;

    while ((match = regex.exec(text)) !== null) {
        if (match.index > lastIndex) {
            parts.push({
                type: 'text',
                text: text.slice(lastIndex, match.index),
            });
        }
        parts.push({
            type: 'code',
            language: match[1]?.trim() || 'code',
            code: match[2]?.replace(/\n$/, '') || '',
        });
        lastIndex = regex.lastIndex;
    }

    if (lastIndex < text.length) {
        parts.push({
            type: 'text',
            text: text.slice(lastIndex),
        });
    }

    return parts.length > 0 ? parts : [{ type: 'text', text }];
}

/**
 * Komponen Blok Kode dengan Tombol Salin
 */
function CodeBlock({ language, code }) {
    const [copied, setCopied] = useState(false);

    const handleCopy = async () => {
        try {
            await navigator.clipboard.writeText(code);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch (err) {
            console.error('Failed to copy', err);
        }
    };

    const displayLang = language ? language.toUpperCase() : 'KODE';

    return (
        <div className="my-2.5 rounded-lg overflow-hidden border border-slate-700/60 bg-slate-900 text-slate-100 shadow-md w-full min-w-0 max-w-full">
            {/* Header Blok Kode */}
            <div className="flex items-center justify-between px-3 py-1.5 bg-slate-800/90 border-b border-slate-700/50 text-[10px] text-slate-300">
                <div className="flex items-center space-x-1.5 font-mono font-bold tracking-wider text-slate-300">
                    <FileCode className="w-3.5 h-3.5 text-honk-blue" />
                    <span>{displayLang}</span>
                </div>
                <button
                    type="button"
                    onClick={handleCopy}
                    className="inline-flex items-center space-x-1 px-2 py-0.5 rounded bg-slate-700 hover:bg-slate-600 text-slate-200 transition font-medium text-[10px]"
                    title="Salin kode ke papan klip"
                >
                    {copied ? (
                        <>
                            <Check className="w-3 h-3 text-emerald-400" />
                            <span className="text-emerald-400">Tersalin!</span>
                        </>
                    ) : (
                        <>
                            <Copy className="w-3 h-3 text-slate-400" />
                            <span>Salin</span>
                        </>
                    )}
                </button>
            </div>

            {/* Isi Kode Monospace yang Terbungkus Otomatis (Wrap) */}
            <div className="p-3 overflow-x-auto text-[11px] font-mono leading-relaxed bg-slate-950/70 text-slate-200 selection:bg-honk-blue/40 w-full min-w-0 max-w-full">
                <pre className="whitespace-pre-wrap break-all max-w-full font-mono">
                    <code>{code}</code>
                </pre>
            </div>
        </div>
    );
}

/**
 * Komponen Render Teks Biasa (Heading, List, Paragraf, Bold, Italic, Inline Code)
 */
function TextBlock({ text }) {
    const lines = text.split('\n');
    const elements = [];
    let currentList = [];
    let listType = null; // 'ul' | 'ol'

    const flushList = () => {
        if (currentList.length > 0) {
            if (listType === 'ol') {
                elements.push(
                    <ol key={`ol-${elements.length}`} className="list-decimal pl-5 space-y-1 my-1.5">
                        {currentList.map((item, idx) => (
                            <li key={idx} className="text-slate-700">
                                {renderInlineMarkdown(item)}
                            </li>
                        ))}
                    </ol>
                );
            } else {
                elements.push(
                    <ul key={`ul-${elements.length}`} className="list-disc pl-5 space-y-1 my-1.5">
                        {currentList.map((item, idx) => (
                            <li key={idx} className="text-slate-700">
                                {renderInlineMarkdown(item)}
                            </li>
                        ))}
                    </ul>
                );
            }
            currentList = [];
            listType = null;
        }
    };

    lines.forEach((rawLine, idx) => {
        const line = rawLine.trimEnd();

        // 1. Heading (###, ##, #)
        if (line.startsWith('### ')) {
            flushList();
            elements.push(
                <h4 key={`h4-${idx}`} className="font-bold text-slate-900 text-xs mt-3 mb-1 pt-1 border-t border-slate-100 first:border-0 first:mt-0">
                    {renderInlineMarkdown(line.slice(4))}
                </h4>
            );
            return;
        }
        if (line.startsWith('## ')) {
            flushList();
            elements.push(
                <h3 key={`h3-${idx}`} className="font-extrabold text-slate-900 text-[13px] mt-3.5 mb-1.5 pt-1 border-t border-slate-100 first:border-0 first:mt-0">
                    {renderInlineMarkdown(line.slice(3))}
                </h3>
            );
            return;
        }
        if (line.startsWith('# ')) {
            flushList();
            elements.push(
                <h2 key={`h2-${idx}`} className="font-black text-slate-900 text-sm mt-4 mb-2">
                    {renderInlineMarkdown(line.slice(2))}
                </h2>
            );
            return;
        }

        // 2. Ordered List (1. , 2. )
        const olMatch = line.match(/^(\d+)\.\s+(.*)$/);
        if (olMatch) {
            if (listType !== 'ol') flushList();
            listType = 'ol';
            currentList.push(olMatch[2]);
            return;
        }

        // 3. Unordered List (- , * )
        const ulMatch = line.match(/^[\-\*]\s+(.*)$/);
        if (ulMatch) {
            if (listType !== 'ul') flushList();
            listType = 'ul';
            currentList.push(ulMatch[1]);
            return;
        }

        // 4. Baris Kosong
        if (!line.trim()) {
            flushList();
            return;
        }

        // 5. Paragraf biasa
        flushList();
        elements.push(
            <p key={`p-${idx}`} className="leading-relaxed break-words [overflow-wrap:anywhere] min-w-0 max-w-full">
                {renderInlineMarkdown(line)}
            </p>
        );
    });

    flushList();

    return <div className="space-y-1.5 w-full min-w-0 max-w-full break-words">{elements}</div>;
}

/**
 * Render inline formatting: **bold**, *italic*, `inline code`
 */
function renderInlineMarkdown(str) {
    if (!str) return null;

    // Tokenizer regex untuk inline code `...`, bold **...**, dan italic *...*
    const tokens = [];
    let remaining = str;
    let keyIdx = 0;

    // Pola: `code` atau **bold** atau *italic*
    const inlineRegex = /(`[^`]+`|\*\*[^*]+\*\*|\*[^*]+\*)/;

    while (remaining.length > 0) {
        const match = remaining.match(inlineRegex);
        if (!match) {
            // Sisa teks biasa (bersihkan sisa tanda asteris liar yang tidak tertutup)
            const cleaned = remaining.replace(/\*{1,2}/g, '');
            tokens.push(<React.Fragment key={keyIdx++}>{cleaned}</React.Fragment>);
            break;
        }

        const matchIndex = match.index;
        if (matchIndex > 0) {
            const preText = remaining.substring(0, matchIndex).replace(/\*{1,2}/g, '');
            tokens.push(<React.Fragment key={keyIdx++}>{preText}</React.Fragment>);
        }

        const matchedToken = match[0];

        if (matchedToken.startsWith('`') && matchedToken.endsWith('`')) {
            // Inline Code
            const codeContent = matchedToken.slice(1, -1);
            tokens.push(
                <code
                    key={keyIdx++}
                    className="px-1.5 py-0.5 mx-0.5 rounded bg-slate-100 font-mono text-[11px] text-honk-blue font-semibold border border-slate-200"
                >
                    {codeContent}
                </code>
            );
        } else if (matchedToken.startsWith('**') && matchedToken.endsWith('**')) {
            // Bold
            const boldContent = matchedToken.slice(2, -2);
            tokens.push(
                <strong key={keyIdx++} className="font-bold text-slate-900">
                    {boldContent}
                </strong>
            );
        } else if (matchedToken.startsWith('*') && matchedToken.endsWith('*')) {
            // Italic
            const italicContent = matchedToken.slice(1, -1);
            tokens.push(
                <em key={keyIdx++} className="italic text-slate-800">
                    {italicContent}
                </em>
            );
        }

        remaining = remaining.substring(matchIndex + matchedToken.length);
    }

    return tokens;
}
