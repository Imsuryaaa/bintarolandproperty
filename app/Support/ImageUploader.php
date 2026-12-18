<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Spatie\Image\Image;

/**
 * Simpan gambar upload sebagai WebP (maks. lebar tertentu) di folder public.
 *
 * Urutan driver:
 * 1. Spatie Image — handle EXIF, color profile, resize berkualitas.
 * 2. GD native — jika Spatie tidak tersedia/gagal.
 * 3. File original — last resort.
 */
class ImageUploader
{
    /**
     * Buat versi kecil (WebP) dari gambar yang sudah ada, untuk kartu & daftar.
     * Tidak memperbesar gambar yang lebih kecil dari $width.
     */
    public static function makeThumbnail(string $source, string $target, int $width = 640, int $quality = 75): void
    {
        $dir = dirname($target);
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $src = @imagecreatefromstring((string) file_get_contents($source));
        if ($src === false) {
            throw new \RuntimeException("Gambar tidak bisa dibaca: {$source}");
        }

        // Foto JPG lama dari HP: ikuti orientasi EXIF seperti yang dilakukan browser
        if (preg_match('/\.jpe?g$/i', $source) && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($source)['Orientation'] ?? null;
            $src = match ($orientation) {
                3 => imagerotate($src, 180, 0),
                6 => imagerotate($src, -90, 0),
                8 => imagerotate($src, 90, 0),
                default => $src,
            };
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $newW = min($width, $w);
        $newH = (int) round($h * $newW / $w);

        $dst = imagecreatetruecolor($newW, $newH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

        // Tulis ke file sementara lalu rename, agar request bersamaan tidak membaca file setengah jadi
        $tmp = $target . '.' . uniqid('', true) . '.tmp';
        imagewebp($dst, $tmp, $quality);
        imagedestroy($src);
        imagedestroy($dst);
        rename($tmp, $target);
    }

    /**
     * @param  string  $directory  Path absolut folder tujuan
     * @return string  Nama file yang tersimpan (tanpa folder)
     */
    public static function storeAsWebp(UploadedFile $file, string $directory, int $maxWidth = 1600, int $quality = 82): string
    {
        if (! File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $uuid     = (string) Str::uuid();
        $filename = $uuid . '.webp';
        $destPath = $directory . '/' . $filename;

        // ── Driver 1: Spatie Image ─────────────────────────────────────────────
        if (class_exists(Image::class)) {
            try {
                Image::load($file->getRealPath())
                    ->width($maxWidth)
                    ->quality($quality)
                    ->save($destPath);

                return $filename;
            } catch (\Throwable $e) {
                if (File::exists($destPath)) {
                    File::delete($destPath);
                }
            }
        }

        // ── Driver 2: GD native ────────────────────────────────────────────────
        if (function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
            try {
                $srcImage = @imagecreatefromstring(file_get_contents($file->getRealPath()));

                if ($srcImage !== false) {
                    // Koreksi orientasi EXIF (penting untuk foto dari HP)
                    if (in_array($file->getMimeType(), ['image/jpeg', 'image/jpg']) && function_exists('exif_read_data')) {
                        $exif = @exif_read_data($file->getRealPath());
                        switch ($exif['Orientation'] ?? null) {
                            case 3: $srcImage = imagerotate($srcImage, 180, 0); break;
                            case 6: $srcImage = imagerotate($srcImage, -90, 0); break;
                            case 8: $srcImage = imagerotate($srcImage, 90, 0);  break;
                        }
                    }

                    $origW = imagesx($srcImage);
                    $origH = imagesy($srcImage);

                    if ($origW > $maxWidth) {
                        $newW    = $maxWidth;
                        $newH    = (int) round($origH * ($maxWidth / $origW));
                        $resized = imagecreatetruecolor($newW, $newH);

                        imagealphablending($resized, false);
                        imagesavealpha($resized, true);
                        $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
                        imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
                        imagealphablending($resized, true);

                        imagecopyresampled($resized, $srcImage, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
                        imagedestroy($srcImage);
                        $srcImage = $resized;
                    }

                    imagewebp($srcImage, $destPath, $quality);
                    imagedestroy($srcImage);

                    return $filename;
                }
            } catch (\Throwable $e) {
                // Fall through ke simpan original
            }
        }

        // ── Driver 3: Simpan file original ────────────────────────────────────
        $origFilename = $uuid . '.' . $file->extension();
        $file->move($directory, $origFilename);

        return $origFilename;
    }
}
