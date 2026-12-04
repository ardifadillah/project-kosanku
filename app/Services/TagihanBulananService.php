<?php

namespace App\Services;

use App\Models\Penghuni;
use App\Models\Tagihan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TagihanBulananService
{
    /**
     * Buat tagihan bulanan untuk seluruh penghuni aktif yang belum punya
     * tagihan pada bulan tersebut.
     *
     * @return array{dibuat: int, dilewati: int, tanpa_harga: int}
     */
    public function buat(string $bulan, ?int $userId = null): array
    {
        $awalBulan = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();

        $dibuat = 0;
        $dilewati = 0;
        $tanpaHarga = 0;

        DB::transaction(function () use (
            $awalBulan,
            $akhirBulan,
            $userId,
            &$dibuat,
            &$dilewati,
            &$tanpaHarga
        ) {
            /** @var Collection<int, Penghuni> $penghunis */
            $penghunis = Penghuni::with('room')
                ->where('status', 'aktif')
                ->orderBy('nama')
                ->get();

            foreach ($penghunis as $penghuni) {
                if (
                    ! $penghuni->tanggal_masuk
                    || Carbon::parse($penghuni->tanggal_masuk)->startOfDay()->gt($akhirBulan)
                ) {
                    $dilewati++;

                    continue;
                }

                $harga = (float) ($penghuni->room?->harga ?? 0);

                if ($harga <= 0) {
                    $tanpaHarga++;

                    continue;
                }

                $tagihan = Tagihan::firstOrCreate(
                    [
                        'penghuni_id' => $penghuni->id,
                        'bulan' => $awalBulan->format('Y-m'),
                    ],
                    [
                        'jumlah' => $harga,
                        'jatuh_tempo' => $this->jatuhTempo($penghuni, $awalBulan),
                        'user_id' => $userId,
                    ]
                );

                if ($tagihan->wasRecentlyCreated) {
                    $dibuat++;
                } else {
                    $dilewati++;
                }
            }
        });

        return [
            'dibuat' => $dibuat,
            'dilewati' => $dilewati,
            'tanpa_harga' => $tanpaHarga,
        ];
    }

    /**
     * Jatuh tempo mengikuti tanggal masuk penghuni, dibatasi jumlah hari
     * pada bulan tagihan.
     */
    public function jatuhTempo(Penghuni $penghuni, Carbon $awalBulan): Carbon
    {
        $tanggalMasuk = Carbon::parse($penghuni->tanggal_masuk);
        $hari = min($tanggalMasuk->day, $awalBulan->daysInMonth);

        return $awalBulan->copy()->setDay($hari)->startOfDay();
    }

    /**
     * Status tagihan berdasarkan nominal dan jumlah yang sudah dibayar.
     */
    public function status(float $jumlah, float $dibayar): string
    {
        if ($dibayar >= $jumlah - 0.009) {
            return 'Lunas';
        }

        if ($dibayar > 0.009) {
            return 'Sebagian';
        }

        return 'Belum Bayar';
    }
}
