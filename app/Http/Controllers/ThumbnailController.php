<?php

namespace App\Http\Controllers;

use App\Support\ImageUploader;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Thumbnail foto properti, dibuat saat pertama kali diminta.
 *
 * URL: /images/thumbs/{folder}/{nama}.webp
 * Route ini hanya terpanggil jika file belum ada. Setelah dibuat, file tersimpan di
 * public/images/thumbs/... dan permintaan berikutnya dilayani web server langsung.
 */
class ThumbnailController extends Controller
{
    private const WIDTH = 640;

    public function __invoke(string $folder, string $file): BinaryFileResponse
    {
        abort_unless(preg_match('/^[A-Za-z0-9_-]+$/', $folder), 404);
        abort_unless(preg_match('/^([A-Za-z0-9_-]+)\.webp$/', $file, $m), 404);

        // Foto asli bisa berekstensi webp/jpg/jpeg/png; thumbnail selalu webp
        $source = collect(['webp', 'jpg', 'jpeg', 'png'])
            ->map(fn ($ext) => public_path("images/properties/{$folder}/{$m[1]}.{$ext}"))
            ->first(fn ($path) => is_file($path));

        abort_unless($source, 404);

        $target = public_path("images/thumbs/{$folder}/{$file}");

        if (! is_file($target)) {
            ImageUploader::makeThumbnail($source, $target, self::WIDTH);
        }

        return response()->file($target, [
            'Content-Type'  => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
