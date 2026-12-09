<?php

namespace App\Services\Hosting;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Generator Ikon Aplikasi Android (Multi-Density PNG) Otomatis dari Logo Asli Website.
 *
 * Prioritas deteksi logo:
 * 1. Logo <img> atau <link rel="icon" / "apple-touch-icon"> pada HTML/PHP halaman utama web.
 * 2. Berkas logo/icon eksplisit pada ruang kerja (logo.*, favicon.*, icon.*, uploads/images bertema logo).
 * 3. Ikon <svg> brand asli di dalam <header>/<nav> (dirender via Imagick atau Pure-PHP SVG-to-GD 4x supersampled).
 * 4. Monogram vektor besar beresolusi tinggi dengan warna brand asli website (tidak pernah lagi titik/huruf kecil 9px).
 */
class AndroidIconGenerator
{
    /**
     * @var array<string, int>
     */
    private const PURE_APK_ENTRIES = [
        'res/mipmap-mdpi-v4/ic_launcher.png' => 48,
        'res/mipmap-mdpi-v4/ic_launcher_round.png' => 48,
        'res/mipmap-hdpi-v4/ic_launcher.png' => 72,
        'res/mipmap-hdpi-v4/ic_launcher_round.png' => 72,
        'res/mipmap-xhdpi-v4/ic_launcher.png' => 96,
        'res/mipmap-xhdpi-v4/ic_launcher_round.png' => 96,
        'res/mipmap-xxhdpi-v4/ic_launcher.png' => 144,
        'res/mipmap-xxhdpi-v4/ic_launcher_round.png' => 144,
        'res/mipmap-xxxhdpi-v4/ic_launcher.png' => 192,
        'res/mipmap-xxxhdpi-v4/ic_launcher_round.png' => 192,
    ];

    /**
     * @var array<string, int>
     */
    private const RES_DENSITIES = [
        'mipmap-mdpi' => 48,
        'mipmap-hdpi' => 72,
        'mipmap-xhdpi' => 96,
        'mipmap-xxhdpi' => 144,
        'mipmap-xxxhdpi' => 192,
    ];

    /**
     * Menghasilkan byte PNG seluruh densitas APK untuk PurePhpApkBuilder.
     *
     * @param  array<int, string>  $logs
     * @return array<string, string> Map path APK (res/mipmap-.../ic_launcher*.png) => raw PNG bytes
     */
    public function generateApkIconEntries(
        string $workspacePublicDir,
        string $appName,
        array &$logs = [],
        ?string $explicitIconPath = null
    ): array {
        if (!extension_loaded('gd')) {
            return [];
        }

        $masterCanvas = $this->buildMasterLogoCanvas($workspacePublicDir, $appName, $logs, $explicitIconPath);
        if (!$masterCanvas) {
            return [];
        }

        $icons = [];
        foreach (self::PURE_APK_ENTRIES as $entryName => $size) {
            $isRound = str_contains($entryName, '_round.png');
            $icons[$entryName] = $this->renderDensityPngBytes($masterCanvas, $size, $isRound);
        }

        imagedestroy($masterCanvas);

        return $icons;
    }

    /**
     * Menghasilkan berkas PNG multi-density ke direktori res/ Android SDK / Capacitor scaffold.
     *
     * @param  array<int, string>  $logs
     */
    public function generateResDirectoryIcons(
        string $resDir,
        string $workspacePublicDir,
        string $appName,
        array &$logs = [],
        ?string $explicitIconPath = null
    ): void {
        if (!extension_loaded('gd')) {
            return;
        }

        $masterCanvas = $this->buildMasterLogoCanvas($workspacePublicDir, $appName, $logs, $explicitIconPath);
        if (!$masterCanvas) {
            return;
        }

        foreach (self::RES_DENSITIES as $folder => $size) {
            $targetDir = "{$resDir}/{$folder}";
            File::ensureDirectoryExists($targetDir);
            File::put("{$targetDir}/ic_launcher.png", $this->renderDensityPngBytes($masterCanvas, $size, false));
            File::put("{$targetDir}/ic_launcher_round.png", $this->renderDensityPngBytes($masterCanvas, $size, true));
        }

        imagedestroy($masterCanvas);
    }

    /**
     * Menghasilkan 1 berkas PNG pratinjau (192x192 squircle) agar user melihat ikon APK persis
     * seperti yang akan muncul di layar HP Android sebelum kompilasi.
     */
    public function generatePreviewPngBytes(
        string $workspacePublicDir,
        string $appName,
        ?string $explicitIconPath = null
    ): string {
        if (!extension_loaded('gd')) {
            return '';
        }

        $logs = [];
        $masterCanvas = $this->buildMasterLogoCanvas($workspacePublicDir, $appName, $logs, $explicitIconPath);
        if (!$masterCanvas) {
            return '';
        }

        $bytes = $this->renderDensityPngBytes($masterCanvas, 192, false);
        imagedestroy($masterCanvas);

        return $bytes;
    }

    /**
     * Membangun kanvas master 512x512 HD dari logo asli website pengguna.
     *
     * @param  array<int, string>  $logs
     * @return \GdImage|false
     */
    private function buildMasterLogoCanvas(
        string $workspacePublicDir,
        string $appName,
        array &$logs,
        ?string $explicitIconPath = null
    ) {
        $html = $this->readWorkspacePrimaryHtml($workspacePublicDir);
        $cssVarsMap = $this->readWorkspaceCssVars($workspacePublicDir);
        $brandColor = $this->detectBrandColor($html, $cssVarsMap);

        // 0. Ikon kustom yang diunggah langsung oleh user di modal APK (prioritas tertinggi)
        $customCandidates = array_filter([
            $explicitIconPath,
            rtrim($workspacePublicDir, '/\\') . '/images/app-icon.png',
            rtrim($workspacePublicDir, '/\\') . '/images/app-icon.jpg',
            rtrim($workspacePublicDir, '/\\') . '/images/app-icon.webp',
        ]);
        foreach ($customCandidates as $customPath) {
            if ($customPath && file_exists($customPath)) {
                $loaded = $this->loadImageFromFile($customPath);
                if ($loaded) {
                    $logs[] = '[Icon Engine] Menggunakan ikon kustom yang dipilih pengguna untuk logo APK.';
                    $canvas = $this->composeRasterLogoCanvas($loaded, $brandColor);
                    imagedestroy($loaded);
                    return $canvas;
                }
            }
        }

        // 1. Cari logo gambar asli dari HTML halaman utama (<header>/<nav> <img>, <link rel="icon">, dll.)
        $htmlCandidates = $this->extractImageCandidatesFromHtml($html);
        foreach ($htmlCandidates as $cand) {
            $resolved = $this->loadImageCandidate($cand['src'], $workspacePublicDir, $brandColor);
            if ($resolved) {
                $logs[] = "[Icon Engine] Logo APK otomatis diambil dari {$cand['source']}: {$cand['label']}";
                $canvas = $this->composeRasterLogoCanvas($resolved, $brandColor);
                imagedestroy($resolved);
                return $canvas;
            }
        }

        // 2. Cari berkas logo / favicon khusus di direktori publik workspace
        $fileCandidates = $this->discoverWorkspaceLogoFiles($workspacePublicDir);
        foreach ($fileCandidates as $filePath) {
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            if ($ext === 'svg') {
                $svgMarkup = (string) @file_get_contents($filePath);
                $svgCanvas = $this->renderSvgToCanvas($svgMarkup, $brandColor, null);
                if ($svgCanvas) {
                    $logs[] = '[Icon Engine] Logo APK otomatis dirender dari berkas logo SVG: ' . basename($filePath);
                    return $svgCanvas;
                }
                continue;
            }

            $loaded = $this->loadImageFromFile($filePath);
            if ($loaded) {
                $logs[] = '[Icon Engine] Logo APK otomatis diambil dari berkas logo web: ' . basename($filePath);
                $canvas = $this->composeRasterLogoCanvas($loaded, $brandColor);
                imagedestroy($loaded);
                return $canvas;
            }
        }

        // 3. Isolasi blok brand kiri navbar (BUKAN tombol CTA / menu kanan)
        $brandBlock = $this->extractHeaderBrandBlock($html);

        // 3a. Deteksi logo kotak huruf/monogram asli di kiri navbar (contoh: `[ K ] KOS KOSAN`)
        $monogramBadge = $this->extractHeaderBrandMonogram($brandBlock, $cssVarsMap);
        if ($monogramBadge !== null) {
            $logs[] = "[Icon Engine] Logo APK otomatis dirender dari kotak logo navbar web ('{$monogramBadge['text']}').";
            return $this->renderHighResMonogramCanvas(
                $monogramBadge['text'],
                $monogramBadge['bg_color'],
                $monogramBadge['fg_color'],
                $monogramBadge['border_color'],
                true
            );
        }

        // 3b. Ekstrak & render ikon <svg> brand asli HANYA dari blok brand kiri (abaikan panah tombol CTA!)
        $headerSvgInfo = $this->extractHeaderBrandSvg($brandBlock, $cssVarsMap);
        if ($headerSvgInfo !== null) {
            $svgBg = $headerSvgInfo['bg_color'] ?? $brandColor;
            $svgStroke = $headerSvgInfo['fg_color'] ?? null;
            $svgCanvas = $this->renderSvgToCanvas($headerSvgInfo['svg'], $svgBg, $svgStroke);
            if ($svgCanvas) {
                $hexBg = sprintf('#%02x%02x%02x', $svgBg[0], $svgBg[1], $svgBg[2]);
                $logs[] = "[Icon Engine] Logo APK otomatis dirender dari logo SVG header website (warna brand {$hexBg}).";
                return $svgCanvas;
            }
        }

        // 4. Fallback terakhir: Monogram brand HD besar & tajam (bukan titik/huruf 9px!) dengan warna asli web
        $hexBrand = sprintf('#%02x%02x%02x', $brandColor[0], $brandColor[1], $brandColor[2]);
        $logs[] = "[Icon Engine] Logo gambar tidak ditemukan; membangun monogram HD otomatis dari identitas web (warna {$hexBrand}).";

        return $this->renderHighResMonogramCanvas($appName, $brandColor);
    }

    /**
     * Merender kanvas master 512x512 ke ukuran target (48..192) dalam format squircle atau lingkaran penuh.
     *
     * @param  \GdImage  $master
     */
    private function renderDensityPngBytes($master, int $size, bool $isRound): string
    {
        $scale = 2;
        $workSize = $size * $scale;

        $work = imagecreatetruecolor($workSize, $workSize);
        imagealphablending($work, false);
        imagesavealpha($work, true);
        $trans = imagecolorallocatealpha($work, 0, 0, 0, 127);
        imagefill($work, 0, 0, $trans);
        imagealphablending($work, true);

        imagecopyresampled($work, $master, 0, 0, 0, 0, $workSize, $workSize, imagesx($master), imagesy($master));

        // Terapkan masker lingkaran rapi untuk ic_launcher_round atau sudut squircle untuk ic_launcher
        $masked = $this->applyShapeMask($work, $isRound);
        imagedestroy($work);

        $out = imagecreatetruecolor($size, $size);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        $outTrans = imagecolorallocatealpha($out, 0, 0, 0, 127);
        imagefill($out, 0, 0, $outTrans);
        imagealphablending($out, true);

        imagecopyresampled($out, $masked, 0, 0, 0, 0, $size, $size, $workSize, $workSize);
        imagedestroy($masked);

        ob_start();
        imagepng($out, null, 6);
        $bytes = (string) ob_get_clean();
        imagedestroy($out);

        return $bytes;
    }

    /**
     * @param  \GdImage  $src
     * @return \GdImage
     */
    private function applyShapeMask($src, bool $isCircle)
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefill($dst, 0, 0, $transparent);

        $cx = ($w - 1) / 2.0;
        $cy = ($h - 1) / 2.0;
        $r = $w / 2.0;
        $cornerR = $w * 0.22;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $inside = false;
                if ($isCircle) {
                    $dx = $x - $cx;
                    $dy = $y - $cy;
                    $inside = ($dx * $dx + $dy * $dy) <= ($r * $r);
                } else {
                    // Rounded square (squircle Android)
                    $inside = true;
                    if ($x < $cornerR && $y < $cornerR) {
                        $dx = $cornerR - $x;
                        $dy = $cornerR - $y;
                        $inside = ($dx * $dx + $dy * $dy) <= ($cornerR * $cornerR);
                    } elseif ($x > $w - 1 - $cornerR && $y < $cornerR) {
                        $dx = $x - ($w - 1 - $cornerR);
                        $dy = $cornerR - $y;
                        $inside = ($dx * $dx + $dy * $dy) <= ($cornerR * $cornerR);
                    } elseif ($x < $cornerR && $y > $h - 1 - $cornerR) {
                        $dx = $cornerR - $x;
                        $dy = $y - ($h - 1 - $cornerR);
                        $inside = ($dx * $dx + $dy * $dy) <= ($cornerR * $cornerR);
                    } elseif ($x > $w - 1 - $cornerR && $y > $h - 1 - $cornerR) {
                        $dx = $x - ($w - 1 - $cornerR);
                        $dy = $y - ($h - 1 - $cornerR);
                        $inside = ($dx * $dx + $dy * $dy) <= ($cornerR * $cornerR);
                    }
                }

                if ($inside) {
                    $rgba = imagecolorat($src, $x, $y);
                    imagesetpixel($dst, $x, $y, $rgba);
                }
            }
        }

        return $dst;
    }

    /**
     * Menyusun logo raster (PNG/JPG/WebP/ICO) ke kanvas 512x512 sambil menjaga rasio aspek asli (anti-gepeng).
     *
     * @param  \GdImage  $sourceImg
     * @param  array{0: int, 1: int, 2: int}  $brandColor
     * @return \GdImage
     */
    private function composeRasterLogoCanvas($sourceImg, array $brandColor)
    {
        $size = 512;
        $srcW = max(1, imagesx($sourceImg));
        $srcH = max(1, imagesy($sourceImg));
        $aspect = $srcW / $srcH;

        $stats = $this->analyzeImageTransparencyAndBrightness($sourceImg);

        $canvas = imagecreatetruecolor($size, $size);
        imagealphablending($canvas, true);
        imagesavealpha($canvas, true);

        // Pilih warna latar cerdas:
        // - Jika logo transparan & pikselnya dominan putih/terang -> pakai warna brand gelap/kontras agar logo tidak hilang!
        // - Jika logo transparan & pikselnya berwarna/gelap -> pakai latar putih bersih
        // - Jika logo solid persegi (rasio ~1:1) -> penuhi kanvas langsung tanpa bingkai putih yang janggal
        if (!$stats['has_transparency'] && $aspect >= 0.85 && $aspect <= 1.15) {
            imagecopyresampled($canvas, $sourceImg, 0, 0, 0, 0, $size, $size, $srcW, $srcH);
            return $canvas;
        }

        if ($stats['has_transparency'] && $stats['avg_brightness'] > 205) {
            $bgColorRgb = $this->isColorLight($brandColor) ? [15, 23, 42] : $brandColor;
        } elseif (!$stats['has_transparency'] && $stats['corner_color'] !== null) {
            $bgColorRgb = $stats['corner_color'];
        } else {
            $bgColorRgb = [255, 255, 255];
        }

        $bg = imagecolorallocate($canvas, $bgColorRgb[0], $bgColorRgb[1], $bgColorRgb[2]);
        imagefilledrectangle($canvas, 0, 0, $size, $size, $bg);

        $pad = (int) round($size * 0.12);
        $maxInner = $size - ($pad * 2);

        if ($aspect >= 1.0) {
            $drawW = $maxInner;
            $drawH = max(1, (int) round($maxInner / $aspect));
        } else {
            $drawH = $maxInner;
            $drawW = max(1, (int) round($maxInner * $aspect));
        }

        $dstX = (int) round(($size - $drawW) / 2);
        $dstY = (int) round(($size - $drawH) / 2);

        imagecopyresampled($canvas, $sourceImg, $dstX, $dstY, 0, 0, $drawW, $drawH, $srcW, $srcH);

        return $canvas;
    }

    /**
     * @param  \GdImage  $img
     * @return array{has_transparency: bool, avg_brightness: float, corner_color: ?array{0: int, 1: int, 2: int}}
     */
    private function analyzeImageTransparencyAndBrightness($img): array
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $stepX = max(1, (int) floor($w / 24));
        $stepY = max(1, (int) floor($h / 24));

        $transparentCount = 0;
        $opaqueCount = 0;
        $brightnessSum = 0.0;

        for ($y = 0; $y < $h; $y += $stepY) {
            for ($x = 0; $x < $w; $x += $stepX) {
                $rgba = imagecolorat($img, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;
                if ($alpha > 20) {
                    $transparentCount++;
                } else {
                    $r = ($rgba >> 16) & 0xFF;
                    $g = ($rgba >> 8) & 0xFF;
                    $b = $rgba & 0xFF;
                    $brightnessSum += (0.299 * $r + 0.587 * $g + 0.114 * $b);
                    $opaqueCount++;
                }
            }
        }

        $cornerColor = null;
        $topLeft = imagecolorat($img, 0, 0);
        if ((($topLeft >> 24) & 0x7F) <= 10) {
            $cornerColor = [($topLeft >> 16) & 0xFF, ($topLeft >> 8) & 0xFF, $topLeft & 0xFF];
        }

        return [
            'has_transparency' => $transparentCount > 4,
            'avg_brightness' => $opaqueCount > 0 ? ($brightnessSum / $opaqueCount) : 128.0,
            'corner_color' => $cornerColor,
        ];
    }

    private function readWorkspacePrimaryHtml(string $workspacePublicDir): string
    {
        foreach (['index.php', 'index.html'] as $file) {
            $path = rtrim($workspacePublicDir, '/\\') . '/' . $file;
            if (file_exists($path) && is_file($path)) {
                return (string) @file_get_contents($path);
            }
        }
        return '';
    }

    /**
     * @return array<string, string>
     */
    private function readWorkspaceCssVars(string $workspacePublicDir): array
    {
        $vars = [];
        $cssPath = rtrim($workspacePublicDir, '/\\') . '/design-theme.css';
        if (file_exists($cssPath)) {
            $css = (string) @file_get_contents($cssPath);
            if (preg_match_all('/(--[a-zA-Z0-9_-]+)\s*:\s*([^;{}\r\n]+);/', $css, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $vars[trim($m[1])] = trim($m[2]);
                }
            }
        }
        return $vars;
    }

    /**
     * Mengekstrak kandidat URL/path gambar logo & favicon dari HTML halaman utama website.
     *
     * @return array<int, array{src: string, source: string, label: string}>
     */
    private function extractImageCandidatesFromHtml(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }

        $candidates = [];
        $seen = [];
        $push = static function (string $src, string $source) use (&$candidates, &$seen): void {
            $clean = html_entity_decode(trim($src), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($clean === '' || str_contains($clean, '<?') || str_contains($clean, '{{')) {
                return;
            }
            if (isset($seen[$clean])) {
                return;
            }
            $seen[$clean] = true;
            $label = str_starts_with($clean, 'data:') ? substr($clean, 0, 36) . '...' : basename(parse_url($clean, PHP_URL_PATH) ?: $clean);
            $candidates[] = ['src' => $clean, 'source' => $source, 'label' => $label];
        };

        // 1. Tag <img> di dalam <header> atau <nav> (prioritaskan yang menyebut logo/brand)
        if (preg_match_all('/<(?:header|nav)\b[^>]*>([\s\S]*?)<\/(?:header|nav)>/i', $html, $headerBlocks)) {
            $headerHtml = implode("\n", $headerBlocks[1]);
            if (preg_match_all('/<img\b[^>]*>/i', $headerHtml, $imgTags)) {
                // Pass A: img dengan kata kunci logo/brand/icon
                foreach ($imgTags[0] as $tag) {
                    if (preg_match('/(?:logo|brand|emblem|icon)/i', $tag) && preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $m)) {
                        $push($m[1], 'logo header website');
                    }
                }
                // Pass B: img pertama di header/nav (umumnya logo perusahaan)
                foreach ($imgTags[0] as $tag) {
                    if (preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $m)) {
                        $push($m[1], 'gambar header website');
                    }
                }
            }
        }

        // 2. <link rel="apple-touch-icon"> dan <link rel="icon"> / shortcut icon
        if (preg_match_all('/<link\b[^>]*>/i', $html, $linkTags)) {
            foreach ($linkTags[0] as $tag) {
                if (preg_match('/\brel\s*=\s*["\'][^"\']*(?:apple-touch-icon|shortcut\s+icon|icon)[^"\']*["\']/i', $tag)) {
                    if (preg_match('/\bhref\s*=\s*["\']([^"\']+)["\']/i', $tag, $m)) {
                        $push($m[1], 'favicon website');
                    }
                }
            }
        }

        // 3. Tag <img> di bagian mana pun yang secara eksplisit memiliki atribut logo/brand
        if (preg_match_all('/<img\b[^>]*>/i', $html, $allImgs)) {
            foreach ($allImgs[0] as $tag) {
                if (preg_match('/(?:alt|class|id|src)\s*=\s*["\'][^"\']*(?:logo|brand-mark|app-icon)[^"\']*["\']/i', $tag)) {
                    if (preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $m)) {
                        $push($m[1], 'gambar logo halaman');
                    }
                }
            }
        }

        return $candidates;
    }

    /**
     * Memuat gambar dari path lokal, data URI, atau URL publik secara aman.
     *
     * @param  array{0: int, 1: int, 2: int}  $brandColor
     * @return \GdImage|false|null
     */
    private function loadImageCandidate(string $src, string $workspacePublicDir, array $brandColor)
    {
        // A. Data URI (base64 PNG/JPG/WebP atau inline SVG)
        if (preg_match('#^data:image/([a-zA-Z0-9+.-]+)(;base64)?,(.*)$#is', $src, $m)) {
            $subtype = strtolower($m[1]);
            $isBase64 = !empty($m[2]);
            $payload = $isBase64 ? base64_decode($m[3], true) : rawurldecode($m[3]);
            if (!is_string($payload) || $payload === '') {
                return null;
            }
            if (str_contains($subtype, 'svg')) {
                return $this->renderSvgToCanvas($payload, $brandColor, null);
            }
            return $this->loadImageFromBytes($payload, $subtype);
        }

        // B. URL eksternal (https:// / http://)
        if (preg_match('#^https?://#i', $src)) {
            try {
                $resp = Http::withoutVerifying()->timeout(6)->get($src);
                if ($resp->successful() && strlen($resp->body()) > 64 && strlen($resp->body()) <= 2 * 1024 * 1024) {
                    $ctype = strtolower((string) $resp->header('Content-Type'));
                    if (str_contains($ctype, 'svg') || str_ends_with(strtolower((string) parse_url($src, PHP_URL_PATH)), '.svg')) {
                        return $this->renderSvgToCanvas($resp->body(), $brandColor, null);
                    }
                    return $this->loadImageFromBytes($resp->body());
                }
            } catch (\Throwable $e) {
                return null;
            }
            return null;
        }

        // C. Path lokal workspace (termasuk /workspaces/{sub}/uploads/..., /uploads/..., images/...)
        $cleanPath = (string) (parse_url($src, PHP_URL_PATH) ?: $src);
        $cleanPath = ltrim(str_replace(['../', '..\\'], '', $cleanPath), '/\\');
        $cleanPath = preg_replace('#^(?:workspaces|live)/[^/]+/#i', '', $cleanPath) ?? $cleanPath;
        if (str_starts_with($cleanPath, 'public/')) {
            $cleanPath = substr($cleanPath, 7);
        }

        $basePub = rtrim($workspacePublicDir, '/\\');
        $candidates = [
            $basePub . '/' . $cleanPath,
            $basePub . '/images/' . basename($cleanPath),
            $basePub . '/uploads/' . basename($cleanPath),
        ];

        foreach ($candidates as $path) {
            if (file_exists($path) && is_file($path) && filesize($path) > 32) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if ($ext === 'svg') {
                    return $this->renderSvgToCanvas((string) @file_get_contents($path), $brandColor, null);
                }
                $img = $this->loadImageFromFile($path);
                if ($img) {
                    return $img;
                }
            }
        }

        return null;
    }

    /**
     * Menemukan berkas logo/favicon eksplisit di ruang kerja (mengutamakan nama logo/icon/favicon,
     * bukan asal mengambil foto hero/produk acak).
     *
     * @return array<int, string>
     */
    private function discoverWorkspaceLogoFiles(string $workspacePublicDir): array
    {
        $base = rtrim($workspacePublicDir, '/\\');
        $explicit = [];

        $exactPaths = [
            'images/logo.png', 'images/logo.webp', 'images/logo.jpg', 'images/logo.jpeg', 'images/logo.svg',
            'uploads/logo.png', 'uploads/logo.webp', 'uploads/logo.jpg', 'uploads/logo.jpeg', 'uploads/logo.svg',
            'logo.png', 'logo.webp', 'logo.jpg', 'logo.jpeg', 'logo.svg',
            'apple-touch-icon.png', 'icon.png', 'favicon.png', 'favicon.svg', 'favicon.ico',
            'img/logo.png', 'img/logo.svg', 'assets/logo.png', 'assets/logo.svg',
        ];
        foreach ($exactPaths as $rel) {
            $full = "{$base}/{$rel}";
            if (file_exists($full) && is_file($full) && filesize($full) > 32) {
                $explicit[] = $full;
            }
        }

        $namedLogos = [];
        foreach (['images', 'uploads', 'img', 'assets'] as $sub) {
            $dir = "{$base}/{$sub}";
            if (!is_dir($dir)) {
                continue;
            }
            foreach (File::files($dir) as $file) {
                $ext = strtolower($file->getExtension());
                if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ico'], true)) {
                    continue;
                }
                if (preg_match('/logo|icon|brand|emblem|favicon/i', $file->getFilename())) {
                    $namedLogos[] = $file->getPathname();
                }
            }
        }

        // Urutkan berkas berlabel logo berdasarkan waktu ubah terbaru (logo unggahan terbaru user menang)
        usort($namedLogos, static fn (string $a, string $b) => @filemtime($b) <=> @filemtime($a));

        return array_values(array_unique(array_merge($explicit, $namedLogos)));
    }

    /**
     * @return \GdImage|false|null
     */
    private function loadImageFromFile(string $path)
    {
        if (!file_exists($path) || !is_file($path)) {
            return null;
        }
        $bytes = @file_get_contents($path);
        if (!is_string($bytes) || $bytes === '') {
            return null;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return $this->loadImageFromBytes($bytes, $ext);
    }

    /**
     * @return \GdImage|false|null
     */
    private function loadImageFromBytes(string $bytes, string $hint = '')
    {
        // Jika berkas .ico memuat PNG tertanam (format ICO modern Vista+), ekstrak PNG-nya langsung
        if ($hint === 'ico' || str_starts_with($bytes, "\x00\x00\x01\x00")) {
            $pngPos = strpos($bytes, "\x89PNG\r\n\x1a\n");
            if ($pngPos !== false) {
                $img = @imagecreatefromstring(substr($bytes, $pngPos));
                if ($img !== false) {
                    return $img;
                }
            }
        }

        if ($hint === 'webp' && function_exists('imagecreatefromwebp')) {
            $tmp = @tempnam(sys_get_temp_dir(), 'vc_webp_');
            if ($tmp) {
                @file_put_contents($tmp, $bytes);
                $img = @imagecreatefromwebp($tmp);
                @unlink($tmp);
                if ($img !== false) {
                    return $img;
                }
            }
        }

        $img = @imagecreatefromstring($bytes);
        return $img !== false ? $img : null;
    }

    /**
     * Mengisolasi HANYA blok brand/logo pertama di sisi kiri <header>/<nav>
     * (menyingkirkan tombol CTA kanan seperti `BOOKING KAMAR →`, menu <ul>, dan tombol hamburger).
     */
    private function extractHeaderBrandBlock(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $headerInner = '';
        if (preg_match('/<nav\b[^>]*>([\s\S]*?)<\/nav>/i', $html, $nm)) {
            $headerInner = $nm[1];
        } elseif (preg_match('/<header\b[^>]*>([\s\S]*?)<\/header>/i', $html, $hm)) {
            $headerInner = $hm[1];
        } else {
            return '';
        }

        // Buang elemen tombol dan daftar menu navigasi agar tidak pernah salah mengambil ikon CTA/panah
        $cleaned = preg_replace('/<button\b[^>]*>[\s\S]*?<\/button>/i', '', $headerInner) ?? $headerInner;
        $cleaned = preg_replace('/<ul\b[^>]*>[\s\S]*?<\/ul>/i', '', $cleaned) ?? $cleaned;

        // Ambil anchor <a> pertama yang bukan tombol CTA (biasanya <a href="/">[Logo] Nama Brand</a>)
        if (preg_match_all('/<a\b[^>]*>[\s\S]*?<\/a>/i', $cleaned, $anchors)) {
            foreach ($anchors[0] as $aTag) {
                $plainText = strtolower(trim(strip_tags($aTag)));
                if (preg_match('/\b(booking|pesan|order|daftar|login|masuk|hubungi|kontak|mulai|coba|whatsapp|beli|promo|harga|faq|testimoni|fasilitas|kamar)\b/i', $plainText)) {
                    continue;
                }
                return $aTag;
            }
        }

        // Fallback: ambil potongan awal navbar sebelum tautan menu pertama
        return substr($cleaned, 0, 900);
    }

    /**
     * Mendeteksi kotak logo huruf/monogram di blok brand kiri navbar (contoh: `[ K ] KOS KOSAN`).
     *
     * @param  array<string, string>  $cssVarsMap
     * @return ?array{text: string, bg_color: array{0: int, 1: int, 2: int}, fg_color: array{0: int, 1: int, 2: int}, border_color: ?array{0: int, 1: int, 2: int}}
     */
    private function extractHeaderBrandMonogram(string $brandBlock, array $cssVarsMap): ?array
    {
        if (trim($brandBlock) === '') {
            return null;
        }

        // Cari kotak huruf/inisial 1-2 karakter di dalam blok brand (misal `<div class="w-9 h-9 border...">K</div>`)
        if (!preg_match('/<(div|span)\b([^>]*)>\s*([A-Za-z0-9]{1,2})\s*<\/\1>/i', $brandBlock, $m)) {
            return null;
        }

        $attrs = (string) $m[2];
        $letter = strtoupper(trim((string) $m[3]));
        if ($letter === '') {
            return null;
        }

        // Tentukan warna latar kotak logo asli (termasuk putih bersih `bg-white` atau kotak berborder tanpa bg gelap)
        $bgColor = null;
        if (preg_match('/\bbg-white\b/i', $attrs)) {
            $bgColor = [255, 255, 255];
        } else {
            $bgColor = $this->extractColorFromSnippet($attrs, $cssVarsMap);
        }

        $hasBorder = (bool) preg_match('/\bborder\b/i', $attrs);
        if ($bgColor === null) {
            // Jika kotak punya border tanpa bg eksplisit (seperti kotak [ K ] pada tema terang), gunakan putih bersih
            $bgColor = $hasBorder ? [255, 255, 255] : [15, 23, 42];
        }

        $fgColor = $this->extractTextOrStrokeColor($attrs, $cssVarsMap);
        if ($fgColor === null) {
            $fgColor = $this->isColorLight($bgColor) ? [15, 23, 42] : [255, 255, 255];
        }

        $borderColor = null;
        if ($hasBorder) {
            if (preg_match('/border-\[(#[0-9a-fA-F]{3,6})\]/i', $attrs, $bm)) {
                $borderColor = $this->parseHexColor($bm[1]);
            } elseif (preg_match('/border-black\b/i', $attrs)) {
                $borderColor = [15, 23, 42];
            } else {
                $borderColor = $this->isColorLight($bgColor) ? [203, 213, 225] : [71, 85, 105];
            }
        }

        return [
            'text' => $letter,
            'bg_color' => $bgColor,
            'fg_color' => $fgColor,
            'border_color' => $borderColor,
        ];
    }

    /**
     * Mengekstrak ikon <svg> logo brand asli HANYA di dalam blok brand kiri navbar
     * (menolak ikon panah/chevron/menu/tombol CTA).
     *
     * @param  array<string, string>  $cssVarsMap
     * @return ?array{svg: string, bg_color: ?array{0: int, 1: int, 2: int}, fg_color: ?array{0: int, 1: int, 2: int}}
     */
    private function extractHeaderBrandSvg(string $brandBlock, array $cssVarsMap): ?array
    {
        if (trim($brandBlock) === '') {
            return null;
        }

        if (!preg_match('/(<(?:a|div|span)\b[^>]*>[^<]{0,200})?(<svg\b[^>]*>[\s\S]*?<\/svg>)/i', $brandBlock, $svgMatch)) {
            return null;
        }

        $wrapperTag = (string) ($svgMatch[1] ?? '');
        $svgMarkup = (string) ($svgMatch[2] ?? '');
        if (trim($svgMarkup) === '') {
            return null;
        }

        if ($this->isNonLogoUiSvg($svgMarkup, $wrapperTag)) {
            return null;
        }

        $bgColor = $this->extractColorFromSnippet($wrapperTag, $cssVarsMap);
        $fgColor = $this->extractTextOrStrokeColor($wrapperTag . ' ' . $svgMarkup, $cssVarsMap);

        return [
            'svg' => $svgMarkup,
            'bg_color' => $bgColor,
            'fg_color' => $fgColor,
        ];
    }

    /**
     * Mendeteksi ikon UI generik (panah kanan/kiri, chevron, hamburger menu, close, search, check)
     * agar tidak pernah salah dijadikan logo aplikasi APK.
     */
    private function isNonLogoUiSvg(string $svgMarkup, string $wrapperTag = ''): bool
    {
        $combined = strtolower($wrapperTag . ' ' . $svgMarkup);

        if (
            preg_match('/\b(arrow|chevron|caret|menu|hamburger|bars|close|x-mark|search|magnify|phone|whatsapp|mail|clock|check)\b/i', $combined)
            && !preg_match('/\b(logo|brand|emblem)\b/i', $wrapperTag)
        ) {
            return true;
        }

        // Pola path standar Lucide/Heroicons untuk arrow-right (`M5 12h14` + `m12 5 7 7-7 7`), chevron, & hamburger menu
        $normalized = preg_replace('/\s+/', ' ', $svgMarkup) ?? $svgMarkup;
        $arrowPatterns = [
            '/M\s*5[\s,]+12\s*[Hh]\s*14/i',
            '/m\s*12[\s,]+5\s+7[\s,]+7[\s,]+-7[\s,]+7/i',
            '/M\s*14[\s,]+5\s*[Ll]\s*21[\s,]+12/i',
            '/M\s*13[\s,]+7\s*[Ll]\s*18[\s,]+12/i',
            '/M\s*17[\s,]+8\s*[Ll]\s*21[\s,]+12/i',
            '/M\s*9[\s,]+5\s*[Ll]\s*16[\s,]+12/i',
            '/M\s*4[\s,]+6\s*[Hh]\s*16.*M\s*4[\s,]+12\s*[Hh]\s*16/i',
            '/M\s*3[\s,]+12\s*[Hh]\s*18.*M\s*3[\s,]+6\s*[Hh]\s*18/i',
            '/points\s*=\s*["\']\s*12\s+5\s+19\s+12\s+12\s+19\s*["\']/i',
            '/points\s*=\s*["\']\s*9\s+18\s+15\s+12\s+9\s+6\s*["\']/i',
        ];
        foreach ($arrowPatterns as $pat) {
            if (preg_match($pat, $normalized)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Merender SVG menjadi kanvas master 512x512 HD (Imagick bila ada, atau Pure-PHP SVG-to-GD 4x supersampled).
     *
     * @param  array{0: int, 1: int, 2: int}  $bgColor
     * @param  ?array{0: int, 1: int, 2: int}  $defaultFgColor
     * @return \GdImage|false|null
     */
    private function renderSvgToCanvas(string $svgMarkup, array $bgColor, ?array $defaultFgColor)
    {
        if (trim($svgMarkup) === '' || !str_contains(strtolower($svgMarkup), '<svg')) {
            return null;
        }

        $size = 512;

        // Jalur A: Jika Imagick tersedia di server, rasterisasi penuh SVG langsung ke PNG
        if (extension_loaded('imagick') && class_exists('\Imagick')) {
            try {
                $im = new \Imagick();
                $im->setBackgroundColor(new \ImagickPixel('transparent'));
                $im->readImageBlob($svgMarkup);
                $im->setImageFormat('png32');
                $im->resizeImage(360, 360, \Imagick::FILTER_LANCZOS, 1, true);
                $pngBlob = $im->getImageBlob();
                $im->clear();
                $im->destroy();

                $gdSvg = @imagecreatefromstring($pngBlob);
                if ($gdSvg !== false) {
                    $canvas = $this->composeRasterLogoCanvas($gdSvg, $bgColor);
                    imagedestroy($gdSvg);
                    return $canvas;
                }
            } catch (\Throwable $e) {
                // Lanjut ke Pure-PHP SVG-to-GD renderer di bawah
            }
        }

        // Jalur B: Pure-PHP SVG-to-GD Renderer (4x supersampling 1024->512 untuk tepi anti-aliased tajam)
        $vbX = 0.0;
        $vbY = 0.0;
        $vbW = 24.0;
        $vbH = 24.0;
        if (preg_match('/viewBox\s*=\s*["\']\s*([-\d.]+)[\s,]+([-\d.]+)[\s,]+([-\d.]+)[\s,]+([-\d.]+)\s*["\']/i', $svgMarkup, $vb)) {
            $vbX = (float) $vb[1];
            $vbY = (float) $vb[2];
            $vbW = max(1.0, (float) $vb[3]);
            $vbH = max(1.0, (float) $vb[4]);
        }

        $rootStrokeWidth = 2.0;
        if (preg_match('/<svg\b[^>]*stroke-width\s*=\s*["\']([\d.]+)["\']/i', $svgMarkup, $swm)) {
            $rootStrokeWidth = max(0.5, (float) $swm[1]);
        }
        $rootFillNone = (bool) preg_match('/<svg\b[^>]*fill\s*=\s*["\']none["\']/i', $svgMarkup);

        $fgColor = $defaultFgColor ?? ($this->isColorLight($bgColor) ? [15, 23, 42] : [255, 255, 255]);

        $workSize = 1024;
        $work = imagecreatetruecolor($workSize, $workSize);
        imagealphablending($work, true);
        imagesavealpha($work, true);

        // Latar warna brand asli + highlight halus di bagian atas
        $this->fillBrandBackground($work, $bgColor);

        $pad = $workSize * 0.20;
        $inner = $workSize - ($pad * 2);
        $scale = min($inner / $vbW, $inner / $vbH);
        $offsetX = ($workSize - ($vbW * $scale)) / 2.0 - ($vbX * $scale);
        $offsetY = ($workSize - ($vbH * $scale)) / 2.0 - ($vbY * $scale);

        $mapX = static fn (float $x): float => $offsetX + ($x * $scale);
        $mapY = static fn (float $y): float => $offsetY + ($y * $scale);
        $strokePx = max(6.0, $rootStrokeWidth * $scale);

        $drawnCount = 0;

        // Parse semua elemen grafis dasar SVG secara berurutan
        if (preg_match_all('/<(rect|circle|ellipse|line|polygon|polyline|path)\b([^>]*?)\/?>/i', $svgMarkup, $elems, PREG_SET_ORDER)) {
            foreach ($elems as $el) {
                $tag = strtolower($el[1]);
                $attrs = $this->parseXmlAttributes($el[2]);

                $elFill = $attrs['fill'] ?? ($rootFillNone ? 'none' : 'currentColor');
                $elStroke = $attrs['stroke'] ?? ($rootFillNone ? 'currentColor' : 'none');
                $elSw = isset($attrs['stroke-width']) ? max(0.5, (float) $attrs['stroke-width']) * $scale : $strokePx;

                $fillRgb = $this->resolveSvgPaintColor($elFill, $fgColor);
                $strokeRgb = $this->resolveSvgPaintColor($elStroke, $fgColor);

                // Jika kedua fill & stroke none, lewati
                if ($fillRgb === null && $strokeRgb === null) {
                    continue;
                }

                $fillCol = $fillRgb ? imagecolorallocate($work, $fillRgb[0], $fillRgb[1], $fillRgb[2]) : null;
                $strokeCol = $strokeRgb ? imagecolorallocate($work, $strokeRgb[0], $strokeRgb[1], $strokeRgb[2]) : null;

                if ($tag === 'circle') {
                    $cx = $mapX((float) ($attrs['cx'] ?? 0));
                    $cy = $mapY((float) ($attrs['cy'] ?? 0));
                    $r = (float) ($attrs['r'] ?? 0) * $scale;
                    if ($r > 0) {
                        if ($fillCol !== null) {
                            imagefilledellipse($work, (int) round($cx), (int) round($cy), (int) round($r * 2), (int) round($r * 2), $fillCol);
                        }
                        if ($strokeCol !== null) {
                            $this->drawThickCircleStroke($work, $cx, $cy, $r, $elSw, $strokeCol);
                        }
                        $drawnCount++;
                    }
                } elseif ($tag === 'ellipse') {
                    $cx = $mapX((float) ($attrs['cx'] ?? 0));
                    $cy = $mapY((float) ($attrs['cy'] ?? 0));
                    $rx = (float) ($attrs['rx'] ?? 0) * $scale;
                    $ry = (float) ($attrs['ry'] ?? 0) * $scale;
                    if ($rx > 0 && $ry > 0) {
                        if ($fillCol !== null) {
                            imagefilledellipse($work, (int) round($cx), (int) round($cy), (int) round($rx * 2), (int) round($ry * 2), $fillCol);
                        }
                        if ($strokeCol !== null) {
                            $this->drawThickEllipseStroke($work, $cx, $cy, $rx, $ry, $elSw, $strokeCol);
                        }
                        $drawnCount++;
                    }
                } elseif ($tag === 'rect') {
                    $rx1 = $mapX((float) ($attrs['x'] ?? 0));
                    $ry1 = $mapY((float) ($attrs['y'] ?? 0));
                    $rw = (float) ($attrs['width'] ?? 0) * $scale;
                    $rh = (float) ($attrs['height'] ?? 0) * $scale;
                    $rx2 = $rx1 + $rw;
                    $ry2 = $ry1 + $rh;
                    if ($rw > 0 && $rh > 0) {
                        $cr = isset($attrs['rx']) ? (float) $attrs['rx'] * $scale : (isset($attrs['ry']) ? (float) $attrs['ry'] * $scale : 0.0);
                        $cr = min($cr, $rw / 2.0, $rh / 2.0);
                        if ($fillCol !== null) {
                            $this->drawRoundedRectFilled($work, $rx1, $ry1, $rx2, $ry2, $cr, $fillCol);
                        }
                        if ($strokeCol !== null) {
                            $pts = $this->roundedRectOutlinePoints($rx1, $ry1, $rx2, $ry2, $cr);
                            $this->drawThickPolyline($work, $pts, true, $elSw, $strokeCol);
                        }
                        $drawnCount++;
                    }
                } elseif ($tag === 'line') {
                    $x1 = $mapX((float) ($attrs['x1'] ?? 0));
                    $y1 = $mapY((float) ($attrs['y1'] ?? 0));
                    $x2 = $mapX((float) ($attrs['x2'] ?? 0));
                    $y2 = $mapY((float) ($attrs['y2'] ?? 0));
                    if ($strokeCol !== null) {
                        $this->drawThickSegment($work, $x1, $y1, $x2, $y2, $elSw, $strokeCol);
                        $drawnCount++;
                    }
                } elseif ($tag === 'polygon' || $tag === 'polyline') {
                    $pts = $this->parseSvgPoints($attrs['points'] ?? '', $mapX, $mapY);
                    if (count($pts) >= 2) {
                        $closed = ($tag === 'polygon');
                        if ($fillCol !== null && count($pts) >= 3) {
                            $this->fillPolygonPoints($work, $pts, $fillCol);
                        }
                        if ($strokeCol !== null) {
                            $this->drawThickPolyline($work, $pts, $closed, $elSw, $strokeCol);
                        }
                        $drawnCount++;
                    }
                } elseif ($tag === 'path' && !empty($attrs['d'])) {
                    $subpaths = $this->parseSvgPathToSubpaths($attrs['d'], $mapX, $mapY);
                    foreach ($subpaths as $sp) {
                        if (count($sp['points']) < 2) {
                            continue;
                        }
                        if ($fillCol !== null && count($sp['points']) >= 3) {
                            $this->fillPolygonPoints($work, $sp['points'], $fillCol);
                        }
                        if ($strokeCol !== null) {
                            $this->drawThickPolyline($work, $sp['points'], $sp['closed'], $elSw, $strokeCol);
                        }
                        $drawnCount++;
                    }
                }
            }
        }

        if ($drawnCount === 0) {
            imagedestroy($work);
            return null;
        }

        // Downsample 1024x1024 -> 512x512 untuk anti-aliasing halus
        $master = imagecreatetruecolor($size, $size);
        imagealphablending($master, true);
        imagesavealpha($master, true);
        imagecopyresampled($master, $work, 0, 0, 0, 0, $size, $size, $workSize, $workSize);
        imagedestroy($work);

        return $master;
    }

    /**
     * Merender monogram brand beresolusi tinggi (512x512) dengan huruf besar proporsional (55% tinggi ikon).
     * Mendukung warna latar/teks/border eksak dari kotak logo navbar (seperti `[ K ]` pada `KOS KOSAN`).
     *
     * @param  array{0: int, 1: int, 2: int}  $brandColor
     * @param  ?array{0: int, 1: int, 2: int}  $explicitFgColor
     * @param  ?array{0: int, 1: int, 2: int}  $borderColor
     * @return \GdImage
     */
    private function renderHighResMonogramCanvas(
        string $appName,
        array $brandColor,
        ?array $explicitFgColor = null,
        ?array $borderColor = null,
        bool $useLiteralText = false
    ) {
        $size = 512;
        $workSize = 1024;
        $work = imagecreatetruecolor($workSize, $workSize);
        imagealphablending($work, true);
        imagesavealpha($work, true);

        if ($this->isColorLight($brandColor) && $brandColor[0] >= 245 && $brandColor[1] >= 245 && $brandColor[2] >= 245) {
            $solidWhite = imagecolorallocate($work, 255, 255, 255);
            imagefilledrectangle($work, 0, 0, $workSize - 1, $workSize - 1, $solidWhite);
        } else {
            $this->fillBrandBackground($work, $brandColor);
        }

        // Jika kotak logo asli di navbar memiliki border tegas, gambar bingkai dalam rapi
        if ($borderColor !== null) {
            $bCol = imagecolorallocate($work, $borderColor[0], $borderColor[1], $borderColor[2]);
            $inset = 54.0;
            $pts = $this->roundedRectOutlinePoints($inset, $inset, $workSize - $inset, $workSize - $inset, 140.0);
            $this->drawThickPolyline($work, $pts, true, 24.0, $bCol);
        }

        $fgRgb = $explicitFgColor ?? ($this->isColorLight($brandColor) ? [15, 23, 42] : [255, 255, 255]);
        $fg = imagecolorallocate($work, $fgRgb[0], $fgRgb[1], $fgRgb[2]);

        if ($useLiteralText) {
            $monogram = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $appName) ?: 'A', 0, 2));
        } else {
            // Ambil 1-2 huruf inisial yang bermakna dari nama aplikasi
            $words = preg_split('/[\s\-_]+/', trim($appName)) ?: [];
            $words = array_values(array_filter(array_map(
                static fn ($w) => preg_replace('/[^a-zA-Z0-9]/', '', $w),
                $words
            )));

            if (count($words) >= 2) {
                $monogram = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
            } elseif (count($words) === 1) {
                $monogram = strtoupper(substr($words[0], 0, 1));
            } else {
                $monogram = 'A';
            }
        }

        $ttfFont = $this->findBoldTtfFont();
        if ($ttfFont !== null && function_exists('imagettftext')) {
            $fontSize = strlen($monogram) === 1 ? 460 : 350;
            $bbox = @imagettfbbox($fontSize, 0, $ttfFont, $monogram);
            if ($bbox !== false) {
                $textW = abs($bbox[4] - $bbox[0]);
                $textH = abs($bbox[5] - $bbox[1]);
                $x = (int) round(($workSize - $textW) / 2 - $bbox[0]);
                $y = (int) round(($workSize + $textH) / 2 - $bbox[1] - ($textH * 0.04));
                @imagettftext($work, $fontSize, 0, $x, $y, $fg, $ttfFont, $monogram);
            }
        } else {
            // Fallback vektor geometris murni (ketebalan 56px di kanvas 1024px) bila tidak ada TTF di server
            $this->drawVectorMonogramFallback($work, $monogram, $fg);
        }

        $master = imagecreatetruecolor($size, $size);
        imagealphablending($master, true);
        imagesavealpha($master, true);
        imagecopyresampled($master, $work, 0, 0, 0, 0, $size, $size, $workSize, $workSize);
        imagedestroy($work);

        return $master;
    }

    /**
     * Mengisi latar ikon dengan warna brand asli dan gradasi lembut agar tampil premium di layar HP.
     *
     * @param  \GdImage  $canvas
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function fillBrandBackground($canvas, array $rgb): void
    {
        $w = imagesx($canvas);
        $h = imagesy($canvas);

        $topRgb = [
            min(255, $rgb[0] + 18),
            min(255, $rgb[1] + 18),
            min(255, $rgb[2] + 18),
        ];
        $botRgb = [
            max(0, $rgb[0] - 20),
            max(0, $rgb[1] - 20),
            max(0, $rgb[2] - 20),
        ];

        for ($y = 0; $y < $h; $y++) {
            $t = $y / max(1, $h - 1);
            $r = (int) round($topRgb[0] + ($botRgb[0] - $topRgb[0]) * $t);
            $g = (int) round($topRgb[1] + ($botRgb[1] - $topRgb[1]) * $t);
            $b = (int) round($topRgb[2] + ($botRgb[2] - $topRgb[2]) * $t);
            $col = imagecolorallocate($canvas, $r, $g, $b);
            imageline($canvas, 0, $y, $w - 1, $y, $col);
        }
    }

    /**
     * Mendeteksi warna brand dominan website dari design-theme.css, header HTML, dan palet Tailwind.
     *
     * @param  array<string, string>  $cssVarsMap
     * @return array{0: int, 1: int, 2: int}
     */
    private function detectBrandColor(string $html, array $cssVarsMap): array
    {
        // 1. Cek variabel warna brand/primary/accent dari public/design-theme.css
        foreach ($cssVarsMap as $name => $val) {
            if (preg_match('/(?:primary|brand|accent|electric|ember|lime|coral|blue|emerald)/i', $name)) {
                $rgb = $this->parseHexColor($val);
                if ($rgb !== null && !$this->isNearWhiteOrGray($rgb)) {
                    return $rgb;
                }
            }
        }

        // 2. Cek warna dari <header>/<nav> website
        if (preg_match('/<(?:header|nav)\b[^>]*>([\s\S]*?)<\/(?:header|nav)>/i', $html, $hm)) {
            $fromHeader = $this->extractColorFromSnippet($hm[0], $cssVarsMap);
            if ($fromHeader !== null && !$this->isNearWhiteOrGray($fromHeader)) {
                return $fromHeader;
            }
        }

        // 3. Cek warna hex non-netral pertama di HTML/CSS
        $fromHtml = $this->extractColorFromSnippet(substr($html, 0, 12000), $cssVarsMap);
        if ($fromHtml !== null && !$this->isNearWhiteOrGray($fromHtml)) {
            return $fromHtml;
        }

        return [15, 23, 42]; // Slate 900 elegan (bukan biru generik)
    }

    /**
     * @param  array<string, string>  $cssVarsMap
     * @return ?array{0: int, 1: int, 2: int}
     */
    private function extractColorFromSnippet(string $snippet, array $cssVarsMap): ?array
    {
        if (preg_match('/var\(\s*(--[a-zA-Z0-9_-]+)/', $snippet, $vm) && isset($cssVarsMap[$vm[1]])) {
            $rgb = $this->parseHexColor($cssVarsMap[$vm[1]]);
            if ($rgb !== null) {
                return $rgb;
            }
        }

        if (preg_match('/(?:bg-\[|from-\[|background(?:-color)?\s*:\s*)(#[0-9a-fA-F]{3,6})/i', $snippet, $hm)) {
            $rgb = $this->parseHexColor($hm[1]);
            if ($rgb !== null) {
                return $rgb;
            }
        }

        $tailwindMap = [
            'bg-emerald-' => [16, 185, 129], 'from-emerald-' => [16, 185, 129],
            'bg-teal-' => [20, 184, 166], 'bg-green-' => [22, 163, 74],
            'bg-indigo-' => [79, 70, 229], 'from-indigo-' => [79, 70, 229],
            'bg-violet-' => [124, 58, 237], 'bg-purple-' => [147, 51, 234],
            'bg-orange-' => [249, 115, 22], 'from-orange-' => [249, 115, 22],
            'bg-amber-' => [245, 158, 11], 'bg-rose-' => [225, 29, 72],
            'bg-red-' => [220, 38, 38], 'bg-pink-' => [219, 39, 119],
            'bg-cyan-' => [6, 182, 212], 'bg-sky-' => [14, 165, 233],
            'bg-blue-' => [37, 99, 235], 'bg-black' => [17, 17, 17],
            'bg-slate-9' => [15, 23, 42], 'bg-zinc-9' => [24, 24, 27],
            'bg-neutral-9' => [23, 23, 23], 'bg-stone-9' => [28, 25, 23],
        ];
        foreach ($tailwindMap as $prefix => $rgb) {
            if (stripos($snippet, $prefix) !== false) {
                return $rgb;
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $cssVarsMap
     * @return ?array{0: int, 1: int, 2: int}
     */
    private function extractTextOrStrokeColor(string $snippet, array $cssVarsMap): ?array
    {
        if (preg_match('/text-white\b/i', $snippet)) {
            return [255, 255, 255];
        }
        if (preg_match('/text-black\b/i', $snippet)) {
            return [0, 0, 0];
        }
        if (preg_match('/text-\[(#[0-9a-fA-F]{3,6})\]/i', $snippet, $m)) {
            return $this->parseHexColor($m[1]);
        }
        if (preg_match('/(?:stroke|fill)\s*=\s*["\'](#[0-9a-fA-F]{3,6})["\']/i', $snippet, $m)) {
            return $this->parseHexColor($m[1]);
        }
        if (preg_match('/text-\[var\(\s*(--[a-zA-Z0-9_-]+)/i', $snippet, $vm) && isset($cssVarsMap[$vm[1]])) {
            return $this->parseHexColor($cssVarsMap[$vm[1]]);
        }
        return null;
    }

    /**
     * @return ?array{0: int, 1: int, 2: int}
     */
    private function parseHexColor(string $val): ?array
    {
        if (!preg_match('/#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b/', $val, $m)) {
            return null;
        }
        $hex = $m[1];
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function isColorLight(array $rgb): bool
    {
        return (0.299 * $rgb[0] + 0.587 * $rgb[1] + 0.114 * $rgb[2]) > 175;
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function isNearWhiteOrGray(array $rgb): bool
    {
        $max = max($rgb[0], $rgb[1], $rgb[2]);
        $min = min($rgb[0], $rgb[1], $rgb[2]);
        return $min > 230 || ($max - $min < 12 && $min > 180);
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $defaultFg
     * @return ?array{0: int, 1: int, 2: int}
     */
    private function resolveSvgPaintColor(string $paint, array $defaultFg): ?array
    {
        $clean = strtolower(trim($paint));
        if ($clean === '' || $clean === 'none' || $clean === 'transparent') {
            return null;
        }
        if ($clean === 'currentcolor') {
            return $defaultFg;
        }
        if ($clean === 'white') {
            return [255, 255, 255];
        }
        if ($clean === 'black') {
            return [0, 0, 0];
        }
        return $this->parseHexColor($clean) ?? $defaultFg;
    }

    /**
     * @return array<string, string>
     */
    private function parseXmlAttributes(string $attrString): array
    {
        $attrs = [];
        if (preg_match_all('/([a-zA-Z0-9_:-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/', $attrString, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $attrs[strtolower($m[1])] = $m[2] !== '' ? $m[2] : ($m[3] ?? '');
            }
        }
        return $attrs;
    }

    /**
     * @param  callable(float): float  $mapX
     * @param  callable(float): float  $mapY
     * @return array<int, array{0: float, 1: float}>
     */
    private function parseSvgPoints(string $pointsStr, callable $mapX, callable $mapY): array
    {
        if (!preg_match_all('/-?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?/i', $pointsStr, $nums)) {
            return [];
        }
        $vals = array_map('floatval', $nums[0]);
        $pts = [];
        for ($i = 0; $i + 1 < count($vals); $i += 2) {
            $pts[] = [$mapX($vals[$i]), $mapY($vals[$i + 1])];
        }
        return $pts;
    }

    /**
     * Parser perintah SVG `<path d="...">` lengkap (M, L, H, V, C, S, Q, T, A, Z absolut & relatif).
     *
     * @param  callable(float): float  $mapX
     * @param  callable(float): float  $mapY
     * @return array<int, array{points: array<int, array{0: float, 1: float}>, closed: bool}>
     */
    private function parseSvgPathToSubpaths(string $d, callable $mapX, callable $mapY): array
    {
        if (!preg_match_all('/[MmLlHhVvCcSsQqTtAaZz]|-?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?/i', $d, $tokensMatch)) {
            return [];
        }

        $tokens = $tokensMatch[0];
        $count = count($tokens);
        $i = 0;

        $subpaths = [];
        $currentPts = [];
        $curX = 0.0;
        $curY = 0.0;
        $startX = 0.0;
        $startY = 0.0;
        $lastCtrlX = 0.0;
        $lastCtrlY = 0.0;
        $lastCmd = '';
        $cmd = '';

        $flush = static function (bool $closed) use (&$subpaths, &$currentPts): void {
            if (!empty($currentPts)) {
                $subpaths[] = ['points' => $currentPts, 'closed' => $closed];
                $currentPts = [];
            }
        };

        $isNum = static fn (int $idx): bool => $idx < $count && !preg_match('/^[A-Za-z]$/', $tokens[$idx]);
        $nextNum = static function () use (&$i, $tokens): float {
            return (float) $tokens[$i++];
        };

        while ($i < $count) {
            if (preg_match('/^[A-Za-z]$/', $tokens[$i])) {
                $cmd = $tokens[$i++];
            } elseif ($cmd === '') {
                break;
            }

            if ($cmd === 'Z' || $cmd === 'z') {
                $curX = $startX;
                $curY = $startY;
                $flush(true);
                $lastCmd = $cmd;
                continue;
            }

            if ($cmd === 'M' || $cmd === 'm') {
                $flush(false);
                $isRel = ($cmd === 'm');
                $first = true;
                while ($isNum($i) && $isNum($i + 1)) {
                    $x = $nextNum();
                    $y = $nextNum();
                    if ($isRel) {
                        $x += $curX;
                        $y += $curY;
                    }
                    $curX = $x;
                    $curY = $y;
                    if ($first) {
                        $startX = $curX;
                        $startY = $curY;
                        $first = false;
                        $cmd = $isRel ? 'l' : 'L';
                    }
                    $currentPts[] = [$mapX($curX), $mapY($curY)];
                }
                $lastCmd = 'M';
            } elseif ($cmd === 'L' || $cmd === 'l') {
                $isRel = ($cmd === 'l');
                while ($isNum($i) && $isNum($i + 1)) {
                    $x = $nextNum();
                    $y = $nextNum();
                    if ($isRel) {
                        $x += $curX;
                        $y += $curY;
                    }
                    $curX = $x;
                    $curY = $y;
                    $currentPts[] = [$mapX($curX), $mapY($curY)];
                }
                $lastCmd = 'L';
            } elseif ($cmd === 'H' || $cmd === 'h') {
                $isRel = ($cmd === 'h');
                while ($isNum($i)) {
                    $x = $nextNum();
                    $curX = $isRel ? ($curX + $x) : $x;
                    $currentPts[] = [$mapX($curX), $mapY($curY)];
                }
                $lastCmd = 'H';
            } elseif ($cmd === 'V' || $cmd === 'v') {
                $isRel = ($cmd === 'v');
                while ($isNum($i)) {
                    $y = $nextNum();
                    $curY = $isRel ? ($curY + $y) : $y;
                    $currentPts[] = [$mapX($curX), $mapY($curY)];
                }
                $lastCmd = 'V';
            } elseif ($cmd === 'C' || $cmd === 'c') {
                $isRel = ($cmd === 'c');
                while ($isNum($i + 5)) {
                    $x1 = $nextNum() + ($isRel ? $curX : 0);
                    $y1 = $nextNum() + ($isRel ? $curY : 0);
                    $x2 = $nextNum() + ($isRel ? $curX : 0);
                    $y2 = $nextNum() + ($isRel ? $curY : 0);
                    $x = $nextNum() + ($isRel ? $curX : 0);
                    $y = $nextNum() + ($isRel ? $curY : 0);

                    for ($step = 1; $step <= 10; $step++) {
                        $t = $step / 10.0;
                        $mt = 1.0 - $t;
                        $px = $mt * $mt * $mt * $curX + 3 * $mt * $mt * $t * $x1 + 3 * $mt * $t * $t * $x2 + $t * $t * $t * $x;
                        $py = $mt * $mt * $mt * $curY + 3 * $mt * $mt * $t * $y1 + 3 * $mt * $t * $t * $y2 + $t * $t * $t * $y;
                        $currentPts[] = [$mapX($px), $mapY($py)];
                    }
                    $lastCtrlX = $x2;
                    $lastCtrlY = $y2;
                    $curX = $x;
                    $curY = $y;
                }
                $lastCmd = 'C';
            } elseif ($cmd === 'S' || $cmd === 's') {
                $isRel = ($cmd === 's');
                while ($isNum($i + 3)) {
                    $x1 = in_array($lastCmd, ['C', 'S'], true) ? (2 * $curX - $lastCtrlX) : $curX;
                    $y1 = in_array($lastCmd, ['C', 'S'], true) ? (2 * $curY - $lastCtrlY) : $curY;
                    $x2 = $nextNum() + ($isRel ? $curX : 0);
                    $y2 = $nextNum() + ($isRel ? $curY : 0);
                    $x = $nextNum() + ($isRel ? $curX : 0);
                    $y = $nextNum() + ($isRel ? $curY : 0);

                    for ($step = 1; $step <= 10; $step++) {
                        $t = $step / 10.0;
                        $mt = 1.0 - $t;
                        $px = $mt * $mt * $mt * $curX + 3 * $mt * $mt * $t * $x1 + 3 * $mt * $t * $t * $x2 + $t * $t * $t * $x;
                        $py = $mt * $mt * $mt * $curY + 3 * $mt * $mt * $t * $y1 + 3 * $mt * $t * $t * $y2 + $t * $t * $t * $y;
                        $currentPts[] = [$mapX($px), $mapY($py)];
                    }
                    $lastCtrlX = $x2;
                    $lastCtrlY = $y2;
                    $curX = $x;
                    $curY = $y;
                    $lastCmd = 'S';
                }
            } elseif ($cmd === 'Q' || $cmd === 'q') {
                $isRel = ($cmd === 'q');
                while ($isNum($i + 3)) {
                    $x1 = $nextNum() + ($isRel ? $curX : 0);
                    $y1 = $nextNum() + ($isRel ? $curY : 0);
                    $x = $nextNum() + ($isRel ? $curX : 0);
                    $y = $nextNum() + ($isRel ? $curY : 0);

                    for ($step = 1; $step <= 8; $step++) {
                        $t = $step / 8.0;
                        $mt = 1.0 - $t;
                        $px = $mt * $mt * $curX + 2 * $mt * $t * $x1 + $t * $t * $x;
                        $py = $mt * $mt * $curY + 2 * $mt * $t * $y1 + $t * $t * $y;
                        $currentPts[] = [$mapX($px), $mapY($py)];
                    }
                    $lastCtrlX = $x1;
                    $lastCtrlY = $y1;
                    $curX = $x;
                    $curY = $y;
                }
                $lastCmd = 'Q';
            } elseif ($cmd === 'T' || $cmd === 't') {
                $isRel = ($cmd === 't');
                while ($isNum($i + 1)) {
                    $x1 = in_array($lastCmd, ['Q', 'T'], true) ? (2 * $curX - $lastCtrlX) : $curX;
                    $y1 = in_array($lastCmd, ['Q', 'T'], true) ? (2 * $curY - $lastCtrlY) : $curY;
                    $x = $nextNum() + ($isRel ? $curX : 0);
                    $y = $nextNum() + ($isRel ? $curY : 0);

                    for ($step = 1; $step <= 8; $step++) {
                        $t = $step / 8.0;
                        $mt = 1.0 - $t;
                        $px = $mt * $mt * $curX + 2 * $mt * $t * $x1 + $t * $t * $x;
                        $py = $mt * $mt * $curY + 2 * $mt * $t * $y1 + $t * $t * $y;
                        $currentPts[] = [$mapX($px), $mapY($py)];
                    }
                    $lastCtrlX = $x1;
                    $lastCtrlY = $y1;
                    $curX = $x;
                    $curY = $y;
                    $lastCmd = 'T';
                }
            } elseif ($cmd === 'A' || $cmd === 'a') {
                $isRel = ($cmd === 'a');
                while ($isNum($i + 6)) {
                    $rx = abs($nextNum());
                    $ry = abs($nextNum());
                    $rot = $nextNum();
                    $largeArc = (int) $nextNum();
                    $sweep = (int) $nextNum();
                    $x = $nextNum() + ($isRel ? $curX : 0);
                    $y = $nextNum() + ($isRel ? $curY : 0);

                    $arcPts = $this->sampleSvgArc($curX, $curY, $rx, $ry, $rot, $largeArc, $sweep, $x, $y);
                    foreach ($arcPts as $ap) {
                        $currentPts[] = [$mapX($ap[0]), $mapY($ap[1])];
                    }
                    $curX = $x;
                    $curY = $y;
                }
                $lastCmd = 'A';
            } else {
                $i++;
            }
        }

        $flush(false);
        return $subpaths;
    }

    /**
     * Sampling kurva elips SVG Arc (`A` / `a`) menjadi rangkaian titik halus.
     *
     * @return array<int, array{0: float, 1: float}>
     */
    private function sampleSvgArc(float $x1, float $y1, float $rx, float $ry, float $phiDeg, int $fA, int $fS, float $x2, float $y2): array
    {
        if ($rx < 1e-6 || $ry < 1e-6 || (abs($x1 - $x2) < 1e-6 && abs($y1 - $y2) < 1e-6)) {
            return [[$x2, $y2]];
        }

        $phi = deg2rad($phiDeg);
        $cosPhi = cos($phi);
        $sinPhi = sin($phi);

        $dx2 = ($x1 - $x2) / 2.0;
        $dy2 = ($y1 - $y2) / 2.0;
        $x1p = $cosPhi * $dx2 + $sinPhi * $dy2;
        $y1p = -$sinPhi * $dx2 + $cosPhi * $dy2;

        $lambda = ($x1p * $x1p) / ($rx * $rx) + ($y1p * $y1p) / ($ry * $ry);
        if ($lambda > 1.0) {
            $sqrtL = sqrt($lambda);
            $rx *= $sqrtL;
            $ry *= $sqrtL;
        }

        $rx2 = $rx * $rx;
        $ry2 = $ry * $ry;
        $x1p2 = $x1p * $x1p;
        $y1p2 = $y1p * $y1p;

        $num = max(0.0, ($rx2 * $ry2 - $rx2 * $y1p2 - $ry2 * $x1p2));
        $den = max(1e-9, ($rx2 * $y1p2 + $ry2 * $x1p2));
        $coef = sqrt($num / $den) * (($fA === $fS) ? -1.0 : 1.0);

        $cxp = $coef * (($rx * $y1p) / $ry);
        $cyp = $coef * -(($ry * $x1p) / $rx);

        $cx = $cosPhi * $cxp - $sinPhi * $cyp + ($x1 + $x2) / 2.0;
        $cy = $sinPhi * $cxp + $cosPhi * $cyp + ($y1 + $y2) / 2.0;

        $ux = ($x1p - $cxp) / $rx;
        $uy = ($y1p - $cyp) / $ry;
        $vx = (-$x1p - $cxp) / $rx;
        $vy = (-$y1p - $cyp) / $ry;

        $theta1 = atan2($uy, $ux);
        $dot = max(-1.0, min(1.0, ($ux * $vx + $uy * $vy) / max(1e-9, sqrt($ux * $ux + $uy * $uy) * sqrt($vx * $vx + $vy * $vy))));
        $dTheta = acos($dot);
        if (($ux * $vy - $uy * $vx) < 0) {
            $dTheta = -$dTheta;
        }
        if ($fS === 0 && $dTheta > 0) {
            $dTheta -= 2 * M_PI;
        } elseif ($fS === 1 && $dTheta < 0) {
            $dTheta += 2 * M_PI;
        }

        $steps = max(8, (int) ceil(abs($dTheta) / (M_PI / 12)));
        $pts = [];
        for ($s = 1; $s <= $steps; $s++) {
            $ang = $theta1 + ($dTheta * $s / $steps);
            $px = $cosPhi * ($rx * cos($ang)) - $sinPhi * ($ry * sin($ang)) + $cx;
            $py = $sinPhi * ($rx * cos($ang)) + $cosPhi * ($ry * sin($ang)) + $cy;
            $pts[] = [$px, $py];
        }
        return $pts;
    }

    /**
     * @param  \GdImage  $img
     */
    private function drawThickSegment($img, float $x1, float $y1, float $x2, float $y2, float $thickness, int $color): void
    {
        $r = max(1.0, $thickness / 2.0);
        $diam = (int) round($r * 2);
        imagefilledellipse($img, (int) round($x1), (int) round($y1), $diam, $diam, $color);
        imagefilledellipse($img, (int) round($x2), (int) round($y2), $diam, $diam, $color);

        $dx = $x2 - $x1;
        $dy = $y2 - $y1;
        $len = sqrt($dx * $dx + $dy * $dy);
        if ($len < 0.5) {
            return;
        }
        $nx = (-$dy / $len) * $r;
        $ny = ($dx / $len) * $r;

        $poly = [
            (int) round($x1 + $nx), (int) round($y1 + $ny),
            (int) round($x2 + $nx), (int) round($y2 + $ny),
            (int) round($x2 - $nx), (int) round($y2 - $ny),
            (int) round($x1 - $nx), (int) round($y1 - $ny),
        ];
        imagefilledpolygon($img, $poly, $color);
    }

    /**
     * @param  \GdImage  $img
     * @param  array<int, array{0: float, 1: float}>  $pts
     */
    private function drawThickPolyline($img, array $pts, bool $closed, float $thickness, int $color): void
    {
        $n = count($pts);
        for ($i = 0; $i < $n - 1; $i++) {
            $this->drawThickSegment($img, $pts[$i][0], $pts[$i][1], $pts[$i + 1][0], $pts[$i + 1][1], $thickness, $color);
        }
        if ($closed && $n >= 2) {
            $this->drawThickSegment($img, $pts[$n - 1][0], $pts[$n - 1][1], $pts[0][0], $pts[0][1], $thickness, $color);
        }
    }

    /**
     * @param  \GdImage  $img
     * @param  array<int, array{0: float, 1: float}>  $pts
     */
    private function fillPolygonPoints($img, array $pts, int $color): void
    {
        $flat = [];
        foreach ($pts as $p) {
            $flat[] = (int) round($p[0]);
            $flat[] = (int) round($p[1]);
        }
        if (count($flat) >= 6) {
            imagefilledpolygon($img, $flat, $color);
        }
    }

    /**
     * @param  \GdImage  $img
     */
    private function drawThickCircleStroke($img, float $cx, float $cy, float $r, float $thickness, int $color): void
    {
        $this->drawThickEllipseStroke($img, $cx, $cy, $r, $r, $thickness, $color);
    }

    /**
     * @param  \GdImage  $img
     */
    private function drawThickEllipseStroke($img, float $cx, float $cy, float $rx, float $ry, float $thickness, int $color): void
    {
        $steps = 64;
        $pts = [];
        for ($i = 0; $i < $steps; $i++) {
            $ang = (2 * M_PI * $i) / $steps;
            $pts[] = [$cx + cos($ang) * $rx, $cy + sin($ang) * $ry];
        }
        $this->drawThickPolyline($img, $pts, true, $thickness, $color);
    }

    /**
     * @param  \GdImage  $img
     */
    private function drawRoundedRectFilled($img, float $x1, float $y1, float $x2, float $y2, float $r, int $color): void
    {
        if ($r <= 1.0) {
            imagefilledrectangle($img, (int) round($x1), (int) round($y1), (int) round($x2), (int) round($y2), $color);
            return;
        }
        $d = (int) round($r * 2);
        imagefilledrectangle($img, (int) round($x1 + $r), (int) round($y1), (int) round($x2 - $r), (int) round($y2), $color);
        imagefilledrectangle($img, (int) round($x1), (int) round($y1 + $r), (int) round($x2), (int) round($y2 - $r), $color);
        imagefilledellipse($img, (int) round($x1 + $r), (int) round($y1 + $r), $d, $d, $color);
        imagefilledellipse($img, (int) round($x2 - $r), (int) round($y1 + $r), $d, $d, $color);
        imagefilledellipse($img, (int) round($x1 + $r), (int) round($y2 - $r), $d, $d, $color);
        imagefilledellipse($img, (int) round($x2 - $r), (int) round($y2 - $r), $d, $d, $color);
    }

    /**
     * @return array<int, array{0: float, 1: float}>
     */
    private function roundedRectOutlinePoints(float $x1, float $y1, float $x2, float $y2, float $r): array
    {
        if ($r <= 1.0) {
            return [[$x1, $y1], [$x2, $y1], [$x2, $y2], [$x1, $y2]];
        }
        $pts = [];
        $corners = [
            [$x2 - $r, $y1 + $r, -M_PI / 2, 0.0],
            [$x2 - $r, $y2 - $r, 0.0, M_PI / 2],
            [$x1 + $r, $y2 - $r, M_PI / 2, M_PI],
            [$x1 + $r, $y1 + $r, M_PI, 1.5 * M_PI],
        ];
        foreach ($corners as [$cx, $cy, $start, $end]) {
            for ($s = 0; $s <= 6; $s++) {
                $a = $start + ($end - $start) * ($s / 6.0);
                $pts[] = [$cx + cos($a) * $r, $cy + sin($a) * $r];
            }
        }
        return $pts;
    }

    private function findBoldTtfFont(): ?string
    {
        $candidates = [
            // Linux / cPanel common fonts
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/truetype/freefont/FreeSansBold.ttf',
            '/usr/share/fonts/gnu-free/FreeSansBold.ttf',
            '/usr/share/fonts/google-noto/NotoSans-Bold.ttf',
            // Windows fonts (dev)
            'C:\\Windows\\Fonts\\segoeuib.ttf',
            'C:\\Windows\\Fonts\\arialbd.ttf',
            'C:\\Windows\\Fonts\\calibrib.ttf',
        ];

        foreach ($candidates as $path) {
            if (file_exists($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Fallback monogram vektor tebal (jika server tidak punya TTF font sama sekali) — tidak pernah titik kecil!
     *
     * @param  \GdImage  $img
     */
    private function drawVectorMonogramFallback($img, string $monogram, int $color): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $chars = str_split(substr($monogram, 0, 2));
        $n = count($chars);
        $boxW = $n === 1 ? $w * 0.44 : $w * 0.30;
        $boxH = $n === 1 ? $h * 0.50 : $h * 0.42;
        $gap = $n === 1 ? 0 : $w * 0.08;
        $totalW = ($boxW * $n) + ($gap * ($n - 1));
        $startX = ($w - $totalW) / 2.0;
        $startY = ($h - $boxH) / 2.0;
        $stroke = $n === 1 ? 64.0 : 48.0;

        // Gambar lambang geometris bingkai + huruf vektor bersih
        $glyphSegments = [
            'A' => [[[0, 1], [0.5, 0], [1, 1]], [[0.2, 0.65], [0.8, 0.65]]],
            'B' => [[[0, 1], [0, 0], [0.75, 0], [0.95, 0.22], [0.75, 0.48], [0, 0.48]], [[0.75, 0.48], [1, 0.74], [0.75, 1], [0, 1]]],
            'C' => [[[0.95, 0.2], [0.65, 0], [0.25, 0.1], [0, 0.5], [0.25, 0.9], [0.65, 1], [0.95, 0.8]]],
            'D' => [[[0, 0], [0, 1], [0.6, 1], [1, 0.7], [1, 0.3], [0.6, 0], [0, 0]]],
            'E' => [[[0.95, 0], [0, 0], [0, 1], [0.95, 1]], [[0, 0.5], [0.75, 0.5]]],
            'F' => [[[0.95, 0], [0, 0], [0, 1]], [[0, 0.5], [0.75, 0.5]]],
            'G' => [[[0.95, 0.2], [0.6, 0], [0.15, 0.15], [0, 0.5], [0.15, 0.85], [0.6, 1], [1, 0.8], [1, 0.52], [0.55, 0.52]]],
            'H' => [[[0, 0], [0, 1]], [[1, 0], [1, 1]], [[0, 0.5], [1, 0.5]]],
            'I' => [[[0.2, 0], [0.8, 0]], [[0.5, 0], [0.5, 1]], [[0.2, 1], [0.8, 1]]],
            'J' => [[[0.85, 0], [0.85, 0.78], [0.55, 1], [0.2, 0.95], [0.05, 0.75]]],
            'K' => [[[0, 0], [0, 1]], [[0.95, 0], [0.05, 0.52], [0.95, 1]]],
            'L' => [[[0, 0], [0, 1], [0.95, 1]]],
            'M' => [[[0, 1], [0, 0], [0.5, 0.58], [1, 0], [1, 1]]],
            'N' => [[[0, 1], [0, 0], [1, 1], [1, 0]]],
            'O' => [[[0.5, 0], [0.95, 0.2], [1, 0.5], [0.95, 0.8], [0.5, 1], [0.05, 0.8], [0, 0.5], [0.05, 0.2], [0.5, 0]]],
            'P' => [[[0, 1], [0, 0], [0.75, 0], [1, 0.25], [0.75, 0.55], [0, 0.55]]],
            'Q' => [[[0.5, 0], [0.95, 0.2], [1, 0.5], [0.95, 0.8], [0.5, 1], [0.05, 0.8], [0, 0.5], [0.05, 0.2], [0.5, 0]], [[0.62, 0.68], [1, 1]]],
            'R' => [[[0, 1], [0, 0], [0.75, 0], [1, 0.25], [0.75, 0.52], [0, 0.52]], [[0.55, 0.52], [1, 1]]],
            'S' => [[[0.95, 0.15], [0.6, 0], [0.15, 0.1], [0.05, 0.3], [0.25, 0.48], [0.75, 0.54], [0.95, 0.72], [0.85, 0.92], [0.4, 1], [0.05, 0.85]]],
            'T' => [[[0, 0], [1, 0]], [[0.5, 0], [0.5, 1]]],
            'U' => [[[0, 0], [0, 0.72], [0.25, 1], [0.75, 1], [1, 0.72], [1, 0]]],
            'V' => [[[0, 0], [0.5, 1], [1, 0]]],
            'W' => [[[0, 0], [0.22, 1], [0.5, 0.45], [0.78, 1], [1, 0]]],
            'X' => [[[0, 0], [1, 1]], [[1, 0], [0, 1]]],
            'Y' => [[[0, 0], [0.5, 0.5], [1, 0]], [[0.5, 0.5], [0.5, 1]]],
            'Z' => [[[0, 0], [1, 0], [0, 1], [1, 1]]],
        ];

        foreach ($chars as $idx => $ch) {
            $ox = $startX + $idx * ($boxW + $gap);
            $strokes = $glyphSegments[$ch] ?? $glyphSegments['A'];
            foreach ($strokes as $poly) {
                $mapped = array_map(
                    static fn ($p) => [$ox + $p[0] * $boxW, $startY + $p[1] * $boxH],
                    $poly
                );
                $this->drawThickPolyline($img, $mapped, false, $stroke, $color);
            }
        }
    }
}
