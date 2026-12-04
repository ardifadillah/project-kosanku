<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Menyusun label "lama nunggak" dari tanggal jatuh tempo.
 * Dipakai bersama oleh dashboard admin dan Ringkasan Tagihan agar
 * perhitungannya identik.
 */
class StatusTempo
{
    /**
     * @return array{label: string, badge: string, telat: bool, hari: int}
     */
    public static function label(?Carbon $jatuhTempo): array
    {
        if ($jatuhTempo === null) {
            return [
                'label' => 'Belum ditentukan',
                'badge' => 'badge-warning',
                'telat' => false,
                'hari' => 0,
            ];
        }

        $hariIni = now()->startOfDay();
        $tenggat = $jatuhTempo->copy()->startOfDay();
        $telat = $tenggat->lt($hariIni);
        // Carbon 3 mengembalikan nilai bertanda (negatif untuk tanggal depan).
        $hari = (int) abs($tenggat->diffInDays($hariIni));

        return [
            'label' => $hari.' '.($telat ? 'hari telat' : 'hari lagi'),
            'badge' => $telat ? 'badge-danger' : 'badge-success',
            'telat' => $telat,
            'hari' => $hari,
        ];
    }
}
