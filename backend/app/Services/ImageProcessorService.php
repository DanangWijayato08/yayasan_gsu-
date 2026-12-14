<?php

namespace App\Services;

use App\Enums\UploadFolder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class ImageProcessorService
{
    private const MAX_WIDTH = 1600;

    private const WEBP_QUALITY = 85;

    /**
     * Re-encode gambar melalui PHP GD untuk:
     * 1. Menghapus seluruh metadata EXIF/GPS secara otomatis.
     * 2. Resize proporsional maks lebar 1600px tanpa upscale.
     * 3. Konversi ke WebP (foto umum) atau PNG tajam/lossless (qris & logos).
     *
     * @return array{contents: string, extension: string, mime: string}
     */
    public function process(UploadedFile $file, string $folder = 'uploads'): array
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi PHP GD diperlukan untuk memproses gambar.');
        }

        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false) {
            throw new RuntimeException('Gagal membaca berkas gambar yang diunggah.');
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            throw new RuntimeException('Berkas bukan gambar raster yang valid.');
        }

        try {
            $srcWidth = imagesx($source);
            $srcHeight = imagesy($source);

            if ($srcWidth <= 0 || $srcHeight <= 0) {
                throw new RuntimeException('Dimensi gambar tidak valid.');
            }

            $targetWidth = $srcWidth;
            $targetHeight = $srcHeight;

            if ($srcWidth > self::MAX_WIDTH) {
                $ratio = self::MAX_WIDTH / $srcWidth;
                $targetWidth = self::MAX_WIDTH;
                $targetHeight = max(1, (int) round($srcHeight * $ratio));
            }

            $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
            if ($canvas === false) {
                throw new RuntimeException('Gagal membuat kanvas gambar.');
            }

            try {
                // Pertahankan transparansi alpha untuk PNG/WebP
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
                imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);

                imagecopyresampled(
                    $canvas,
                    $source,
                    0,
                    0,
                    0,
                    0,
                    $targetWidth,
                    $targetHeight,
                    $srcWidth,
                    $srcHeight
                );

                $folderEnum = UploadFolder::tryFrom(trim($folder, '/'));
                $preserveLossless = $folderEnum?->requiresLossless() ?? false;

                ob_start();
                if ($preserveLossless) {
                    $encoded = imagepng($canvas, null, 6);
                    $extension = 'png';
                    $mime = 'image/png';
                } elseif (function_exists('imagewebp')) {
                    $encoded = imagewebp($canvas, null, self::WEBP_QUALITY);
                    $extension = 'webp';
                    $mime = 'image/webp';
                } else {
                    $encoded = imagejpeg($canvas, null, self::WEBP_QUALITY);
                    $extension = 'jpg';
                    $mime = 'image/jpeg';
                }
                $contents = ob_get_clean();

                if (! $encoded || $contents === false || $contents === '') {
                    throw new RuntimeException('Gagal mengenkode ulang gambar.');
                }

                return [
                    'contents' => $contents,
                    'extension' => $extension,
                    'mime' => $mime,
                ];
            } finally {
                imagedestroy($canvas);
            }
        } finally {
            imagedestroy($source);
        }
    }
}
