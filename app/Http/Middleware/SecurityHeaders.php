<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua halaman web.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;

        // Halaman tidak boleh ditampilkan di dalam iframe situs lain (clickjacking)
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Browser tidak menebak-nebak tipe file (mencegah file upload dieksekusi sebagai skrip)
        $headers->set('X-Content-Type-Options', 'nosniff');
        // Alamat lengkap halaman tidak dikirim ke situs lain saat pengunjung mengklik link keluar
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Fitur perangkat yang tidak dipakai website dimatikan
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

        // HTTPS wajib selama setahun (hanya di production yang memakai https)
        if (str_starts_with((string) config('app.url'), 'https://')) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Panel admin: jangan diindeks mesin pencari dan jangan disimpan di cache browser
        if ($request->is('admin', 'admin/*')) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
            $headers->set('Cache-Control', 'no-store, private');
        }

        // Versi PHP tidak perlu diumumkan
        $headers->remove('X-Powered-By');
        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
