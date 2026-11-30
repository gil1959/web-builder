<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\File;
use ZipArchive;

class DocumentTextExtractor
{
    /**
     * Mengekstrak teks penuh dari berkas PRD atau dokumen (.md, .txt, .docx, .pdf, dll) secara pure-PHP.
     */
    public function extract(string $fullPath, string $extension, int $maxChars = 80000): string
    {
        if (!File::exists($fullPath) || is_dir($fullPath)) {
            return '';
        }

        $ext = strtolower(trim($extension, '. '));
        $extracted = '';

        if (in_array($ext, ['txt', 'md', 'markdown', 'csv', 'json', 'xml', 'html', 'htm', 'css', 'js', 'ts', 'tsx', 'jsx', 'php', 'sql', 'yaml', 'yml', 'log'], true)) {
            $raw = (string) File::get($fullPath);
            $extracted = preg_replace('/^\x{EF}\x{BB}\x{BF}/u', '', $raw) ?? $raw;
        } elseif ($ext === 'docx' && class_exists(ZipArchive::class)) {
            $extracted = $this->extractDocx($fullPath);
        } elseif ($ext === 'pdf') {
            $extracted = $this->extractPdf($fullPath);
        } elseif (in_array($ext, ['doc'], true)) {
            $raw = (string) File::get($fullPath);
            $extracted = $this->extractReadableBinaryText($raw);
        }

        $extracted = str_replace(["\r\n", "\r"], "\n", $extracted);
        $extracted = preg_replace("/\n{3,}/", "\n\n", $extracted) ?? $extracted;
        $extracted = trim($extracted);

        if ($extracted === '') {
            return '';
        }

        return mb_substr($extracted, 0, $maxChars, 'UTF-8');
    }

    /**
     * Menganalisis judul, poin kebutuhan, kebutuhan admin, dan CRUD dari deskripsi serta PRD pengguna.
     *
     * @return array{sections: array<int, string>, needs_admin: bool, needs_interactive_crud: bool}
     */
    public function analyzePrdRequirements(string $description, string $requirements): array
    {
        $combined = trim($description . "\n\n" . $requirements);
        $sections = [];

        if (preg_match_all('/^#{1,4}\s+(.+)$/m', $combined, $headingMatches)) {
            foreach ($headingMatches[1] as $h) {
                $clean = trim(strip_tags($h));
                if ($clean !== '' && mb_strlen($clean) >= 3) {
                    $sections[] = $clean;
                }
            }
        }

        if (preg_match_all('/^\s*(?:[-*+]|\d+[.)])\s+(.+)$/m', $combined, $bulletMatches)) {
            foreach ($bulletMatches[1] as $b) {
                $clean = trim(strip_tags($b));
                if ($clean !== '' && mb_strlen($clean) >= 4) {
                    $sections[] = mb_substr($clean, 0, 140, 'UTF-8');
                }
            }
        }

        $sections = array_values(array_slice(array_unique($sections), 0, 25));

        $needsAdmin = (bool) preg_match(
            '/\b(admin|login\s*admin|pengelola|dashboard\s*admin|cms|panel\s*admin|backoffice)\b/i',
            $combined
        );

        $needsInteractiveCrud = (bool) preg_match(
            '/\b(booking|pesan|order|checkout|keranjang|formulir|form|crud|daftar|simpan|kontak|transaksi|kamar|produk|reservasi|database|sqlite|api)\b/i',
            $combined
        );

        return [
            'sections' => $sections,
            'needs_admin' => $needsAdmin,
            'needs_interactive_crud' => $needsInteractiveCrud,
        ];
    }

    private function extractDocx(string $fullPath): string
    {
        $zip = new ZipArchive();
        if ($zip->open($fullPath) !== true) {
            return '';
        }

        $xmlContent = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xmlContent === false) {
            return '';
        }

        $xmlContent = str_replace(['</w:p>', '</w:tr>', '<w:br/>', '<w:tab/>'], ["\n", "\n", "\n", "\t"], $xmlContent);

        return trim(html_entity_decode(strip_tags($xmlContent), ENT_QUOTES | ENT_XML1, 'UTF-8'));
    }

    private function extractPdf(string $fullPath): string
    {
        $raw = (string) File::get($fullPath);
        if ($raw === '') {
            return '';
        }

        $chunks = [];
        if (preg_match_all('/stream\r?\n([\s\S]*?)\r?\n?endstream/s', $raw, $streamMatches)) {
            foreach ($streamMatches[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = @gzinflate($stream);
                }
                $candidate = $decoded !== false ? $decoded : $stream;

                if (preg_match_all('/\(([^()]*)\)\s*Tj/s', $candidate, $tjMatches)) {
                    foreach ($tjMatches[1] as $txt) {
                        $chunks[] = $this->unescapePdfLiteral($txt);
                    }
                }

                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $candidate, $tjArrayMatches)) {
                    foreach ($tjArrayMatches[1] as $arrBody) {
                        if (preg_match_all('/\(([^()]*)\)/s', $arrBody, $inner)) {
                            $chunks[] = implode('', array_map([$this, 'unescapePdfLiteral'], $inner[1]));
                        }
                    }
                }
            }
        }

        $text = trim(implode("\n", array_filter($chunks, fn ($c) => trim($c) !== '')));
        if ($text !== '' && mb_strlen($text) >= 20) {
            return $text;
        }

        return $this->extractReadableBinaryText($raw);
    }

    private function unescapePdfLiteral(string $literal): string
    {
        return strtr($literal, [
            '\\(' => '(',
            '\\)' => ')',
            '\\\\' => '\\',
            '\\r' => "\r",
            '\\n' => "\n",
            '\\t' => "\t",
        ]);
    }

    private function extractReadableBinaryText(string $raw): string
    {
        $clean = preg_replace('/[^\x20-\x7E\xA0-\xFF\n\r\t]/u', ' ', $raw) ?? '';
        $clean = preg_replace('/ {2,}/', ' ', $clean) ?? $clean;

        return trim($clean);
    }
}
