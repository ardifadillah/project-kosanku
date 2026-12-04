<?php

use App\Http\Middleware\AuditTrail;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureSingleSession;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tolak request dengan header Host yang tidak dikenal
        // (mencegah host-header poisoning pada link reset password).
        $middleware->trustHosts(at: fn () => array_values(array_filter([
            'localhost',
            '127.0.0.1',
            '[::1]',
            parse_url((string) config('app.url'), PHP_URL_HOST),
        ])));

        // Trusted proxy: bila aplikasi di balik reverse proxy/load balancer,
        // isi TRUSTED_PROXIES di .env dengan IP proxy (boleh "*" hanya jika
        // proxy dikontrol penuh). Tanpa ini, IP klien & status HTTPS salah.
        $middleware->trustProxies(
            at: array_values(array_filter(array_map(
                'trim',
                explode(',', (string) env('TRUSTED_PROXIES', ''))
            ))),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );

        // Alias middleware otorisasi.
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'sesi.tunggal' => EnsureSingleSession::class,
        ]);

        // Header keamanan & audit trail untuk seluruh respons web.
        $middleware->web(append: [
            SecurityHeaders::class,
            AuditTrail::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
