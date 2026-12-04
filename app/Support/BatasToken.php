<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Pembatas permintaan token (reset password & konfirmasi email).
 *
 * Setiap jenis token dibatasi maksimal 3 permintaan per hari per
 * identitas (email atau ID user).
 */
final class BatasToken
{
    public const MAKS_PER_HARI = 3;

    private const SATU_HARI = 86400;

    public static function kunci(string $jenis, string $identitas): string
    {
        return 'token|'.$jenis.'|'.mb_strtolower($identitas);
    }

    public static function tercapai(string $kunci): bool
    {
        return RateLimiter::tooManyAttempts($kunci, self::MAKS_PER_HARI);
    }

    public static function catat(string $kunci): void
    {
        RateLimiter::hit($kunci, self::SATU_HARI);
    }

    public static function sisaDetik(string $kunci): int
    {
        return RateLimiter::availableIn($kunci);
    }

    public static function pesan(): string
    {
        return 'Batas '.self::MAKS_PER_HARI.' permintaan token per hari sudah tercapai. Silakan coba lagi besok.';
    }
}
