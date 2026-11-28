import React, { useEffect, useRef, useState } from 'react';
import { useEditor, EditorContent } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import TextAlign from '@tiptap/extension-text-align';
import Link from '@tiptap/extension-link';
import Image from '@tiptap/extension-image';
import { TextStyle } from '@tiptap/extension-text-style';
import Color from '@tiptap/extension-color';
import Placeholder from '@tiptap/extension-placeholder';
import CharacterCount from '@tiptap/extension-character-count';
import axios from 'axios';
import {
    Bold,
    Italic,
    Underline as UnderlineIcon,
    Strikethrough,
    AlignLeft,
    AlignCenter,
    AlignRight,
    AlignJustify,
    List,
    ListOrdered,
    Quote,
    Code,
    Link2,
    Image as ImageIcon,
    Undo2,
    Redo2,
    Minus,
    Heading1,
    Heading2,
    Heading3,
    Pilcrow,
    RemoveFormatting,
    Loader2,
} from 'lucide-react';

export default function RichTextEditor({
    value = '',
    onChange,
    placeholder = 'Tulis konten lengkap di sini...',
    uploadUrl = '/admin/media/upload',
    minHeight = '320px',
}) {
    const fileInputRef = useRef(null);
    const [isUploadingImage, setIsUploadingImage] = useState(false);
    const [showHelp, setShowHelp] = useState(false);

    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                heading: {
                    levels: [1, 2, 3],
                },
                link: false,
                underline: false,
            }),
            Underline,
            TextStyle,
            Color,
            TextAlign.configure({
                types: ['heading', 'paragraph'],
            }),
            Link.configure({
                openOnClick: false,
                autolink: true,
            }),
            Image.configure({
                HTMLAttributes: {
                    class: 'rounded-lg max-w-full h-auto my-3',
                },
            }),
            Placeholder.configure({
                placeholder,
            }),
            CharacterCount,
        ],
        content: value || '',
        onUpdate: ({ editor: ed }) => {
            if (onChange) {
                onChange(ed.getHTML());
            }
        },
        editorProps: {
            attributes: {
                class: 'prose-none px-4 py-3 text-slate-900 focus:outline-none',
                style: `min-height: ${minHeight};`,
            },
            handleKeyDown: (_view, event) => {
                if (event.altKey && event.key === '0') {
                    event.preventDefault();
                    setShowHelp((prev) => !prev);
                    return true;
                }
                return false;
            },
        },
    });

    // Sinkronisasi perubahan value dari luar (misal Generate Konten AI atau reset form)
    useEffect(() => {
        if (!editor) return;
        const currentHtml = editor.getHTML();
        if (value !== undefined && value !== null && value !== currentHtml) {
            editor.commands.setContent(value || '', false);
        }
    }, [value, editor]);

    if (!editor) {
        return (
            <div className="border border-slate-300 rounded-button bg-slate-50 p-6 text-xs text-slate-400">
                Memuat teks editor...
            </div>
        );
    }

    const activeBlockTag = editor.isActive('heading', { level: 1 })
        ? 'h1'
        : editor.isActive('heading', { level: 2 })
        ? 'h2'
        : editor.isActive('heading', { level: 3 })
        ? 'h3'
        : editor.isActive('blockquote')
        ? 'blockquote'
        : editor.isActive('bulletList')
        ? 'ul > li'
        : editor.isActive('orderedList')
        ? 'ol > li'
        : 'p';

    const wordCount = editor.storage.characterCount?.words ? editor.storage.characterCount.words() : 0;

    const handleSetLink = () => {
        const previousUrl = editor.getAttributes('link').href || '';
        const url = window.prompt('Masukkan URL tautan (https://...):', previousUrl);
        if (url === null) return;
        if (url === '') {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();
            return;
        }
        editor.chain().focus().extendMarkRange('link').setLink({ href: url, target: '_blank' }).run();
    };

    const handleUploadImage = async (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        setIsUploadingImage(true);
        try {
            const fd = new FormData();
            fd.append('image', file);
            const res = await axios.post(uploadUrl, fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            if (res.data?.url) {
                editor.chain().focus().setImage({ src: res.data.url, alt: file.name }).run();
            }
        } catch (err) {
            alert('Gagal mengunggah gambar ke dalam editor.');
        } finally {
            setIsUploadingImage(false);
            e.target.value = '';
        }
    };

    const ToolButton = ({ active, onClick, title, disabled = false, children }) => (
        <button
            type="button"
            onClick={onClick}
            disabled={disabled}
            title={title}
            className={`p-1.5 rounded-[5px] transition flex items-center justify-center ${
                active
                    ? 'bg-honk-blue text-white shadow-xs'
                    : 'text-slate-600 hover:bg-slate-200/70 hover:text-slate-900'
            } disabled:opacity-40`}
        >
            {children}
        </button>
    );

    return (
        <div className="border border-slate-300 rounded-[10px] overflow-hidden bg-white shadow-xs focus-within:border-honk-blue focus-within:ring-1 focus-within:ring-honk-blue transition">
            {/* Toolbar Editor Lengkap */}
            <div className="bg-slate-50 border-b border-slate-200 px-2.5 py-2 flex flex-wrap items-center gap-1">
                {/* Undo / Redo */}
                <div className="flex items-center space-x-0.5 pr-1.5 border-r border-slate-200">
                    <ToolButton
                        onClick={() => editor.chain().focus().undo().run()}
                        disabled={!editor.can().undo()}
                        title="Urungkan (Ctrl+Z)"
                    >
                        <Undo2 className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        onClick={() => editor.chain().focus().redo().run()}
                        disabled={!editor.can().redo()}
                        title="Ulangi (Ctrl+Y)"
                    >
                        <Redo2 className="w-3.5 h-3.5" />
                    </ToolButton>
                </div>

                {/* Block Style */}
                <div className="flex items-center space-x-0.5 px-1 border-r border-slate-200">
                    <ToolButton
                        active={editor.isActive('paragraph')}
                        onClick={() => editor.chain().focus().setParagraph().run()}
                        title="Paragraf Normal"
                    >
                        <Pilcrow className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive('heading', { level: 1 })}
                        onClick={() => editor.chain().focus().toggleHeading({ level: 1 }).run()}
                        title="Heading 1"
                    >
                        <Heading1 className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive('heading', { level: 2 })}
                        onClick={() => editor.chain().focus().toggleHeading({ level: 2 }).run()}
                        title="Heading 2"
                    >
                        <Heading2 className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive('heading', { level: 3 })}
                        onClick={() => editor.chain().focus().toggleHeading({ level: 3 }).run()}
                        title="Heading 3"
                    >
                        <Heading3 className="w-3.5 h-3.5" />
                    </ToolButton>
                </div>

                {/* Text Formatting */}
                <div className="flex items-center space-x-0.5 px-1 border-r border-slate-200">
                    <ToolButton
                        active={editor.isActive('bold')}
                        onClick={() => editor.chain().focus().toggleBold().run()}
                        title="Tebal / Bold (Ctrl+B)"
                    >
                        <Bold className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive('italic')}
                        onClick={() => editor.chain().focus().toggleItalic().run()}
                        title="Miring / Italic (Ctrl+I)"
                    >
                        <Italic className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive('underline')}
                        onClick={() => editor.chain().focus().toggleUnderline().run()}
                        title="Garis Bawah / Underline (Ctrl+U)"
                    >
                        <UnderlineIcon className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive('strike')}
                        onClick={() => editor.chain().focus().toggleStrike().run()}
                        title="Coret / Strikethrough"
                    >
                        <Strikethrough className="w-3.5 h-3.5" />
                    </ToolButton>
                    <label
                        title="Warna Teks"
                        className="p-1 rounded-[5px] hover:bg-slate-200/70 cursor-pointer flex items-center"
                    >
                        <input
                            type="color"
                            value={editor.getAttributes('textStyle').color || '#111111'}
                            onChange={(e) => editor.chain().focus().setColor(e.target.value).run()}
                            className="w-4 h-4 p-0 border-0 bg-transparent cursor-pointer"
                        />
                    </label>
                </div>

                {/* Text Alignment */}
                <div className="flex items-center space-x-0.5 px-1 border-r border-slate-200">
                    <ToolButton
                        active={editor.isActive({ textAlign: 'left' })}
                        onClick={() => editor.chain().focus().setTextAlign('left').run()}
                        title="Rata Kiri"
                    >
                        <AlignLeft className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive({ textAlign: 'center' })}
                        onClick={() => editor.chain().focus().setTextAlign('center').run()}
                        title="Rata Tengah"
                    >
                        <AlignCenter className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive({ textAlign: 'right' })}
                        onClick={() => editor.chain().focus().setTextAlign('right').run()}
                        title="Rata Kanan"
                    >
                        <AlignRight className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive({ textAlign: 'justify' })}
                        onClick={() => editor.chain().focus().setTextAlign('justify').run()}
                        title="Rata Kiri & Kanan (Justify)"
                    >
                        <AlignJustify className="w-3.5 h-3.5" />
                    </ToolButton>
                </div>

                {/* Lists & Quotes */}
                <div className="flex items-center space-x-0.5 px-1 border-r border-slate-200">
                    <ToolButton
                        active={editor.isActive('bulletList')}
                        onClick={() => editor.chain().focus().toggleBulletList().run()}
                        title="Daftar Poin (Bullet List)"
                    >
                        <List className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive('orderedList')}
                        onClick={() => editor.chain().focus().toggleOrderedList().run()}
                        title="Daftar Bernomor (Numbered List)"
                    >
                        <ListOrdered className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive('blockquote')}
                        onClick={() => editor.chain().focus().toggleBlockquote().run()}
                        title="Kutipan (Blockquote)"
                    >
                        <Quote className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        active={editor.isActive('codeBlock')}
                        onClick={() => editor.chain().focus().toggleCodeBlock().run()}
                        title="Blok Kode"
                    >
                        <Code className="w-3.5 h-3.5" />
                    </ToolButton>
                    <ToolButton
                        onClick={() => editor.chain().focus().setHorizontalRule().run()}
                        title="Garis Pemisah"
                    >
                        <Minus className="w-3.5 h-3.5" />
                    </ToolButton>
                </div>

                {/* Media & Clean */}
                <div className="flex items-center space-x-0.5 px-1">
                    <ToolButton
                        active={editor.isActive('link')}
                        onClick={handleSetLink}
                        title="Sisipkan / Edit Tautan"
                    >
                        <Link2 className="w-3.5 h-3.5" />
                    </ToolButton>

                    <input
                        ref={fileInputRef}
                        type="file"
                        accept="image/png,image/jpeg,image/webp,image/gif"
                        onChange={handleUploadImage}
                        className="hidden"
                    />
                    <ToolButton
                        onClick={() => fileInputRef.current?.click()}
                        disabled={isUploadingImage}
                        title="Unggah & Sisipkan Gambar"
                    >
                        {isUploadingImage ? (
                            <Loader2 className="w-3.5 h-3.5 animate-spin" />
                        ) : (
                            <ImageIcon className="w-3.5 h-3.5" />
                        )}
                    </ToolButton>

                    <ToolButton
                        onClick={() => editor.chain().focus().unsetAllMarks().clearNodes().run()}
                        title="Bersihkan Format"
                    >
                        <RemoveFormatting className="w-3.5 h-3.5" />
                    </ToolButton>
                </div>
            </div>

            {/* Area Tulis WYSIWYG */}
            <div className="bg-white max-h-[540px] overflow-y-auto">
                <EditorContent editor={editor} />
            </div>

            {showHelp && (
                <div className="px-4 py-2.5 bg-blue-50 border-t border-blue-200 text-[11px] text-slate-700 flex flex-wrap gap-4">
                    <span><strong>Ctrl+B</strong> Tebal</span>
                    <span><strong>Ctrl+I</strong> Miring</span>
                    <span><strong>Ctrl+U</strong> Garis Bawah</span>
                    <span><strong>Ctrl+Z / Y</strong> Urung / Ulang</span>
                    <span><strong>Alt+0</strong> Tutup Bantuan</span>
                </div>
            )}

            {/* Status Bar Bawah seperti Editor Profesional */}
            <div className="bg-slate-50 border-t border-slate-200 px-3 py-1.5 flex items-center justify-between text-[11px] text-slate-500">
                <div className="flex items-center space-x-3">
                    <span className="font-mono font-bold text-slate-700">{activeBlockTag}</span>
                    <button
                        type="button"
                        onClick={() => setShowHelp((p) => !p)}
                        className="text-slate-400 hover:text-slate-600 transition"
                    >
                        Press Alt+0 for help
                    </button>
                </div>
                <span className="font-mono font-semibold text-slate-600">{wordCount} words</span>
            </div>
        </div>
    );
}
