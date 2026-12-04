<?php

namespace App\Http\Controllers;

use App\Support\BatasToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    /**
     * Form meminta link reset password.
     */
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim link reset password ke email terdaftar (Gmail penghuni/admin).
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = $request->string('email')->toString();
        $kunci = BatasToken::kunci('reset-password', $email);

        if (BatasToken::tercapai($kunci)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => BatasToken::pesan()]);
        }

        $status = Password::sendResetLink($request->only('email'));

        // Anti-enumerasi: hasil untuk email yang tidak terdaftar dibuat
        // sama dengan email yang terdaftar.
        if ($status === Password::RESET_THROTTLED) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Terlalu banyak permintaan. Coba lagi beberapa saat lagi.',
                ]);
        }

        if ($status === Password::RESET_LINK_SENT) {
            BatasToken::catat($kunci);
        }

        return back()->with(
            'success',
            'Jika email tersebut terdaftar pada Kosanku, kami sudah mengirim link reset password yang berlaku 15 menit. Periksa inbox atau folder spam Anda.'
        );
    }

    /**
     * Form mengisi password baru dari link email.
     */
    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', old('email')),
        ]);
    }

    /**
     * Simpan password baru.
     */
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('success', 'Password berhasil diubah. Silakan masuk dengan password baru Anda.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => $this->pesanStatus(is_string($status) ? $status : '')]);
    }

    /**
     * Terjemahan pesan status broker password.
     */
    private function pesanStatus(string $status): string
    {
        return match ($status) {
            Password::INVALID_USER => 'Email tersebut tidak terdaftar pada akun Kosanku.',
            Password::INVALID_TOKEN => 'Token reset password tidak valid atau sudah kedaluwarsa.',
            Password::RESET_THROTTLED => 'Terlalu banyak permintaan. Coba lagi dalam beberapa saat.',
            default => 'Gagal mengirim link reset password. Silakan coba lagi.',
        };
    }
}
