<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

class ImageUploadService
{
    public function storeImage(UploadedFile $file, string $directory, string $prefix = 'img'): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $ext;
        $targetDir = storage_path('app/public/' . trim($directory, '/'));
        File::ensureDirectoryExists($targetDir);
        File::put($targetDir . DIRECTORY_SEPARATOR . $filename, File::get($file->getRealPath()));

        return trim($directory, '/') . '/' . $filename;
    }

    public function storeResizedCover(
        UploadedFile $file,
        string $directory,
        int $targetWidth,
        int $targetHeight,
        string $prefix = 'seo'
    ): string {
        $targetDir = storage_path('app/public/' . trim($directory, '/'));
        File::ensureDirectoryExists($targetDir);

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $rawContent = File::get($file->getRealPath());

        if (function_exists('imagecreatefromstring') && function_exists('imagecreatetruecolor')) {
            $src = @imagecreatefromstring($rawContent);
            if ($src !== false) {
                $srcW = imagesx($src);
                $srcH = imagesy($src);

                if ($srcW > 0 && $srcH > 0) {
                    $srcRatio = $srcW / $srcH;
                    $dstRatio = $targetWidth / $targetHeight;

                    if ($srcRatio > $dstRatio) {
                        $cropH = $srcH;
                        $cropW = (int) round($srcH * $dstRatio);
                        $cropX = (int) round(($srcW - $cropW) / 2);
                        $cropY = 0;
                    } else {
                        $cropW = $srcW;
                        $cropH = (int) round($srcW / $dstRatio);
                        $cropX = 0;
                        $cropY = (int) round(($srcH - $cropH) / 2);
                    }

                    $dst = imagecreatetruecolor($targetWidth, $targetHeight);

                    if ($ext === 'png') {
                        imagealphablending($dst, false);
                        imagesavealpha($dst, true);
                        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
                        imagefill($dst, 0, 0, $transparent);
                    } else {
                        $white = imagecolorallocate($dst, 255, 255, 255);
                        imagefill($dst, 0, 0, $white);
                    }

                    imagecopyresampled(
                        $dst,
                        $src,
                        0,
                        0,
                        $cropX,
                        $cropY,
                        $targetWidth,
                        $targetHeight,
                        $cropW,
                        $cropH
                    );

                    $outExt = ($ext === 'png') ? 'png' : 'jpg';
                    $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $outExt;
                    $fullPath = $targetDir . '/' . $filename;

                    if ($outExt === 'png') {
                        imagepng($dst, $fullPath, 6);
                    } else {
                        imagejpeg($dst, $fullPath, 90);
                    }

                    imagedestroy($src);
                    imagedestroy($dst);

                    return trim($directory, '/') . '/' . $filename;
                }
                imagedestroy($src);
            }
        }

        // Fallback simpan langsung jika GD tidak dapat memproses
        $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $ext;
        File::put($targetDir . DIRECTORY_SEPARATOR . $filename, File::get($file->getRealPath()));

        return trim($directory, '/') . '/' . $filename;
    }

    public function deleteImage(?string $relativePath): void
    {
        if (empty($relativePath) || str_starts_with($relativePath, 'http')) {
            return;
        }
        $clean = ltrim(str_replace('/storage/', '', $relativePath), '/');
        $fullPath = storage_path('app/public/' . $clean);
        if (File::exists($fullPath) && !File::isDirectory($fullPath)) {
            File::delete($fullPath);
        }
    }
}
