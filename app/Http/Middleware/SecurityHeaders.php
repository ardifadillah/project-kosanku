<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menambahkan header keamanan dasar pada setiap respons web.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Nonce unik per request untuk script/style inline yang masih ada.
        // Dibagikan ke Blade sebelum view dirender oleh controller.
        $nonce = base64_encode(random_bytes(16));
        View::share('cspNonce', $nonce);

        $response = $next($request);

        $headers = [
            // Cegah browser menebak MIME type (XSS via file upload).
            'X-Content-Type-Options' => 'nosniff',
            // Cegah halaman di-embed di iframe situs lain (clickjacking).
            'X-Frame-Options' => 'SAMEORIGIN',
            // Jangan bocorkan URL lengkap ke situs pihak ketiga.
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            // Matikan akses fitur perangkat yang tidak dipakai.
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            // Form WhatsApp dulu memakai target="_blank" + 302 ke wa.me yang
            // kadang menghasilkan tab putih. Form sekarang navigasi langsung,
            // tetapi izinkan popup yang masih sengaja dibuka (bukti/KTP).
            'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
            // Catatan: Chrome memblokir redirect 302 keluar setelah submit form
            // bila form-action hanya 'self' (tab berhenti di /kirim/{id}).
            // Tombol WhatsApp kini memakai fetch + window.open, tetapi domain
            // WhatsApp tetap diizinkan sebagai fallback tanpa JavaScript.
            // Aset dilokalkan. Script inline wajib bernonce; style inline
            // masih memakai unsafe-inline karena banyak atribut style=""
            // pada komponen UI (dicatat sebagai batasan yang diketahui).
            'Content-Security-Policy' => implode('; ', [
                "default-src 'self'",
                "base-uri 'self'",
                "frame-ancestors 'self'",
                "form-action 'self' https://wa.me https://*.whatsapp.com",
                "img-src 'self' data: blob:",
                "font-src 'self' data:",
                "style-src 'self' 'unsafe-inline' 'nonce-{$nonce}'",
                "script-src 'self' 'nonce-{$nonce}'",
                "object-src 'none'",
            ]),
        ];

        // HSTS hanya untuk koneksi HTTPS agar tidak mengunci akses localhost.
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
