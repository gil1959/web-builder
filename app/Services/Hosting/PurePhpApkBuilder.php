<?php

namespace App\Services\Hosting;

use Exception;
use Illuminate\Support\Facades\File;
use ZipArchive;

/**
 * Pure-PHP Android APK Builder & Signer (v1 JAR + v2 APK Signature Scheme).
 * Berjalan 100% menggunakan ekstensi PHP bawaan (ZipArchive, OpenSSL, GD, zlib)
 * tanpa memerlukan Android SDK, Java JDK, Gradle, ataupun shell_exec().
 */
class PurePhpApkBuilder
{
    private const APK_SIG_BLOCK_MAGIC = 'APK Sig Block 42';
    private const APK_SIGNATURE_SCHEME_V2_BLOCK_ID = 0x7109871a;
    private const SIGNATURE_RSA_PKCS1_V1_5_WITH_SHA256 = 0x0103;
    private const CONTENT_DIGEST_CHUNK_SIZE = 1048576; // 1 MB

    public function buildSignedApk(
        string $baseApkPath,
        string $packageName,
        string $appName,
        string $liveUrl,
        string $offlineHtml,
        string $workspacePublicDir,
        string $apkOutputPath,
        string $aabOutputPath,
        array &$logs = []
    ): bool {
        if (!file_exists($baseApkPath)) {
            throw new Exception("Berkas template base APK tidak ditemukan pada {$baseApkPath}.");
        }
        if (!class_exists(ZipArchive::class)) {
            throw new Exception('Ekstensi PHP ZipArchive tidak aktif pada server ini.');
        }
        if (!function_exists('openssl_pkey_new') || !function_exists('openssl_sign')) {
            throw new Exception('Ekstensi PHP OpenSSL tidak tersedia untuk penandatanganan APK.');
        }

        $logs[] = '[PurePHP APK] Membaca template universal WebView Android (' . basename($baseApkPath) . ')...';

        // 1. Ekstrak seluruh entri dari template base-webview.apk ke memori
        $baseZip = new ZipArchive();
        if ($baseZip->open($baseApkPath) !== true) {
            throw new Exception('Gagal membuka template base-webview.apk.');
        }

        $entries = [];
        for ($i = 0; $i < $baseZip->numFiles; $i++) {
            $name = $baseZip->getNameIndex($i);
            $data = $baseZip->getFromIndex($i);
            if ($name !== false && $data !== false) {
                $entries[$name] = $data;
            }
        }
        $baseZip->close();

        if (!isset($entries['AndroidManifest.xml'], $entries['resources.arsc'], $entries['classes.dex'])) {
            throw new Exception('Struktur template base-webview.apk tidak lengkap.');
        }

        // 2. Patch binary AndroidManifest.xml (package name) dan resources.arsc (app label)
        $logs[] = "[PurePHP APK] Menyesuaikan package ID ({$packageName}) dan nama aplikasi ({$appName})...";
        $entries['AndroidManifest.xml'] = $this->patchBinaryStringPool(
            $entries['AndroidManifest.xml'],
            'com.vibecoder.placeholderpkg',
            $packageName
        );
        $entries['resources.arsc'] = $this->patchBinaryStringPool(
            $entries['resources.arsc'],
            'VibeCoder App Placeholder',
            $appName
        );

        // 3. Inject konfigurasi live URL + fallback HTML offline + seluruh aset statis workspace
        $logs[] = '[PurePHP APK] Mengemas URL produksi dan aset web ke dalam bundle APK...';
        $entries['assets/app_config.json'] = json_encode([
            'live_url' => $liveUrl,
            'app_name' => $appName,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $entries['assets/index.html'] = $offlineHtml;
        $entries['assets/www/index.html'] = $offlineHtml;

        if (is_dir($workspacePublicDir)) {
            $files = File::allFiles($workspacePublicDir);
            foreach ($files as $file) {
                $filename = $file->getFilename();
                if ($filename === 'index.html' || $filename === 'index.php') {
                    continue;
                }
                // Batasi ukuran aset ekstra agar APK tetap ringkas (maks 2 MB per berkas)
                if ($file->getSize() > 2 * 1024 * 1024) {
                    continue;
                }
                $rel = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($workspacePublicDir))), '/');
                $content = File::get($file->getPathname());
                $entries["assets/{$rel}"] = $content;
                $entries["assets/www/{$rel}"] = $content;
            }
        }

        // 4. Generate custom launcher icons via GD jika tersedia
        if (extension_loaded('gd')) {
            $iconEntries = $this->generatePngLauncherIcons($workspacePublicDir, $appName);
            foreach ($iconEntries as $iconPath => $pngBytes) {
                $entries[$iconPath] = $pngBytes;
            }
        }

        // 5. Siapkan sertifikat & private key RSA-2048 persisten untuk tanda tangan APK
        [$privateKeyPem, $certPem] = $this->getOrCreateSigningCredentials();

        // 6. Tambahkan JAR Signature Scheme v1 (META-INF/MANIFEST.MF, CERT.SF, CERT.RSA)
        $logs[] = '[Signer v1] Membuat tanda tangan JAR PKCS#7 (MANIFEST.MF, CERT.SF, CERT.RSA)...';
        $entries = $this->addJarV1Signature($entries, $privateKeyPem, $certPem);

        // 7. Rakit arsip ZIP 4-byte aligned (resources.arsc & asset media uncompressed)
        $logs[] = '[ZipAlign] Menyelaraskan byte archive ZIP (4-byte alignment untuk Android 11+)...';
        $unsignedParts = $this->buildAlignedZipParts($entries);

        // 8. Bungkus dengan APK Signature Scheme v2 block
        $logs[] = '[Signer v2] Menyematkan blok kriptografi APK Signature Scheme v2 (SHA-256 RSA)...';
        $signedApkBytes = $this->signApkWithV2Scheme(
            $unsignedParts['contents'],
            $unsignedParts['cd'],
            $unsignedParts['eocd'],
            $privateKeyPem,
            $certPem
        );

        File::ensureDirectoryExists(dirname($apkOutputPath));
        File::put($apkOutputPath, $signedApkBytes);

        if ($aabOutputPath !== '' && $aabOutputPath !== $apkOutputPath) {
            File::ensureDirectoryExists(dirname($aabOutputPath));
            File::put($aabOutputPath, $signedApkBytes);
        }

        $apkSize = filesize($apkOutputPath);
        $logs[] = "[Verifikasi] Berkas APK asli selesai dirakit & ditandatangani secara murni via PHP ({$apkSize} bytes).";

        return $apkSize > 10000;
    }

    /**
     * Patch string tertentu dalam chunk Android ResStringPool (UTF-8 maupun UTF-16LE)
     * sambil memperbarui tabel offset, alignment 4-byte, ukuran chunk pool, dan ukuran header induk.
     */
    public function patchBinaryStringPool(string $binary, string $search, string $replace): string
    {
        if (strlen($binary) < 16 || $search === $replace) {
            return $binary;
        }

        $rootType = unpack('v', substr($binary, 0, 2))[1];
        $poolOffset = ($rootType === 0x0002) ? 12 : 8; // ResTable_header = 12, ResXMLTree_header = 8

        if ($poolOffset + 28 > strlen($binary)) {
            return $binary;
        }

        $poolHeader = unpack(
            'vtype/vheaderSize/VchunkSize/VstringCount/VstyleCount/Vflags/VstringsStart/VstylesStart',
            substr($binary, $poolOffset, 28)
        );

        if ($poolHeader['type'] !== 0x0001) {
            return $binary;
        }

        $stringCount = (int) $poolHeader['stringCount'];
        $styleCount = (int) $poolHeader['styleCount'];
        $flags = (int) $poolHeader['flags'];
        $isUtf8 = ($flags & 0x00000100) !== 0;
        $stringsStart = (int) $poolHeader['stringsStart'];
        $stylesStart = (int) $poolHeader['stylesStart'];
        $oldChunkSize = (int) $poolHeader['chunkSize'];
        $headerSize = (int) $poolHeader['headerSize'];

        $offsetsTablePos = $poolOffset + $headerSize;
        $absStringsStart = $poolOffset + $stringsStart;
        $absStringsEnd = ($styleCount > 0 && $stylesStart > 0)
            ? ($poolOffset + $stylesStart)
            : ($poolOffset + $oldChunkSize);

        $decodedStrings = [];
        $replacedAny = false;

        for ($i = 0; $i < $stringCount; $i++) {
            $strRelOffset = unpack('V', substr($binary, $offsetsTablePos + ($i * 4), 4))[1];
            $pos = $absStringsStart + $strRelOffset;
            $val = $this->readStringPoolEntry($binary, $pos, $isUtf8);
            if ($val === $search) {
                $val = $replace;
                $replacedAny = true;
            }
            $decodedStrings[] = $val;
        }

        if (!$replacedAny) {
            return $binary;
        }

        $newStringsData = '';
        $newOffsets = '';
        foreach ($decodedStrings as $str) {
            $newOffsets .= pack('V', strlen($newStringsData));
            $newStringsData .= $this->encodeStringPoolEntry($str, $isUtf8);
        }

        // Pad agar 4-byte aligned
        $pad = (4 - (strlen($newStringsData) % 4)) % 4;
        if ($pad > 0) {
            $newStringsData .= str_repeat("\x00", $pad);
        }

        $oldStringsDataLen = $absStringsEnd - $absStringsStart;
        $delta = strlen($newStringsData) - $oldStringsDataLen;

        $styleOffsetsAndData = '';
        if ($absStringsEnd < ($poolOffset + $oldChunkSize)) {
            $styleOffsetsAndData = substr($binary, $absStringsEnd, ($poolOffset + $oldChunkSize) - $absStringsEnd);
        }

        $styleOffsetTableBytes = '';
        if ($styleCount > 0) {
            $styleOffsetTableBytes = substr($binary, $offsetsTablePos + ($stringCount * 4), $styleCount * 4);
        }

        $newChunkSize = $oldChunkSize + $delta;
        $newStylesStart = ($styleCount > 0 && $stylesStart > 0) ? ($stylesStart + $delta) : 0;

        $newPoolHeader = pack(
            'vvVVVVVV',
            $poolHeader['type'],
            $headerSize,
            $newChunkSize,
            $stringCount,
            $styleCount,
            $flags,
            $stringsStart,
            $newStylesStart
        );

        $beforePool = substr($binary, 0, $poolOffset);
        $afterPool = substr($binary, $poolOffset + $oldChunkSize);

        $rebuilt = $beforePool
            . $newPoolHeader
            . $newOffsets
            . $styleOffsetTableBytes
            . $newStringsData
            . $styleOffsetsAndData
            . $afterPool;

        // Perbarui total ukuran chunk utama di offset 4
        $oldRootSize = unpack('V', substr($rebuilt, 4, 4))[1];
        $rebuilt = substr_replace($rebuilt, pack('V', $oldRootSize + $delta), 4, 4);

        return $rebuilt;
    }

    private function readStringPoolEntry(string $bin, int $pos, bool $isUtf8): string
    {
        if ($isUtf8) {
            $charLen = ord($bin[$pos++]);
            if (($charLen & 0x80) !== 0) {
                $pos++; // Lewati byte kedua panjang UTF-16
            }
            $byteLen = ord($bin[$pos++]);
            if (($byteLen & 0x80) !== 0) {
                $byteLen = (($byteLen & 0x7F) << 8) | ord($bin[$pos++]);
            }
            return $byteLen > 0 ? substr($bin, $pos, $byteLen) : '';
        }

        $charLen = unpack('v', substr($bin, $pos, 2))[1];
        $pos += 2;
        if (($charLen & 0x8000) !== 0) {
            $charLen2 = unpack('v', substr($bin, $pos, 2))[1];
            $pos += 2;
            $charLen = (($charLen & 0x7FFF) << 16) | $charLen2;
        }
        $utf16 = $charLen > 0 ? substr($bin, $pos, $charLen * 2) : '';
        return function_exists('mb_convert_encoding')
            ? (string) mb_convert_encoding($utf16, 'UTF-8', 'UTF-16LE')
            : $this->utf16LeToUtf8($utf16);
    }

    private function encodeStringPoolEntry(string $utf8, bool $isUtf8): string
    {
        if ($isUtf8) {
            $utf16Chars = function_exists('mb_strlen') ? mb_strlen($utf8, 'UTF-8') : strlen($utf8);
            $byteLen = strlen($utf8);
            $out = '';
            $out .= ($utf16Chars >= 0x80)
                ? chr((($utf16Chars >> 8) & 0x7F) | 0x80) . chr($utf16Chars & 0xFF)
                : chr($utf16Chars);
            $out .= ($byteLen >= 0x80)
                ? chr((($byteLen >> 8) & 0x7F) | 0x80) . chr($byteLen & 0xFF)
                : chr($byteLen);
            return $out . $utf8 . "\x00";
        }

        $utf16 = function_exists('mb_convert_encoding')
            ? (string) mb_convert_encoding($utf8, 'UTF-16LE', 'UTF-8')
            : $this->utf8ToUtf16Le($utf8);
        $charLen = (int) (strlen($utf16) / 2);
        $lenBytes = ($charLen >= 0x8000)
            ? pack('vv', (($charLen >> 16) & 0x7FFF) | 0x8000, $charLen & 0xFFFF)
            : pack('v', $charLen);
        return $lenBytes . $utf16 . "\x00\x00";
    }

    private function utf16LeToUtf8(string $utf16): string
    {
        $out = '';
        $len = strlen($utf16);
        for ($i = 0; $i + 1 < $len; $i += 2) {
            $code = ord($utf16[$i]) | (ord($utf16[$i + 1]) << 8);
            if ($code < 0x80) {
                $out .= chr($code);
            } elseif ($code < 0x800) {
                $out .= chr(0xC0 | ($code >> 6)) . chr(0x80 | ($code & 0x3F));
            } else {
                $out .= chr(0xE0 | ($code >> 12)) . chr(0x80 | (($code >> 6) & 0x3F)) . chr(0x80 | ($code & 0x3F));
            }
        }
        return $out;
    }

    private function utf8ToUtf16Le(string $utf8): string
    {
        if (function_exists('iconv')) {
            $conv = @iconv('UTF-8', 'UTF-16LE', $utf8);
            if ($conv !== false) {
                return $conv;
            }
        }
        $out = '';
        $len = strlen($utf8);
        for ($i = 0; $i < $len; $i++) {
            $out .= chr(ord($utf8[$i])) . "\x00";
        }
        return $out;
    }

    private function generatePngLauncherIcons(string $workspacePublicDir, string $appName): array
    {
        $densities = [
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

        $logoCandidates = [
            $workspacePublicDir . '/images/logo.png',
            $workspacePublicDir . '/uploads/logo.png',
            $workspacePublicDir . '/favicon.png',
        ];
        if (is_dir($workspacePublicDir . '/uploads')) {
            foreach (File::files($workspacePublicDir . '/uploads') as $f) {
                if (in_array(strtolower($f->getExtension()), ['png', 'jpg', 'jpeg'], true)) {
                    $logoCandidates[] = $f->getPathname();
                }
            }
        }
        if (is_dir($workspacePublicDir . '/images')) {
            foreach (File::files($workspacePublicDir . '/images') as $f) {
                if (in_array(strtolower($f->getExtension()), ['png', 'jpg', 'jpeg'], true)) {
                    $logoCandidates[] = $f->getPathname();
                }
            }
        }

        $sourceImg = null;
        foreach ($logoCandidates as $cand) {
            if (file_exists($cand)) {
                $raw = @file_get_contents($cand);
                if ($raw) {
                    $src = @imagecreatefromstring($raw);
                    if ($src !== false) {
                        $sourceImg = $src;
                        break;
                    }
                }
            }
        }

        $icons = [];
        foreach ($densities as $entryName => $size) {
            $dst = imagecreatetruecolor($size, $size);
            imagesavealpha($dst, true);
            $trans = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefill($dst, 0, 0, $trans);

            if ($sourceImg) {
                $bg = imagecolorallocate($dst, 255, 255, 255);
                imagefilledrectangle($dst, 0, 0, $size, $size, $bg);
                $pad = (int) round($size * 0.12);
                imagecopyresampled(
                    $dst,
                    $sourceImg,
                    $pad,
                    $pad,
                    0,
                    0,
                    $size - ($pad * 2),
                    $size - ($pad * 2),
                    imagesx($sourceImg),
                    imagesy($sourceImg)
                );
            } else {
                $bg = imagecolorallocate($dst, 0, 143, 255);
                imagefilledrectangle($dst, 0, 0, $size, $size, $bg);
                $white = imagecolorallocate($dst, 255, 255, 255);
                $initial = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $appName) ?: 'V', 0, 1));
                $font = 5;
                $tw = imagefontwidth($font) * strlen($initial);
                $th = imagefontheight($font);
                imagestring($dst, $font, (int) (($size - $tw) / 2), (int) (($size - $th) / 2), $initial, $white);
            }

            ob_start();
            imagepng($dst);
            $icons[$entryName] = (string) ob_get_clean();
            imagedestroy($dst);
        }

        if ($sourceImg) {
            imagedestroy($sourceImg);
        }

        return $icons;
    }

    private function getOrCreateSigningCredentials(): array
    {
        $dir = storage_path('app/keystore');
        File::ensureDirectoryExists($dir);
        $keyFile = $dir . '/vibecoder-release-key.pem';
        $certFile = $dir . '/vibecoder-release-cert.pem';

        if (file_exists($keyFile) && file_exists($certFile)) {
            $k = File::get($keyFile);
            $c = File::get($certFile);
            if ($k && $c && @openssl_pkey_get_private($k) && @openssl_x509_read($c)) {
                return [$k, $c];
            }
        }

        $configArgs = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'digest_alg' => 'sha256',
        ];

        $opensslCfg = $this->findOpenSslConfigPath();
        if ($opensslCfg) {
            $configArgs['config'] = $opensslCfg;
        }

        $privKey = @openssl_pkey_new($configArgs);
        if (!$privKey) {
            throw new Exception('Gagal membuat private key RSA-2048 OpenSSL: ' . openssl_error_string());
        }

        $dn = [
            'countryName' => 'ID',
            'organizationName' => 'VibeCoder PaaS',
            'commonName' => 'VibeCoder Release Key',
        ];

        $csr = @openssl_csr_new($dn, $privKey, $configArgs);
        if (!$csr) {
            throw new Exception('Gagal membuat CSR sertifikat Android: ' . openssl_error_string());
        }

        $x509 = @openssl_csr_sign($csr, null, $privKey, 9125, $configArgs, 1);
        if (!$x509) {
            throw new Exception('Gagal menandatangani sertifikat X.509 Android: ' . openssl_error_string());
        }

        openssl_pkey_export($privKey, $keyPem, null, $configArgs);
        openssl_x509_export($x509, $certPem);

        File::put($keyFile, $keyPem);
        File::put($certFile, $certPem);

        return [$keyPem, $certPem];
    }

    private function findOpenSslConfigPath(): ?string
    {
        $candidates = array_filter([
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf',
            dirname(PHP_BINARY) . '/openssl.cnf',
            'C:/php/extras/ssl/openssl.cnf',
            '/etc/ssl/openssl.cnf',
        ]);
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    private function addJarV1Signature(array $entries, string $privateKeyPem, string $certPem): array
    {
        // Bersihkan META-INF lama jika ada
        foreach (array_keys($entries) as $k) {
            if (str_starts_with($k, 'META-INF/')) {
                unset($entries[$k]);
            }
        }

        $manifestHeader = "Manifest-Version: 1.0\r\nCreated-By: VibeCoder PurePhpApkBuilder\r\n\r\n";
        $manifestSections = '';
        $sfSections = '';

        ksort($entries);
        foreach ($entries as $name => $bytes) {
            $digest = base64_encode(hash('sha256', $bytes, true));
            $section = "Name: {$name}\r\nSHA-256-Digest: {$digest}\r\n\r\n";
            $manifestSections .= $section;
            $sfSections .= "Name: {$name}\r\nSHA-256-Digest: " . base64_encode(hash('sha256', $section, true)) . "\r\n\r\n";
        }

        $manifestBytes = $manifestHeader . $manifestSections;
        $sfHeader = "Signature-Version: 1.0\r\n"
            . "Created-By: VibeCoder PurePhpApkBuilder\r\n"
            . "SHA-256-Digest-Manifest: " . base64_encode(hash('sha256', $manifestBytes, true)) . "\r\n"
            . "X-Android-APK-Signed: 2\r\n\r\n";
        $sfBytes = $sfHeader . $sfSections;

        $derCertRsa = $this->createPkcs7DetachedDerSignature($sfBytes, $privateKeyPem, $certPem);

        $entries['META-INF/MANIFEST.MF'] = $manifestBytes;
        $entries['META-INF/CERT.SF'] = $sfBytes;
        $entries['META-INF/CERT.RSA'] = $derCertRsa;

        return $entries;
    }

    private function createPkcs7DetachedDerSignature(string $dataBytes, string $privateKeyPem, string $certPem): string
    {
        $tmpDir = storage_path('app/temp_sign_' . uniqid('', true));
        File::ensureDirectoryExists($tmpDir);
        $inFile = $tmpDir . '/CERT.SF';
        $outFile = $tmpDir . '/CERT.SMIME';
        File::put($inFile, $dataBytes);

        $signed = @openssl_pkcs7_sign(
            $inFile,
            $outFile,
            $certPem,
            $privateKeyPem,
            [],
            PKCS7_BINARY | PKCS7_DETACHED | PKCS7_NOATTR
        );

        $smime = $signed && file_exists($outFile) ? File::get($outFile) : '';
        File::deleteDirectory($tmpDir);

        if (!$smime) {
            throw new Exception('Gagal membuat PKCS#7 signature v1: ' . openssl_error_string());
        }

        // Ekstrak blok base64 smime.p7s khusus dari bagian multipart signature OpenSSL
        $der = false;
        if (preg_match('/(?:application\/(?:x-)?pkcs7-signature|name="smime\.p7s")[^\r\n]*\r?\n(?:[^\r\n]+\r?\n)*\r?\n([A-Za-z0-9+\/=\r\n]+?)(?:\r?\n--|\z)/i', $smime, $m)) {
            $b64 = preg_replace('/\s+/', '', $m[1]);
            $der = base64_decode($b64, true);
        }

        if ($der === false || strlen($der) < 32) {
            throw new Exception('Output DER PKCS#7 v1 tidak valid.');
        }

        return $der;
    }

    /**
     * Rakit arsip ZIP standar dengan 4-byte alignment pada semua file STORE (termasuk resources.arsc).
     */
    private function buildAlignedZipParts(array $entries): array
    {
        $contents = '';
        $centralDirectory = '';
        $count = 0;

        foreach ($entries as $name => $rawBytes) {
            $uncompSize = strlen($rawBytes);
            $crc = crc32($rawBytes) & 0xFFFFFFFF;

            $mustStore = ($name === 'resources.arsc')
                || str_ends_with($name, '.png')
                || str_ends_with($name, '.jpg')
                || str_ends_with($name, '.jpeg')
                || str_ends_with($name, '.webp');

            if ($mustStore) {
                $method = 0; // STORE
                $compBytes = $rawBytes;
            } else {
                $deflated = gzdeflate($rawBytes, 9);
                if ($deflated !== false && strlen($deflated) < $uncompSize) {
                    $method = 8; // DEFLATE
                    $compBytes = $deflated;
                } else {
                    $method = 0;
                    $compBytes = $rawBytes;
                }
            }

            $compSize = strlen($compBytes);
            $nameLen = strlen($name);
            $localOffset = strlen($contents);

            // Hitung padding extra agar data pada entri STORE berada di kelipatan 4 byte (syarat Android 11+ untuk resources.arsc)
            $extra = '';
            if ($method === 0) {
                $dataStart = $localOffset + 30 + $nameLen;
                $align = ($name === 'resources.arsc') ? 4 : 4;
                $padLen = ($align - ($dataStart % $align)) % $align;
                if ($padLen > 0) {
                    $extra = str_repeat("\x00", $padLen);
                }
            }
            $extraLen = strlen($extra);

            // Local file header (30 bytes + name + extra)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,       // version needed
                0x0800,   // UTF-8 filename flag
                $method,
                0x0000,   // mod time
                0x5421,   // mod date
                $crc,
                $compSize,
                $uncompSize,
                $nameLen,
                $extraLen
            );

            $contents .= $localHeader . $name . $extra . $compBytes;

            // Central directory header (46 bytes + name)
            $cdHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,       // version made by
                20,       // version needed
                0x0800,   // UTF-8 flag
                $method,
                0x0000,   // mod time
                0x5421,   // mod date
                $crc,
                $compSize,
                $uncompSize,
                $nameLen,
                0,        // extra len
                0,        // comment len
                0,        // disk number
                0,        // internal attrs
                0,        // external attrs
                $localOffset
            );

            $centralDirectory .= $cdHeader . $name;
            $count++;
        }

        $cdOffset = strlen($contents);
        $cdSize = strlen($centralDirectory);

        $eocd = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $count,
            $count,
            $cdSize,
            $cdOffset,
            0
        );

        return [
            'contents' => $contents,
            'cd' => $centralDirectory,
            'eocd' => $eocd,
        ];
    }

    /**
     * Implementasi APK Signature Scheme v2 resmi (Merkle 1MB chunked SHA-256 + RSA-PKCS1v1.5-SHA256).
     */
    private function signApkWithV2Scheme(
        string $zipContents,
        string $centralDirectory,
        string $eocd,
        string $privateKeyPem,
        string $certPem
    ): string {
        $chunkDigests = '';
        $chunkCount = 0;

        foreach ([$zipContents, $centralDirectory, $eocd] as $section) {
            $len = strlen($section);
            $pos = 0;
            do {
                $slice = ($len === 0) ? '' : substr($section, $pos, self::CONTENT_DIGEST_CHUNK_SIZE);
                $sliceLen = strlen($slice);
                $chunkDigests .= hash('sha256', "\xA5" . pack('V', $sliceLen) . $slice, true);
                $chunkCount++;
                $pos += $sliceLen;
            } while ($pos < $len);
        }

        $topDigest = hash('sha256', "\x5A" . pack('V', $chunkCount) . $chunkDigests, true);

        // Ambil DER sertifikat X.509 & PublicKey SubjectPublicKeyInfo DER
        $certClean = preg_replace('/-----(BEGIN|END) CERTIFICATE-----|\s+/', '', $certPem);
        $certDer = base64_decode((string) $certClean, true);

        $pubKeyRes = openssl_pkey_get_public($certPem);
        $pubDetails = openssl_pkey_get_details($pubKeyRes);
        $pubPem = $pubDetails['key'] ?? '';
        $pubClean = preg_replace('/-----(BEGIN|END) PUBLIC KEY-----|\s+/', '', $pubPem);
        $pubKeyDer = base64_decode((string) $pubClean, true);

        if (!$certDer || !$pubKeyDer) {
            throw new Exception('Gagal mengekstrak DER sertifikat/public key untuk APK v2.');
        }

        $lenPrefixed = static function (string $bytes): string {
            return pack('V', strlen($bytes)) . $bytes;
        };

        // SignedData
        $digestEntry = $lenPrefixed(pack('V', self::SIGNATURE_RSA_PKCS1_V1_5_WITH_SHA256) . $lenPrefixed($topDigest));
        $digestsBlock = $lenPrefixed($digestEntry);
        $certsBlock = $lenPrefixed($lenPrefixed($certDer));
        $attrsBlock = $lenPrefixed('');
        $signedData = $digestsBlock . $certsBlock . $attrsBlock;

        $rawSignature = '';
        if (!openssl_sign($signedData, $rawSignature, $privateKeyPem, OPENSSL_ALGO_SHA256)) {
            throw new Exception('Gagal menandatangani blok APK v2: ' . openssl_error_string());
        }

        $sigEntry = $lenPrefixed(pack('V', self::SIGNATURE_RSA_PKCS1_V1_5_WITH_SHA256) . $lenPrefixed($rawSignature));
        $signaturesBlock = $lenPrefixed($sigEntry);

        $signerBlock = $lenPrefixed($signedData) . $signaturesBlock . $lenPrefixed($pubKeyDer);
        $v2SchemePayload = $lenPrefixed($lenPrefixed($signerBlock));

        // APK Signing Block pair: uint64 pairLen + uint32 ID + value
        $pairData = pack('V', self::APK_SIGNATURE_SCHEME_V2_BLOCK_ID) . $v2SchemePayload;
        $pairBlock = $this->packUint64(strlen($pairData)) . $pairData;

        // Total size of block excluding initial uint64 size field = pairs + uint64 size + 16-byte magic
        $blockSizeNoFirstLen = strlen($pairBlock) + 8 + 16;

        // Pad agar seluruh APK Signing Block selaras 4096 bytes jika diinginkan; kelipatan 8 sudah valid
        $signingBlock = $this->packUint64($blockSizeNoFirstLen)
            . $pairBlock
            . $this->packUint64($blockSizeNoFirstLen)
            . self::APK_SIG_BLOCK_MAGIC;

        $originalCdOffset = strlen($zipContents);
        $newCdOffset = $originalCdOffset + strlen($signingBlock);

        // Perbarui CD offset di EOCD (offset 16 pada 22-byte EOCD)
        $updatedEocd = substr_replace($eocd, pack('V', $newCdOffset), 16, 4);

        return $zipContents . $signingBlock . $centralDirectory . $updatedEocd;
    }

    private function packUint64(int $val): string
    {
        return pack('VV', $val & 0xFFFFFFFF, ($val >> 32) & 0xFFFFFFFF);
    }
}
