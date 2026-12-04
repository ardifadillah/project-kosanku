<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/**
 * TOTP (RFC 6238) tanpa dependency eksternal.
 *
 * Rahasia disimpan terenkripsi memakai APP_KEY, kode pemulihan disimpan
 * sebagai hash password_hash sekali pakai.
 */
final class TwoFactorService
{
    /** Lama satu langkah waktu (detik). */
    private const STEP = 30;

    /** Jumlah digit kode OTP. */
    private const DIGITS = 6;

    /** Toleransi selisih langkah waktu (≈ ±30 detik). */
    private const WINDOW = 1;

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function buatRahasia(): string
    {
        return $this->base32Encode(random_bytes(20));
    }

    public function sudahAktif(User $user): bool
    {
        return $user->two_factor_enabled_at !== null
            && $this->rahasiaTersimpan($user) !== null;
    }

    public function rahasiaTersimpan(User $user): ?string
    {
        if (! $user->two_factor_secret) {
            return null;
        }

        try {
            $rahasia = decrypt($user->two_factor_secret);
        } catch (Throwable) {
            return null;
        }

        return is_string($rahasia) && $rahasia !== '' ? $rahasia : null;
    }

    /**
     * @param  array<int, string>  $kodePemulihan
     */
    public function aktifkan(User $user, string $rahasia, array $kodePemulihan): void
    {
        $user->forceFill([
            'two_factor_secret' => encrypt($rahasia),
            'two_factor_recovery_codes' => json_encode(array_map(
                fn (string $kode): string => Hash::make($kode),
                $kodePemulihan
            ), JSON_THROW_ON_ERROR),
            'two_factor_enabled_at' => now(),
        ])->save();
    }

    public function nonaktifkan(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_enabled_at' => null,
        ])->save();
    }

    /**
     * @return array<int, string>
     */
    public function buatKodePemulihan(int $jumlah = 8): array
    {
        return collect(range(1, $jumlah))
            ->map(fn (): string => strtoupper(Str::random(4).'-'.Str::random(4)))
            ->all();
    }

    /**
     * Kode OTP untuk langkah waktu tertentu (dipakai juga oleh test).
     */
    public function kode(string $rahasia, ?int $langkah = null): string
    {
        $langkah ??= (int) floor(time() / self::STEP);

        $counter = pack('N2', 0, $langkah);
        $hash = hash_hmac('sha1', $counter, $this->base32Decode($rahasia), true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $potongan = unpack('N', substr($hash, $offset, 4));
        $nilai = ($potongan === false ? 0 : $potongan[1]) & 0x7FFFFFFF;

        return str_pad(
            (string) ($nilai % (10 ** self::DIGITS)),
            self::DIGITS,
            '0',
            STR_PAD_LEFT
        );
    }

    /**
     * Verifikasi kode OTP dengan toleransi ±1 langkah. Mengembalikan
     * langkah yang cocok supaya pemakaian ulang bisa dicegah.
     */
    public function verifikasi(string $rahasia, string $kode, ?int &$langkahDipakai = null): bool
    {
        $kode = trim($kode);

        if (! preg_match('/^\d{6}$/', $kode)) {
            return false;
        }

        $sekarang = (int) floor(time() / self::STEP);

        for ($selisih = -self::WINDOW; $selisih <= self::WINDOW; $selisih++) {
            $langkah = $sekarang + $selisih;

            if (hash_equals($this->kode($rahasia, $langkah), $kode)) {
                $langkahDipakai = $langkah;

                return true;
            }
        }

        return false;
    }

    /**
     * Pakai salah satu kode pemulihan. Kode yang terpakai dihapus permanen.
     */
    public function pakaiKodePemulihan(User $user, string $kode): bool
    {
        $tersimpan = json_decode((string) $user->two_factor_recovery_codes, true);

        if (! is_array($tersimpan)) {
            return false;
        }

        $indeks = null;

        foreach ($tersimpan as $i => $hash) {
            if (is_string($hash) && Hash::check(trim($kode), $hash)) {
                $indeks = $i;
                break;
            }
        }

        if ($indeks === null) {
            return false;
        }

        unset($tersimpan[$indeks]);

        $user->forceFill([
            'two_factor_recovery_codes' => json_encode(array_values($tersimpan), JSON_THROW_ON_ERROR),
        ])->save();

        return true;
    }

    private function base32Encode(string $byte): string
    {
        $bit = '';

        foreach (str_split($byte) as $b) {
            $bit .= str_pad(decbin(ord($b)), 8, '0', STR_PAD_LEFT);
        }

        $hasil = '';

        foreach (str_split($bit, 5) as $potongan) {
            $hasil .= self::ALPHABET[(int) bindec(str_pad($potongan, 5, '0'))];
        }

        return $hasil;
    }

    private function base32Decode(string $rahasia): string
    {
        $rahasia = strtoupper(rtrim($rahasia, '='));
        $bit = '';

        foreach (str_split($rahasia) as $karakter) {
            $indeks = strpos(self::ALPHABET, $karakter);

            if ($indeks !== false) {
                $bit .= str_pad(decbin($indeks), 5, '0', STR_PAD_LEFT);
            }
        }

        $byte = '';

        foreach (str_split($bit, 8) as $potongan) {
            if (strlen($potongan) === 8) {
                $byte .= chr((int) bindec($potongan) & 0xFF);
            }
        }

        return $byte;
    }
}
