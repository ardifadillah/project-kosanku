<?php

namespace App\Services;

use App\Models\Penghuni;
use App\Models\Tagihan;
use App\Support\Nominal;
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
        return $this->statusLengkap($jumlah, $dibayar, null)['status'];
    }

    /**
     * Satu sumber kebenaran untuk status tagihan bulanan.
     *
     * "Dibayar" hanya boleh berasal dari pembayaran terverifikasi (status lunas)
     * yang cocok dengan penghuni + bulan tagihan yang sama.
     *
     * @return array{
     *     status: string,
     *     status_badge: string,
     *     terlambat: bool,
     *     hari_telat: int
     * }
     */
    public function statusLengkap(float $jumlah, float $dibayar, ?Carbon $jatuhTempo): array
    {
        // Selisih pembulatan di bawah toleransi dianggap lunas.
        $sisa = Nominal::sisa($jumlah, $dibayar);
        $hariIni = now()->startOfDay();
        $tanggalJatuhTempo = $jatuhTempo?->copy()->startOfDay();
        $terlambat = $sisa > 0.0
            && $tanggalJatuhTempo !== null
            && $tanggalJatuhTempo->lt($hariIni);
        $belumJatuhTempo = $sisa > 0.0
            && $tanggalJatuhTempo !== null
            && $tanggalJatuhTempo->gt($hariIni);
        $hariTelat = $terlambat
            ? (int) abs($tanggalJatuhTempo->diffInDays($hariIni))
            : 0;

        if ($sisa <= 0.0) {
            return [
                'status' => 'Lunas',
                'status_badge' => 'badge-success',
                'terlambat' => false,
                'hari_telat' => 0,
            ];
        }

        if ($terlambat) {
            return [
                'status' => 'Menunggak',
                'status_badge' => 'badge-danger',
                'terlambat' => true,
                'hari_telat' => $hariTelat,
            ];
        }

        if ($dibayar > Nominal::TOLERANSI) {
            return [
                'status' => 'Sebagian',
                'status_badge' => 'badge-warning',
                'terlambat' => false,
                'hari_telat' => 0,
            ];
        }

        // Tagihan sudah dibuat tetapi jatuh temponya belum tiba.
        if ($belumJatuhTempo) {
            return [
                'status' => 'Belum jatuh tempo',
                'status_badge' => 'badge-info',
                'terlambat' => false,
                'hari_telat' => 0,
            ];
        }

        // Tagihan yang belum dibayar pada/lewat jatuh tempo ditandai merah.
        return [
            'status' => 'Belum Bayar',
            'status_badge' => 'badge-danger',
            'terlambat' => false,
            'hari_telat' => 0,
        ];
    }

    /**
     * Hitung rincian tagihan dari total pembayaran terverifikasi.
     *
     * @return array{
     *     jumlah: float,
     *     dibayar: float,
     *     sisa: float,
     *     status: string,
     *     status_badge: string,
     *     terlambat: bool,
     *     hari_telat: int
     * }
     */
    public function rincian(Tagihan $tagihan, float $dibayarTerverifikasi): array
    {
        $jumlah = (float) $tagihan->jumlah;
        $dibayar = min($jumlah, max(0.0, $dibayarTerverifikasi));
        $sisa = Nominal::sisa($jumlah, $dibayar);
        $status = $this->statusLengkap($jumlah, $dibayar, $tagihan->jatuh_tempo);

        return [
            'jumlah' => $jumlah,
            'dibayar' => $dibayar,
            'sisa' => $sisa,
            ...$status,
        ];
    }
}
