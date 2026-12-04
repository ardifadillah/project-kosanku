<?php

namespace App\Support;

class Rupiah
{
    /**
     * Format rupiah ringkas untuk label grafik.
     * Contoh: 1250000 => "Rp 1,3 jt", 800000 => "Rp 800 rb".
     */
    public static function singkat(float|int $nilai): string
    {
        $nilai = (float) $nilai;

        if ($nilai >= 1_000_000_000) {
            return 'Rp '.number_format($nilai / 1_000_000_000, 1, ',', '.').' M';
        }

        if ($nilai >= 1_000_000) {
            return 'Rp '.number_format($nilai / 1_000_000, 1, ',', '.').' jt';
        }

        if ($nilai >= 1_000) {
            return 'Rp '.number_format($nilai / 1_000, 0, ',', '.').' rb';
        }

        return 'Rp '.number_format($nilai, 0, ',', '.');
    }
}
