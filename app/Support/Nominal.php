<?php

namespace App\Support;

/**
 * Aturan pembulatan dan toleransi nominal rupiah.
 *
 * Nominal disimpan sebagai decimal(15,2), tetapi pembayaran transfer nyata
 * selalu dalam rupiah bulat. Selisih di bawah setengah rupiah adalah noise
 * pembulatan (mis. 799.999,92 untuk tagihan Rp 800.000) dan tidak boleh
 * membuat tagihan dianggap menunggak.
 */
class Nominal
{
    /**
     * Toleransi selisih (dalam rupiah) yang masih dianggap sama.
     */
    public const TOLERANSI = 0.5;

    /**
     * Apakah nominal sudah dianggap membayar penuh sebuah tagihan?
     */
    public static function lunas(float $jumlah, float $dibayar): bool
    {
        return $dibayar >= $jumlah - self::TOLERANSI;
    }

    /**
     * Sisa tagihan; selisih di bawah toleransi dianggap nol.
     */
    public static function sisa(float $jumlah, float $dibayar): float
    {
        $sisa = $jumlah - $dibayar;

        return $sisa <= self::TOLERANSI ? 0.0 : $sisa;
    }

    /**
     * Apakah dua nominal dianggap sama (untuk deteksi koreksi nominal)?
     */
    public static function sama(float $a, float $b): bool
    {
        return abs($a - $b) <= self::TOLERANSI;
    }
}
