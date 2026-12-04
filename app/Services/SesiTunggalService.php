<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Mengelola satu sesi aktif per akun.
 *
 * Setiap login berhasil membuat token baru. Token disimpan sebagai hash di
 * `users.active_session_token`, sedangkan token mentah hanya disimpan di sesi
 * perangkat yang sedang login. Perangkat lain yang masih memakai token lama
 * akan dianggap tidak sah dan dipaksa logout.
 */
class SesiTunggalService
{
    /** Kunci session untuk token mentah perangkat. */
    public const KUNCI_SESI = 'sesi_aktif';

    /**
     * Tandai perangkat ini sebagai sesi aktif terbaru.
     */
    public function mulai(Request $request, User $user): void
    {
        $token = Str::random(64);

        $user->forceFill([
            'active_session_token' => $this->hash($token),
        ])->save();

        $request->session()->put(self::KUNCI_SESI, $token);
    }

    /**
     * Apakah sesi perangkat ini masih sesi aktif terbaru?
     *
     * Akun yang belum punya token (sesi lama sebelum fitur ini aktif)
     * dibiarkan tetap masuk agar tidak terjadi logout massal.
     */
    public function sesiSah(Request $request, User $user): bool
    {
        // Baca langsung dari database agar token yang baru dirotasi perangkat
        // lain langsung terdeteksi, bukan dari model yang mungkin masih cached.
        $tersimpan = (string) User::query()
            ->whereKey($user->getKey())
            ->value('active_session_token');

        if ($tersimpan === '') {
            return true;
        }

        $token = (string) $request->session()->get(self::KUNCI_SESI, '');

        return $token !== '' && hash_equals($tersimpan, $this->hash($token));
    }

    /**
     * Rotasi token saat logout agar sesi lain yang masih hidup ikut gugur.
     */
    public function akhiri(Request $request, User $user): void
    {
        $user->forceFill([
            'active_session_token' => $this->hash(Str::random(64)),
        ])->save();

        $request->session()->forget(self::KUNCI_SESI);
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
