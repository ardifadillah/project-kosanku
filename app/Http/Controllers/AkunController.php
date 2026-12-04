<?php

namespace App\Http\Controllers;

use App\Models\Penghuni;
use App\Models\User;
use App\Notifications\EmailBerubah;
use App\Notifications\VerifikasiEmailBaru;
use App\Support\BatasToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class AkunController extends Controller
{
    /** Masa berlaku link konfirmasi email baru (menit). */
    private const MASA_BERLAKU_EMAIL = 15;

    /**
     * Halaman pengaturan akun untuk admin maupun penghuni.
     */
    public function edit(Request $request): View
    {
        $user = $this->pengguna($request);

        $penghuni = $user->role === 'penghuni'
            ? Penghuni::with('room')->where('user_id', $user->id)->first()
            : null;

        return view('akun.edit', [
            'user' => $user,
            'penghuni' => $penghuni,
            'layout' => $user->role === 'admin'
                ? 'layouts.admin'
                : 'layouts.penghuni',
        ]);
    }

    /**
     * Meminta perubahan email. Email TIDAK langsung diganti: link
     * konfirmasi dikirim ke alamat baru lebih dulu.
     */
    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $this->pengguna($request);

        $data = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'current_password' => ['required', 'current_password'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah dipakai akun lain.',
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini salah.',
        ]);

        if ($data['email'] === $user->email) {
            return redirect()
                ->route('akun.edit')
                ->with('success', 'Email tidak berubah.');
        }

        $kunci = BatasToken::kunci('ubah-email', (string) $user->id);

        if (BatasToken::tercapai($kunci)) {
            return redirect()
                ->route('akun.edit')
                ->with('error', BatasToken::pesan());
        }

        $token = Str::random(64);

        $user->forceFill([
            'pending_email' => $data['email'],
            'pending_email_token' => hash('sha256', $token),
            'pending_email_expires_at' => now()->addMinutes(self::MASA_BERLAKU_EMAIL),
        ])->save();

        try {
            Notification::route('mail', $data['email'])
                ->notify(new VerifikasiEmailBaru($token, $data['email']));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('akun.edit')
                ->with('error', 'Link konfirmasi gagal dikirim. Periksa konfigurasi email lalu coba lagi.');
        }

        BatasToken::catat($kunci);

        return redirect()
            ->route('akun.edit')
            ->with(
                'success',
                'Link konfirmasi sudah dikirim ke '.$data['email'].'. Link berlaku 15 menit; buka link lalu masukkan password akun untuk mengaktifkan email baru.'
            );
    }

    /**
     * Membuka link konfirmasi: hanya menampilkan form verifikasi password.
     * Email login BELUM berubah sampai password akun dikirim lewat POST.
     */
    public function konfirmasiEmail(Request $request, string $token): View|RedirectResponse
    {
        $user = $this->userDariToken($request, $token);

        if (! $user) {
            return $this->tolakKonfirmasi($request, 'Kode konfirmasi tidak valid.');
        }

        if (! $this->tokenMasihBerlaku($user)) {
            return $this->tolakKonfirmasi(
                $request,
                'Kode konfirmasi sudah kedaluwarsa. Silakan ajukan perubahan email lagi.'
            );
        }

        $authUser = $request->user();

        if (! $authUser instanceof User) {
            return redirect()->guest(route('login'))
                ->with('success', 'Masuk ke akun Anda untuk mengonfirmasi perubahan email.');
        }

        if ($authUser->id !== $user->id) {
            return $this->tolakKonfirmasi($request, 'Kode konfirmasi tidak valid.');
        }

        return view('akun.konfirmasi-email', [
            'token' => $token,
            'email' => (string) $user->pending_email,
        ]);
    }

    /**
     * Menyelesaikan perubahan email setelah password akun terverifikasi.
     * Token dihapus saat berhasil => hanya bisa dipakai satu kali.
     */
    public function prosesKonfirmasiEmail(Request $request, string $token): RedirectResponse
    {
        $user = $this->userDariToken($request, $token);

        if (! $user) {
            return $this->tolakKonfirmasi($request, 'Kode konfirmasi tidak valid.');
        }

        if (! $this->tokenMasihBerlaku($user)) {
            return $this->tolakKonfirmasi(
                $request,
                'Kode konfirmasi sudah kedaluwarsa. Silakan ajukan perubahan email lagi.'
            );
        }

        $authUser = $request->user();

        if (! $authUser instanceof User || $authUser->id !== $user->id) {
            return $this->tolakKonfirmasi($request, 'Kode konfirmasi tidak valid.');
        }

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini salah.',
        ]);

        $emailBaru = (string) $user->pending_email;

        if (User::where('email', $emailBaru)->whereKeyNot($user->id)->exists()) {
            return $this->tolakKonfirmasi(
                $request,
                'Email tersebut sudah dipakai akun lain. Silakan ajukan email lain.'
            );
        }

        $emailLama = $user->email;

        $user->forceFill([
            'email' => $emailBaru,
            'email_verified_at' => now(),
            'pending_email' => null,
            'pending_email_token' => null,
            'pending_email_expires_at' => null,
        ])->save();

        try {
            Notification::route('mail', $emailLama)
                ->notify(new EmailBerubah($emailBaru));
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()
            ->route('akun.edit')
            ->with(
                'success',
                'Email berhasil diperbarui menjadi '.$emailBaru.'. Gunakan email baru untuk masuk.'
            );
    }

    /**
     * Cari pemilik token. Token disimpan sebagai hash SHA-256, sehingga
     * pencocokan dilakukan dengan hash yang sama (bukan token mentah).
     */
    private function userDariToken(Request $request, string $token): ?User
    {
        $user = User::where('pending_email_token', hash('sha256', $token))->first();

        if (! $user) {
            return null;
        }

        $email = $request->input('email') ?? $request->query('email');
        $email = is_string($email) ? $email : '';

        if ($email !== '' && ! hash_equals((string) $user->pending_email, $email)) {
            return null;
        }

        return $user;
    }

    private function tokenMasihBerlaku(User $user): bool
    {
        return $user->pending_email !== null
            && $user->pending_email_expires_at !== null
            && $user->pending_email_expires_at->isFuture();
    }

    /**
     * Kode tidak valid: pengguna yang sudah login dikembalikan ke dashboard,
     * sedangkan tamu diarahkan ke halaman login.
     */
    private function tolakKonfirmasi(Request $request, string $pesan): RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            return redirect()
                ->route($user->role === 'admin' ? 'admin.dashboard' : 'penghuni.dashboard')
                ->with('error', $pesan);
        }

        return redirect()->route('login')->with('error', $pesan);
    }

    /**
     * Kirim link reset password (token) ke email akun yang sedang login.
     * Password tidak pernah diubah langsung dari halaman ini.
     */
    public function kirimLinkReset(Request $request): RedirectResponse
    {
        $user = $this->pengguna($request);

        $kunci = BatasToken::kunci('reset-password', $user->email);

        if (BatasToken::tercapai($kunci)) {
            return redirect()
                ->route('akun.edit')
                ->with('error', BatasToken::pesan());
        }

        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            BatasToken::catat($kunci);

            return redirect()
                ->route('akun.edit')
                ->with(
                    'success',
                    'Link reset password sudah dikirim ke '.$user->email.'. Link berlaku 15 menit. Periksa inbox atau folder spam.'
                );
        }

        return redirect()
            ->route('akun.edit')
            ->with('error', $this->pesanStatus($status));
    }

    private function pengguna(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }

    private function pesanStatus(string $status): string
    {
        return match ($status) {
            Password::INVALID_USER => 'Email akun tidak terdaftar.',
            Password::RESET_THROTTLED => 'Terlalu banyak permintaan. Coba lagi beberapa saat lagi.',
            default => 'Gagal mengirim link reset password. Silakan coba lagi.',
        };
    }
}
