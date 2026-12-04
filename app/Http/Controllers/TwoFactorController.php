<?php

namespace App\Http\Controllers;

use App\Models\AuthLog;
use App\Models\User;
use App\Services\SesiTunggalService;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(
        private TwoFactorService $twoFactor,
        private SesiTunggalService $sesiTunggal
    ) {}

    /**
     * Form pengaktifan 2FA: tampilkan rahasia sekali agar dipindai/dimasuk-
     * kan ke aplikasi authenticator, lalu verifikasi dengan kode OTP.
     */
    public function setup(Request $request): View|RedirectResponse
    {
        $user = $this->user($request);

        if ($this->twoFactor->sudahAktif($user)) {
            return redirect()
                ->route('akun.edit')
                ->with('error', 'Autentikasi dua faktor sudah aktif.');
        }

        $rahasia = $request->session()->get('two_factor.pending_secret');

        if (! is_string($rahasia) || $rahasia === '') {
            $rahasia = $this->twoFactor->buatRahasia();
            $request->session()->put('two_factor.pending_secret', $rahasia);
        }

        return view('two-factor.setup', [
            'rahasia' => $rahasia,
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $rahasia = $request->session()->get('two_factor.pending_secret');
        $rahasia = is_string($rahasia) ? $rahasia : '';

        if ($rahasia === '') {
            return redirect()
                ->route('two-factor.setup')
                ->with('error', 'Sesi pengaturan dua faktor berakhir. Silakan ulangi.');
        }

        $data = $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
        ]);

        if (! $this->twoFactor->verifikasi($rahasia, $data['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Kode tidak valid. Pastikan waktu perangkat sudah tepat.',
            ]);
        }

        $kodePemulihan = $this->twoFactor->buatKodePemulihan();

        $this->twoFactor->aktifkan($user, $rahasia, $kodePemulihan);

        $request->session()->forget('two_factor.pending_secret');
        $request->session()->flash('two_factor.recovery_codes', $kodePemulihan);

        return redirect()
            ->route('akun.edit')
            ->with('success', 'Autentikasi dua faktor berhasil diaktifkan. Simpan kode pemulihan Anda.');
    }

    /**
     * Nonaktifkan 2FA hanya dengan password akun + kode 2FA/kode pemulihan.
     */
    public function disable(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'code' => ['required', 'string'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini salah.',
            'code.required' => 'Kode verifikasi wajib diisi.',
        ]);

        $rahasia = $this->twoFactor->rahasiaTersimpan($user);
        $valid = $rahasia !== null
            && $this->twoFactor->verifikasi($rahasia, $data['code']);

        if (! $valid) {
            $valid = $this->twoFactor->pakaiKodePemulihan($user, $data['code']);
        }

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => 'Kode dua faktor tidak valid.',
            ]);
        }

        $this->twoFactor->nonaktifkan($user);

        return redirect()
            ->route('akun.edit')
            ->with('success', 'Autentikasi dua faktor berhasil dinonaktifkan.');
    }

    /**
     * Halaman tantangan setelah password benar tetapi akun memakai 2FA.
     */
    public function challenge(Request $request): View|RedirectResponse
    {
        if ($request->user() instanceof User) {
            return redirect()->route($this->dashboard($request->user()));
        }

        $user = $this->userChallenged($request);

        if (! $user) {
            return redirect()
                ->route('login')
                ->with('error', 'Sesi verifikasi dua faktor tidak ditemukan. Silakan masuk lagi.');
        }

        return view('two-factor.challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $user = $this->userChallenged($request);

        if (! $user) {
            return redirect()
                ->route('login')
                ->with('error', 'Sesi verifikasi dua faktor tidak ditemukan. Silakan masuk lagi.');
        }

        $data = $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
        ]);

        $rahasia = $this->twoFactor->rahasiaTersimpan($user);
        $langkah = null;
        $valid = false;

        if ($rahasia !== null && $this->twoFactor->verifikasi($rahasia, $data['code'], $langkah)) {
            // Tolak kode yang sama dipakai ulang dalam langkah waktu yang sama.
            if ($request->session()->get('two_factor.last_step') !== $langkah) {
                $valid = true;
                $request->session()->put('two_factor.last_step', $langkah);
            }
        }

        if (! $valid) {
            $valid = $this->twoFactor->pakaiKodePemulihan($user, $data['code']);
        }

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => 'Kode tidak valid atau sudah dipakai.',
            ]);
        }

        $remember = (bool) $request->session()->get('two_factor.remember', false);
        $intended = $request->session()->pull('two_factor.intended', null);

        Auth::loginUsingId($user->id, $remember);

        if (is_string($intended) && $intended !== '') {
            $request->session()->put('url.intended', $intended);
        }

        AuthLog::catat($request, true, $user->email, (int) $user->id);

        $request->session()->forget([
            'two_factor.user_id',
            'two_factor.remember',
            'two_factor.last_step',
        ]);
        $request->session()->regenerate();

        // Baru setelah OTP valid sesi dianggap login aktif dan mengambil alih
        // sesi perangkat lain.
        $this->sesiTunggal->mulai($request, $user);

        $pesan = 'Halo, selamat datang '.$user->name.'!';
        $request->session()->flash('success', $pesan);
        $request->session()->flash('login_welcome', $pesan);

        return redirect()->intended(route($this->dashboard($user)));
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }

    private function userChallenged(Request $request): ?User
    {
        $id = $request->session()->get('two_factor.user_id');

        if (! is_numeric($id)) {
            return null;
        }

        return User::find((int) $id);
    }

    private function dashboard(User $user): string
    {
        return $user->role === 'admin'
            ? 'admin.dashboard'
            : 'penghuni.dashboard';
    }
}
