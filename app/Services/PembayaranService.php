<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Tagihan;
use App\Support\Nominal;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PembayaranService
{
    /**
     * Mencatat pembayaran dan mengalokasikannya ke tagihan bulanan.
     *
     * @return string Kode transaksi yang dipakai untuk seluruh alokasi.
     */
    public function catat(
        Penghuni $penghuni,
        float $jumlah,
        string $tanggalBayar,
        ?string $catatan = null,
        ?string $kodeTransaksi = null,
        string $metode = 'manual'
    ): string {
        return DB::transaction(function () use (
            $penghuni,
            $jumlah,
            $tanggalBayar,
            $catatan,
            $kodeTransaksi,
            $metode
        ) {
            return $this->alokasikan(
                $penghuni,
                $jumlah,
                $tanggalBayar,
                $catatan,
                $kodeTransaksi,
                $metode
            );
        });
    }

    /**
     * Koreksi nominal satu transaksi tanpa mengubah kode transaksinya.
     * Alokasi lama dihapus lalu dialokasikan ulang mulai dari bulan pertama
     * transaksi tersebut, dengan catatan koreksi sebagai jejak audit.
     */
    public function koreksi(
        Pembayaran $pembayaran,
        float $jumlahBaru,
        string $tanggalBayar,
        ?string $catatan = null
    ): void {
        DB::transaction(function () use (
            $pembayaran,
            $jumlahBaru,
            $tanggalBayar,
            $catatan
        ) {
            $query = $pembayaran->kode_transaksi
                ? Pembayaran::where('kode_transaksi', $pembayaran->kode_transaksi)
                : Pembayaran::where('id', $pembayaran->id);

            /** @var Collection<int, Pembayaran> $baris */
            $baris = $query->orderBy('bulan')->get();

            if ($baris->isEmpty()) {
                return;
            }

            $pertama = $baris->first();
            $lama = (float) $baris->sum(
                fn (Pembayaran $item): float => (float) $item->jumlah
            );

            if (Nominal::sama($lama, $jumlahBaru)) {
                return;
            }

            $penghuni = Penghuni::findOrFail($pertama->penghuni_id);

            $baris->each->delete();

            $this->alokasikan(
                $penghuni,
                $jumlahBaru,
                $tanggalBayar,
                $catatan,
                $pertama->kode_transaksi,
                $pertama->metode ?: 'manual',
                $pertama->bulan
            );
        });
    }

    private function alokasikan(
        Penghuni $penghuni,
        float $jumlah,
        string $tanggalBayar,
        ?string $catatan,
        ?string $kodeTransaksi,
        string $metode,
        ?string $bulanMulai = null
    ): string {
        $hargaKamar = $penghuni->room ? (float) $penghuni->room->harga : 0.0;

        if ($hargaKamar <= 0) {
            throw ValidationException::withMessages([
                'penghuni_id' => 'Harga kamar belum tersedia atau masih nol.',
            ]);
        }

        if (! $penghuni->tanggal_masuk) {
            throw ValidationException::withMessages([
                'penghuni_id' => 'Tanggal masuk penghuni belum tersedia.',
            ]);
        }

        // Mengambil pembayaran yang sudah tercatat per bulan.
        /** @var Collection<string, float> $pembayaranPerBulan */
        $pembayaranPerBulan = Pembayaran::where('penghuni_id', $penghuni->id)
            ->where('status', 'lunas')
            ->get()
            ->groupBy('bulan')
            ->map(fn (Collection $items): float => $items->reduce(
                fn (float $total, Pembayaran $pembayaran): float => $total + (float) $pembayaran->jumlah,
                0.0
            ));

        $tanggalMasuk = $bulanMulai
            ? Carbon::parse($bulanMulai.'-01')->startOfMonth()
            : Carbon::parse($penghuni->tanggal_masuk);

        // Nominal tagihan yang sudah dibuat menjadi acuan (snapshot harga).
        /** @var Collection<string, float> $tagihanPerBulan */
        $tagihanPerBulan = Tagihan::where('penghuni_id', $penghuni->id)
            ->pluck('jumlah', 'bulan');

        $sisaUang = $jumlah;
        $kelebihanLama = 0;

        $kodeTransaksi ??= (string) Str::uuid();

        // Mengalokasikan pembayaran mulai dari tagihan tertua.
        for ($i = 0; $i < 1200 && $sisaUang > 0.009; $i++) {
            $bulan = $tanggalMasuk
                ->copy()
                ->addMonthsNoOverflow($i)
                ->format('Y-m');

            $nominalBulan = (float) ($tagihanPerBulan->get($bulan) ?? $hargaKamar);

            $sudahDibayar = (float) $pembayaranPerBulan->get($bulan, 0);

            // Kelebihan pembayaran bulan sebelumnya.
            $uangTersedia = $sudahDibayar + $kelebihanLama;

            $dibayarEfektif = min($nominalBulan, $uangTersedia);

            $kelebihanLama = max(0, $uangTersedia - $nominalBulan);

            $sisaTagihan = Nominal::sisa($nominalBulan, $dibayarEfektif);

            if ($sisaTagihan <= 0.0) {
                continue;
            }

            $alokasi = min($sisaUang, $sisaTagihan);

            Pembayaran::create([
                'kode_transaksi' => $kodeTransaksi,
                'penghuni_id' => $penghuni->id,
                'bulan' => $bulan,
                'jumlah' => $alokasi,
                'status' => 'lunas',
                'metode' => $metode,
                'tanggal_bayar' => $tanggalBayar,
                'catatan' => $catatan,
            ]);

            $sisaUang -= $alokasi;

            $pembayaranPerBulan->put($bulan, $sudahDibayar + $alokasi);
        }

        if ($sisaUang > 0.009) {
            throw ValidationException::withMessages([
                'jumlah' => 'Pembayaran melebihi batas periode yang dapat dialokasikan.',
            ]);
        }

        return $kodeTransaksi;
    }
}
