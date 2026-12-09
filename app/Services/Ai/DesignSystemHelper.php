<?php

namespace App\Services\Ai;

use App\Models\Project;
use Illuminate\Support\Facades\File;

class DesignSystemHelper
{
    private const IGNORED_HEX = [
        '#ffffff', '#fff', '#000000', '#000', '#f8fafc', '#f1f5f9', '#e2e8f0',
    ];

    /**
     * Membangun berkas CSS siap pakai (`public/design-theme.css`) dari template desain admin
     * (`css_variables`, `tailwind_v4`, `design_tokens`, `design_md`) atau `custom_design_md` pengguna.
     */
    public function buildDesignThemeCss(Project $project, string $designSpec): string
    {
        $project->loadMissing('designTemplate');
        $template = $project->designTemplate;
        $isCustom = trim((string) ($project->custom_design_md ?? '')) !== '';

        $rawCssVars = '';
        $rawTailwindV4 = '';
        $rawTokens = '';
        $rawDesignSource = '';

        if ($isCustom) {
            $rawDesignSource = trim((string) $project->custom_design_md);
        } elseif ($template) {
            $rawDesignSource = trim((string) ($template->design_md ?? ''));
            $rawCssVars = trim((string) ($template->css_variables ?? ''));
            $rawTailwindV4 = trim((string) ($template->tailwind_v4 ?? ''));
            $rawTokens = trim((string) ($template->design_tokens ?? ''));
        }

        $extractedCssBlocks = $this->extractCssBlocksFromMarkdown($rawDesignSource);
        $themeVars = [];

        // 1. Ekstrak seluruh custom property (--nama: nilai;) dari @theme Tailwind v4 agar jalan di Tailwind CDN & browser standar
        if ($rawTailwindV4 !== '') {
            foreach ($this->extractCustomProperties($rawTailwindV4) as $k => $v) {
                $themeVars[$k] = $v;
            }
        }

        // 2. Ekstrak token dari design_tokens (JSON atau daftar CSS/key:value)
        if ($rawTokens !== '') {
            foreach ($this->extractTokensToCssVars($rawTokens) as $k => $v) {
                if (!isset($themeVars[$k])) {
                    $themeVars[$k] = $v;
                }
            }
        }

        // 3. Ekstrak custom properties dari blok ```css di dalam DESIGN.md / custom_design_md
        if ($extractedCssBlocks !== '') {
            foreach ($this->extractCustomProperties($extractedCssBlocks) as $k => $v) {
                if (!isset($themeVars[$k])) {
                    $themeVars[$k] = $v;
                }
            }
        }

        // Hanya bangun public/design-theme.css jika template/custom DESIGN.md memang memuat variabel CSS, token, atau blok CSS
        $hasCssDefinitions = $rawCssVars !== '' || !empty($themeVars) || $extractedCssBlocks !== '';
        if (!$hasCssDefinitions) {
            return '';
        }

        // 4. Siapkan @import Google Fonts hanya dari teks asli template / custom DESIGN.md (bukan boilerplate skills)
        $fonts = $this->extractFontFamilies($rawDesignSource . "\n" . $rawCssVars . "\n" . $rawTailwindV4 . "\n" . $rawTokens);
        $fontImportCss = $this->buildGoogleFontsImport($fonts);

        $chunks = [];
        $chunks[] = "/* Auto-generated Design System Stylesheet — Wajib dipertahankan oleh AI */";
        if ($fontImportCss !== '') {
            $chunks[] = $fontImportCss;
        }

        if ($rawCssVars !== '') {
            $chunks[] = "/* === CSS VARIABLES RESMI TEMPLATE === */\n" . $this->ensureWrappedInRoot($rawCssVars);
        }

        if (!empty($themeVars)) {
            $lines = [':root {'];
            foreach ($themeVars as $varName => $varVal) {
                $lines[] = "    {$varName}: {$varVal};";
            }
            $lines[] = '}';
            $chunks[] = "/* === TAILWIND V4 & DESIGN TOKENS (:root) === */\n" . implode("\n", $lines);
        }

        if ($extractedCssBlocks !== '' && $rawCssVars === '') {
            $cleanedCssBlocks = $this->stripAtThemeBlocks($extractedCssBlocks);
            if ($cleanedCssBlocks !== '') {
                $chunks[] = "/* === ATURAN CSS DARI DESIGN.MD === */\n" . $cleanedCssBlocks;
            }
        }

        return implode("\n\n", $chunks) . "\n";
    }

    /**
     * Mengekstrak sidik jari desain (nama, hex warna utama, variabel CSS, font, mode gelap/terang)
     * untuk dimasukkan ke kontrak prompt dan divalidasi setelah AI menghasilkan HTML/PHP.
     *
     * @return array{
     *     is_explicit_design: bool,
     *     source_label: string,
     *     hex_colors: array<int, string>,
     *     css_vars: array<int, string>,
     *     fonts: array<int, string>,
     *     is_dark: bool,
     *     has_hard_border: bool
     * }
     */
    public function extractDesignSignature(Project $project, string $designSpec): array
    {
        $project->loadMissing('designTemplate');
        $template = $project->designTemplate;
        $hasCustomMd = trim((string) ($project->custom_design_md ?? '')) !== '';
        $hasTemplate = !$hasCustomMd && $template !== null;

        $sourceLabel = 'Clean Modern Aesthetic (Default)';
        if ($hasCustomMd) {
            $sourceLabel = 'Custom DESIGN.md Unggahan Pengguna';
        } elseif ($hasTemplate) {
            $sourceLabel = 'Template Resmi: ' . $template->name;
        }

        $primarySourceText = $designSpec;
        if ($hasCustomMd) {
            $primarySourceText = (string) $project->custom_design_md;
        } elseif ($hasTemplate) {
            $primarySourceText = implode("\n\n", array_filter([
                (string) ($template->design_md ?? ''),
                (string) ($template->css_variables ?? ''),
                (string) ($template->tailwind_v4 ?? ''),
                (string) ($template->design_tokens ?? ''),
            ]));
        }

        // Kumpulkan warna hex unik yang paling khas
        $hexColors = [];
        if (preg_match_all('/#(?:[0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b/', $primarySourceText, $hexMatches)) {
            foreach ($hexMatches[0] as $rawHex) {
                $lower = strtolower($rawHex);
                if (!in_array($lower, self::IGNORED_HEX, true) && !in_array($lower, $hexColors, true)) {
                    $hexColors[] = $lower;
                }
                if (count($hexColors) >= 12) {
                    break;
                }
            }
        }

        // Kumpulkan nama CSS variable (--...)
        $cssVars = array_slice(array_keys($this->extractCustomProperties($primarySourceText)), 0, 18);

        // Kumpulkan font family
        $fonts = $this->extractFontFamilies($primarySourceText);

        $lowerText = strtolower($primarySourceText);
        if (preg_match('/(?:\*\*theme:\*\*|^\s*theme\s*:)\s*light\b/im', $primarySourceText)) {
            $isDark = false;
        } elseif (preg_match('/(?:\*\*theme:\*\*|^\s*theme\s*:)\s*dark\b/im', $primarySourceText)) {
            $isDark = true;
        } else {
            $explicitLight = str_contains($lowerText, 'light mode')
                || str_contains($lowerText, 'mode terang')
                || str_contains($lowerText, 'pastel paper');
            $explicitDark = str_contains($lowerText, 'dark mode')
                || str_contains($lowerText, 'darkroom')
                || str_contains($lowerText, 'dark background')
                || str_contains($lowerText, 'mode gelap')
                || str_contains($lowerText, 'obsidian')
                || preg_match('/(?:page\s+canvas|body\s+background|latar\s+belakang)[^;\n]{0,40}#0[0-9a-f]{5}\b/i', $primarySourceText) === 1;
            $isDark = $explicitDark && !$explicitLight;
        }

        $hasHardBorder = str_contains($lowerText, 'neo-brutal')
            || str_contains($lowerText, 'neubrutal')
            || str_contains($lowerText, 'sticker')
            || str_contains($lowerText, 'hard shadow')
            || str_contains($lowerText, 'border-2 border-black')
            || preg_match('/shadow-\[\d+px_\d+px_0px_/i', $primarySourceText) === 1;

        return [
            'is_explicit_design' => $hasCustomMd || $hasTemplate,
            'source_label' => $sourceLabel,
            'hex_colors' => $hexColors,
            'css_vars' => $cssVars,
            'fonts' => $fonts,
            'is_dark' => $isDark,
            'has_hard_border' => $hasHardBorder,
        ];
    }

    /**
     * Membangun blok KONTRAK DESAIN PRIORITAS TINGGI yang diletakkan di bagian atas prompt AI.
     */
    public function buildDesignDirectiveBlock(Project $project, string $designSpec, bool $hasThemeCssFile): string
    {
        $sig = $this->extractDesignSignature($project, $designSpec);
        if (!$sig['is_explicit_design']) {
            return '';
        }

        $lines = [];
        $lines[] = "======================================================================";
        $lines[] = "KONTRAK DESAIN WAJIB — {$sig['source_label']} (DILARANG KERAS MENYIMPANG)";
        $lines[] = "======================================================================";
        $lines[] = "Pengguna secara eksplisit memilih desain ini. JANGAN membuat tampilan Tailwind standar (bg-slate-50 / bg-blue-600 polos) yang mengabaikan spesifikasi desain di bawah!";

        if ($hasThemeCssFile) {
            $lines[] = "- WAJIB muat stylesheet tema di dalam `<head>` pada `public/index.php` dan SEMUA halaman tambahan: `<link rel=\"stylesheet\" href=\"design-theme.css\">` (JANGAN menghapus atau menimpa `public/design-theme.css`).";
        }
        if (!empty($sig['hex_colors'])) {
            $lines[] = "- PALET WARNA HEX EKSAK WAJIB DIPAKAI: " . implode(', ', array_slice($sig['hex_colors'], 0, 8)) . " (terapkan pada background halaman, permukaan kartu, navbar, tombol utama/sekunder, aksen, dan teks).";
        }
        if (!empty($sig['css_vars'])) {
            $lines[] = "- VARIABEL CSS WAJIB DIGUNAKAN (`var(...)`): " . implode(', ', array_slice($sig['css_vars'], 0, 10)) . ".";
        }
        if (!empty($sig['fonts'])) {
            $lines[] = "- TIPOGRAFI / FONT WAJIB: " . implode(', ', $sig['fonts']) . " (muat lewat Google Fonts di `<head>` dan terapkan di CSS `font-family`).";
        }
        if ($sig['is_dark']) {
            $lines[] = "- TEMA WARNA: DARK MODE (latar belakang gelap sesuai spesifikasi desain — DILARANG mengubahnya menjadi latar putih polos).";
        } else {
            $lines[] = "- TEMA WARNA: LIGHT / PASTEL MODE sesuai DESIGN.md (pertahankan warna kanvas terang/pastel dan kontras teks persis seperti spesifikasi desain).";
        }
        if ($sig['has_hard_border']) {
            $lines[] = "- GAYA KOMPONEN: Pertahankan karakter border tegas, hard offset shadow, dan gaya kartu/tombol khas sesuai DESIGN.md.";
        }
        $lines[] = "- Baca spesifikasi lengkap DESIGN.md di bawah dan terapkan palet, tipografi, radius, elevasi, layout, serta nuansa visualnya secara 100% setia.";

        return implode("\n", $lines);
    }

    /**
     * Memverifikasi apakah HTML/PHP yang dihasilkan AI benar-benar menerapkan desain pilihan user/template.
     *
     * @param  array<string, mixed>  $signature
     * @return array<int, string> Daftar pelanggaran desain (kosong berarti patuh)
     */
    public function evaluateDesignCompliance(string $renderedHtml, array $signature, bool $hasThemeCssFile): array
    {
        if (empty($signature['is_explicit_design'])) {
            return [];
        }

        $hexColors = (array) ($signature['hex_colors'] ?? []);
        $cssVars = (array) ($signature['css_vars'] ?? []);
        $fonts = (array) ($signature['fonts'] ?? []);

        // Terapkan penegakan ketat bila desain memiliki stylesheet/variabel CSS atau >= 2 warna hex khas
        $hasRichSpec = $hasThemeCssFile || count($hexColors) >= 2 || !empty($cssVars);
        if (!$hasRichSpec) {
            return [];
        }

        $issues = [];
        $lowerHtml = strtolower($renderedHtml);

        // 1. Jika public/design-theme.css tersedia, cek apakah di-link atau minimal variabel CSS-nya di-embed langsung
        $linksThemeCss = str_contains($lowerHtml, 'design-theme.css');
        $matchedVars = 0;
        foreach ($cssVars as $varName) {
            if (str_contains($lowerHtml, strtolower($varName))) {
                $matchedVars++;
            }
        }

        // 2. Cek kecocokan warna hex khas desain
        $matchedHex = 0;
        foreach ($hexColors as $hex) {
            if (str_contains($lowerHtml, strtolower($hex))) {
                $matchedHex++;
            }
        }

        $requiredHexMatches = count($hexColors) >= 2 ? 2 : count($hexColors);
        $hasColorsOrVars = ($matchedHex >= $requiredHexMatches && $requiredHexMatches > 0)
            || ($linksThemeCss && $matchedVars >= 1)
            || ($matchedVars >= 2);

        if (!$hasColorsOrVars && (!empty($hexColors) || !empty($cssVars))) {
            $sampleHex = !empty($hexColors) ? implode(', ', array_slice($hexColors, 0, 6)) : '-';
            $sampleVars = !empty($cssVars) ? implode(', ', array_slice($cssVars, 0, 6)) : '-';
            $linkHint = $hasThemeCssFile ? 'Sertakan `<link rel="stylesheet" href="design-theme.css">` di `<head>` dan ' : '';
            $issues[] = "Desain visual pada halaman utama belum sesuai dengan {$signature['source_label']}. {$linkHint}terapkan palet warna eksak ({$sampleHex}) dan variabel CSS ({$sampleVars}) dari DESIGN.md ke seluruh body, header, kartu, dan tombol (JANGAN memakai warna biru/abu-abu default generik).";
        } elseif ($hasThemeCssFile && !$linksThemeCss && $matchedVars === 0) {
            $issues[] = "Berkas `design-theme.css` dari {$signature['source_label']} belum dimuat. Tambahkan `<link rel=\"stylesheet\" href=\"design-theme.css\">` di dalam `<head>` dan gunakan variabel CSS tema tersebut.";
        }

        // 3. Cek kepatuhan dark mode jika desain secara eksplisit bertema gelap
        if (!empty($signature['is_dark']) && preg_match('/<body\b[^>]*class=["\'][^"\']*\b(?:bg-white|bg-slate-50|bg-gray-50)\b/i', $renderedHtml)) {
            $issues[] = "Desain {$signature['source_label']} mewajibkan DARK MODE (latar gelap), namun `<body>` masih memakai latar putih polos (`bg-white` / `bg-slate-50`). Ganti latar `<body>` dan permukaan kartu sesuai palet gelap DESIGN.md.";
        }

        // 4. Cek tipografi / Google Font jika desain menentukan font spesifik
        if (!empty($fonts)) {
            $matchedFont = false;
            foreach ($fonts as $font) {
                $cleanFont = strtolower(trim($font));
                if ($cleanFont !== '' && (str_contains($lowerHtml, $cleanFont) || str_contains($lowerHtml, str_replace(' ', '+', $cleanFont)))) {
                    $matchedFont = true;
                    break;
                }
            }
            if (!$matchedFont) {
                $fontList = implode(', ', array_slice($fonts, 0, 3));
                $issues[] = "Tipografi dari {$signature['source_label']} belum diterapkan. Muat dan gunakan font ({$fontList}) melalui Google Fonts serta CSS `font-family` sesuai DESIGN.md.";
            }
        }

        return $issues;
    }

    /**
     * Memuat lampiran gambar statis referensi desain (custom screenshot atau thumbnail template admin)
     * agar model AI multimodal dapat melihat visual acuan secara langsung pada putaran awal.
     *
     * @return array<int, array{mime_type: string, base64: string, name: string}>
     */
    public function resolveDesignVisionAttachments(Project $project): array
    {
        $project->loadMissing('designTemplate');
        $hasCustomMd = trim((string) ($project->custom_design_md ?? '')) !== '';

        $candidatePaths = [];
        if (!empty($project->custom_design_screenshot_path)) {
            $candidatePaths[] = (string) $project->custom_design_screenshot_path;
        } elseif (!$hasCustomMd && !empty($project->designTemplate?->screenshot_path)) {
            $candidatePaths[] = (string) $project->designTemplate->screenshot_path;
        }

        foreach ($candidatePaths as $rawPath) {
            $trimmed = trim($rawPath);
            if ($trimmed === '' || preg_match('#^https?://#i', $trimmed)) {
                continue;
            }

            $rel = ltrim($trimmed, '/');
            $pathsToTry = [
                public_path($rel),
                storage_path('app/public/' . preg_replace('#^storage/#', '', $rel)),
            ];

            foreach ($pathsToTry as $fullPath) {
                if (!File::exists($fullPath) || is_dir($fullPath)) {
                    continue;
                }

                $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
                $mimeMap = [
                    'png' => 'image/png',
                    'jpg' => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                ];
                if (!isset($mimeMap[$ext])) {
                    continue;
                }

                $size = @filesize($fullPath);
                if ($size === false || $size <= 0 || $size > 4 * 1024 * 1024) {
                    continue;
                }

                $rawBytes = @File::get($fullPath);
                if (!is_string($rawBytes) || $rawBytes === '') {
                    continue;
                }

                return [[
                    'mime_type' => $mimeMap[$ext],
                    'base64' => base64_encode($rawBytes),
                    'name' => basename($fullPath),
                ]];
            }
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    private function extractCustomProperties(string $text): array
    {
        $vars = [];
        if (preg_match_all('/(--[a-zA-Z0-9_-]+)\s*:\s*([^;{}\r\n]+);/', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $name = trim($m[1]);
                $val = trim($m[2]);
                if ($name !== '' && $val !== '' && !str_starts_with($name, '--tw-')) {
                    $vars[$name] = $val;
                }
            }
        }
        return $vars;
    }

    /**
     * @return array<string, string>
     */
    private function extractTokensToCssVars(string $rawTokens): array
    {
        $vars = $this->extractCustomProperties($rawTokens);
        $decoded = json_decode($rawTokens, true);
        if (is_array($decoded)) {
            $this->flattenTokenArray($decoded, '', $vars);
        }
        return $vars;
    }

    /**
     * @param  array<string|int, mixed>  $data
     * @param  array<string, string>  $out
     */
    private function flattenTokenArray(array $data, string $prefix, array &$out): void
    {
        foreach ($data as $key => $val) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', (string) $key) ?? (string) $key);
            $slug = trim($slug, '-');
            if ($slug === '') {
                continue;
            }
            $nextPrefix = $prefix !== '' ? "{$prefix}-{$slug}" : $slug;

            if (is_array($val)) {
                if (isset($val['value']) && (is_string($val['value']) || is_numeric($val['value']))) {
                    $out['--' . $nextPrefix] = trim((string) $val['value']);
                } else {
                    $this->flattenTokenArray($val, $nextPrefix, $out);
                }
            } elseif (is_string($val) || is_numeric($val)) {
                $strVal = trim((string) $val);
                if ($strVal !== '' && strlen($strVal) <= 120) {
                    $out['--' . $nextPrefix] = $strVal;
                }
            }
        }
    }

    private function extractCssBlocksFromMarkdown(string $markdown): string
    {
        if (!preg_match_all('/```css\s*\r?\n([\s\S]*?)```/i', $markdown, $matches)) {
            return '';
        }
        $blocks = array_filter(array_map('trim', $matches[1]));
        return implode("\n\n", $blocks);
    }

    private function ensureWrappedInRoot(string $css): string
    {
        if (str_contains($css, '{') && str_contains($css, '}')) {
            return $css;
        }
        $props = $this->extractCustomProperties($css);
        if (empty($props)) {
            return $css;
        }
        $lines = [':root {'];
        foreach ($props as $k => $v) {
            $lines[] = "    {$k}: {$v};";
        }
        $lines[] = '}';
        return implode("\n", $lines);
    }

    private function stripAtThemeBlocks(string $css): string
    {
        $stripped = preg_replace('/@theme\s*\{[\s\S]*?\}/i', '', $css) ?? $css;
        $stripped = trim((string) preg_replace("/\n{3,}/", "\n\n", $stripped));
        return $stripped;
    }

    /**
     * @return array<int, string>
     */
    private function extractFontFamilies(string $text): array
    {
        $found = [];

        // 1. Prioritaskan nama font yang secara eksplisit dideklarasikan di variabel --font-* atau font-family
        if (preg_match_all('/(?:--font-[a-zA-Z0-9_-]+|font-family)\s*:\s*[\'"]([A-Za-z][A-Za-z0-9\s\-]{2,36})[\'"]/i', $text, $varMatches)) {
            foreach ($varMatches[1] as $f) {
                $clean = trim($f);
                $lower = strtolower($clean);
                if (
                    !in_array($lower, ['sans-serif', 'serif', 'monospace', 'system-ui', 'inherit', 'arial', 'helvetica', 'segoe ui', 'roboto'], true)
                    && !in_array($clean, $found, true)
                ) {
                    $found[] = $clean;
                }
                if (count($found) >= 4) {
                    return $found;
                }
            }
        }

        // 2. Deteksi font Google Fonts populer yang disebut di DESIGN.md
        foreach (self::GOOGLE_FONTS as $font) {
            if (stripos($text, $font) !== false && !in_array($font, $found, true)) {
                $found[] = $font;
            }
            if (count($found) >= 4) {
                break;
            }
        }

        return array_slice($found, 0, 4);
    }

    private const GOOGLE_FONTS = [
        'Plus Jakarta Sans', 'Space Grotesk', 'Playfair Display', 'Instrument Serif',
        'Syne', 'Outfit', 'Sora', 'Manrope', 'DM Sans', 'DM Serif Display',
        'Poppins', 'Montserrat', 'Inter', 'Bricolage Grotesque', 'Fraunces',
        'JetBrains Mono', 'IBM Plex Mono', 'IBM Plex Sans', 'Archivo',
        'Cormorant Garamond', 'Lora', 'Merriweather', 'Nunito', 'Quicksand',
        'Rubik', 'Fredoka', 'Work Sans', 'Figtree', 'Urbanist', 'Lexend',
        'Epilogue', 'Red Hat Display',
    ];

    /**
     * @param  array<int, string>  $fonts
     */
    private function buildGoogleFontsImport(array $fonts): string
    {
        $googleLower = array_map('strtolower', self::GOOGLE_FONTS);
        $families = [];
        foreach ($fonts as $font) {
            if (!in_array(strtolower(trim($font)), $googleLower, true)) {
                continue;
            }
            $encoded = str_replace(' ', '+', trim($font));
            $families[] = "family={$encoded}:wght@400;500;600;700;800";
        }
        if (empty($families)) {
            return '';
        }
        return "@import url('https://fonts.googleapis.com/css2?" . implode('&', $families) . "&display=swap');";
    }
}
