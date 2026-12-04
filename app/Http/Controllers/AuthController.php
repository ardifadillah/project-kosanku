<?php

namespace App\Http\Controllers;

use App\Models\AuthLog;
use App\Models\User;
use App\Services\SesiTunggalService;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** Jumlah percobaan login sebelum dikunci sementara. */
    private const MAX_ATTEMPTS = 5;

    /** Durasi penguncian (detik). */
    private const DECAY_SECONDS = 60;

    public function __construct(
        private TwoFactorService $twoFactor,
        private SesiTunggalService $sesiTunggal
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $this->pastikanTidakTerlaluSering($request, $credentials['email']);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($this->throttleKey($request, $credentials['email']));

            /** @var User|null $user */
            $user = Auth::user();

            // Password benar, tetapi akun memakai 2FA: pengguna belum
            // dianggap login sebelum kode OTP terverifikasi.
            if ($user !== null && $this->twoFactor->sudahAktif($user)) {
                $intended = $request->session()->pull('url.intended', null);

                Auth::logout();

                $request->session()->regenerate();
                $request->session()->put('two_factor.user_id', $user->id);
                $request->session()->put('two_factor.remember', $request->boolean('remember'));
                $request->session()->forget('two_factor.last_step');

                if (is_string($intended) && $intended !== '') {
                    $request->session()->put('two_factor.intended', $intended);
                }

                return redirect()->route('two-factor.challenge');
            }

            $request->session()->regenerate();

            if ($user !== null) {
                // Login terbaru mengambil alih sesi; perangkat lama akan
                // dipaksa logout oleh middleware `sesi.tunggal`.
                $this->sesiTunggal->mulai($request, $user);
            }

            AuthLog::catat($request, true, $credentials['email'], Auth::id() !== null ? (int) Auth::id() : null);

            $request->session()->flash(
                'success',
                'Halo, selamat datang '.($user->name ?? 'Kawan').'!'
            );

            $request->session()->flash(
                'login_welcome',
                'Halo, selamat datang '.($user->name ?? 'Kawan').'!'
            );

            // Kembali ke halaman yang dituju sebelum login (mis. link
            // konfirmasi email), atau ke dashboard sesuai peran.
            if ($user?->role === 'admin') {
                return redirect()->intended(route('admin.dashboard'));
            }

            return redirect()->intended(route('penghuni.dashboard'));
        }

        RateLimiter::hit(
            $this->throttleKey($request, $credentials['email']),
            self::DECAY_SECONDS
        );

        AuthLog::catat($request, false, $credentials['email'], null);

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            // Rotasi token agar sesi lain yang masih hidup ikut tidak sah.
            $this->sesiTunggal->akhiri($request, $user);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Batasi percobaan login per kombinasi email + IP.
     */
    private function pastikanTidakTerlaluSering(Request $request, string $email): void
    {
        $key = $this->throttleKey($request, $email);

        if (! RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return;
        }

        $detik = RateLimiter::availableIn($key);

        AuthLog::catat($request, false, $email, null);

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik.",
        ]);
    }

    private function throttleKey(Request $request, string $email): string
    {
        return 'login|'.Str::lower($email).'|'.$request->ip();
    }
}
