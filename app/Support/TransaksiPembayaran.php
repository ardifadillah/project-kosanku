<?php

namespace App\Support;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Satu baris transaksi pembayaran yang sudah digabung per kode transaksi.
 */
final class TransaksiPembayaran
{
    /**
     * @param  Collection<int, Pembayaran>  $rincian
     */
    public function __construct(
        public int $id,
        public ?string $kode_transaksi,
        public ?Penghuni $penghuni,
        public ?Carbon $tanggal_bayar,
        public string $periode,
        public int $jumlah_bulan,
        public float $total,
        public float $total_dihitung,
        public string $metode,
        public string $metode_label,
        public string $metode_badge,
        public ?string $catatan,
        public string $status,
        public string $status_label,
        public string $status_badge,
        /** @var array<int, string> Label bulan tiap alokasi, mis. ['Jan 2026', 'Feb 2026'] */
        public array $bulan_labels,
        public Collection $rincian,
    ) {}
}
