<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SesiTunggalService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memaksa logout perangkat lama bila akun sudah login di perangkat lain.
 *
 * Dipasang setelah middleware `auth`, sehingga hanya berjalan untuk request
 * yang sudah terautentikasi.
 */
class EnsureSingleSession
{
    public function __construct(
        private SesiTunggalService $sesi
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $this->sesi->sesiSah($request, $user)) {
            // Bersihkan kredensial termasuk cookie remember-me agar perangkat
            // lama tidak otomatis login kembali.
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with(
                    'error',
                    'Akun sedang digunakan di perangkat lain. Silakan login kembali.'
                );
        }

        return $next($request);
    }
}
