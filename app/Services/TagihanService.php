<?php

namespace App\Services;

use App\Models\KonfirmasiPembayaran;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Tagihan;
use App\Support\Nominal;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TagihanService
{
    /**
     * Hitung status dan tunggakan seorang penghuni berdasarkan riwayat pembayaran.
     *
     * @param  Collection<int, Pembayaran>  $riwayat
     * @param  Collection<string, float>|null  $tagihanPerBulan
     * @return array{
     *     harga: float,
     *     jatuh_tempo: Carbon|null,
     *     jumlah_tunggakan: float,
     *     status: string
     * }
     */
    public function ringkasan(
        Penghuni $penghuni,
        Collection $riwayat,
        ?Collection $tagihanPerBulan = null
    ): array {
        $hargaKamar = $penghuni->room ? (float) $penghuni->room->harga : 0.0;

        if (! $penghuni->tanggal_masuk || $hargaKamar <= 0) {
            return [
                'harga' => $hargaKamar,
                'jatuh_tempo' => null,
                'jumlah_tunggakan' => 0,
                'status' => 'Data belum lengkap',
            ];
        }

        /** @var Collection<string, float> $pembayaranPerBulan */
        $pembayaranPerBulan = $riwayat
            ->groupBy('bulan')
            ->map(fn (Collection $items): float => $items->reduce(
                fn (float $total, Pembayaran $pembayaran): float => $total + (float) $pembayaran->jumlah,
                0.0
            ));

        // Tagihan yang sudah dibuat memakai nominal snapshot.
        /** @var Collection<string, float> $tagihanPerBulan */
        $tagihanPerBulan ??= Tagihan::where('penghuni_id', $penghuni->id)
            ->pluck('jumlah', 'bulan');

        $tanggalMasuk = Carbon::parse($penghuni->tanggal_masuk);
        $hariIni = now()->startOfDay();

        $bulanBerjalan = max(
            0,
            (int) $tanggalMasuk->diffInMonths($hariIni)
        );

        $jumlahPeriode = max(24, $bulanBerjalan + 24);

        $jumlahTunggakan = 0;
        $jatuhTempoBerikutnya = null;
        $kelebihan = 0;
        $adaTagihanBelumJatuhTempo = false;

        for ($i = 0; $i < $jumlahPeriode; $i++) {
            $jatuhTempo = $tanggalMasuk
                ->copy()
                ->addMonthsNoOverflow($i)
                ->startOfDay();

            $bulan = $jatuhTempo->format('Y-m');

            $nominalBulan = (float) ($tagihanPerBulan->get($bulan) ?? $hargaKamar);

            $dibayar = (float) $pembayaranPerBulan->get($bulan, 0);

            // Kelebihan pembayaran dibawa ke periode selanjutnya.
            $uangTersedia = $dibayar + $kelebihan;

            $dibayarEfektif = min(
                $nominalBulan,
                $uangTersedia
            );

            $kelebihan = max(
                0,
                $uangTersedia - $nominalBulan
            );

            // Selisih pembulatan di bawah toleransi dianggap lunas.
            $sisaTagihan = Nominal::sisa($nominalBulan, $dibayarEfektif);

            if (
                $sisaTagihan > 0.0 &&
                $jatuhTempoBerikutnya === null
            ) {
                $jatuhTempoBerikutnya = $jatuhTempo->copy();
            }

            // Tagihan yang benar-benar sudah diterbitkan dan belum dibayar,
            // tetapi jatuh temponya masih di depan. Periode sintetis (tanpa
            // baris tagihans) tidak dihitung agar penghuni yang sudah lunas
            // tidak terus berstatus "Belum jatuh tempo".
            if (
                $sisaTagihan > 0.0 &&
                $jatuhTempo->gt($hariIni) &&
                $tagihanPerBulan->has($bulan)
            ) {
                $adaTagihanBelumJatuhTempo = true;
            }

            if ($jatuhTempo->lte($hariIni)) {
                $jumlahTunggakan += $sisaTagihan;
            }
        }

        if ($jatuhTempoBerikutnya === null) {
            $jatuhTempoBerikutnya = $tanggalMasuk
                ->copy()
                ->addMonthsNoOverflow($jumlahPeriode);
        }

        if ($jumlahTunggakan <= Nominal::TOLERANSI) {
            // Tidak ada tunggakan, tetapi masih ada tagihan terbit yang
            // belum jatuh tempo (mis. tagihan bulan depan).
            $status = $adaTagihanBelumJatuhTempo
                ? 'Belum jatuh tempo'
                : 'Lunas';
        } else {
            $batasToleransi = $jatuhTempoBerikutnya
                ->copy()
                ->addDays(3)
                ->endOfDay();

            $status = $hariIni->lte($batasToleransi)
                ? 'Masa toleransi'
                : 'Menunggak';
        }

        // Jika penghuni sudah mengunggah bukti transfer dan masih menunggu
        // verifikasi admin, jangan tampilkan Menunggak/Masa toleransi.
        // Status ini dipakai bersama oleh area penghuni dan area admin agar
        // tidak ada perbedaan status di antara halaman.
        if (
            $jumlahTunggakan > Nominal::TOLERANSI
            && $this->adaKonfirmasiMenunggu($penghuni)
        ) {
            $status = 'Menunggu verifikasi';
        }

        return [
            'harga' => $hargaKamar,
            'jatuh_tempo' => $jatuhTempoBerikutnya,
            'jumlah_tunggakan' => $jumlahTunggakan,
            'status' => $status,
        ];
    }

    /**
     * Apakah penghuni punya bukti transfer yang belum diverifikasi admin?
     */
    private function adaKonfirmasiMenunggu(Penghuni $penghuni): bool
    {
        if (! $penghuni->exists) {
            return false;
        }

        return KonfirmasiPembayaran::query()
            ->where('penghuni_id', $penghuni->id)
            ->where('status', 'menunggu')
            ->exists();
    }
}
