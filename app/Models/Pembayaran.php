<?php

namespace App\Models;

use App\Support\TransaksiPembayaran;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string|null $kode_transaksi
 * @property int $penghuni_id
 * @property string $bulan
 * @property string $jumlah
 * @property string $status
 * @property string|null $metode
 * @property \Illuminate\Support\Carbon|null $tanggal_bayar
 * @property string|null $catatan
 * @property \Illuminate\Support\Carbon|null $voided_at
 * @property int|null $voided_by
 * @property string|null $void_keterangan
 * @property-read Penghuni|null $penghuni
 * @property-read User|null $voidedOleh
 * @property-read string $status_label
 * @property-read string $status_badge
 * @property-read string $bulan_label
 * @property-read string $metode_label
 * @property-read string $metode_badge
 */
class Pembayaran extends Model
{
    protected $table = 'pembayarans';

    protected $fillable = [
        'kode_transaksi',
        'penghuni_id',
        'bulan',
        'jumlah',
        'status',
        'metode',
        'tanggal_bayar',
        'catatan',
        'voided_at',
        'voided_by',
        'void_keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'tanggal_bayar' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    /**
     * Label bulan dalam bahasa Indonesia, contoh: Oktober 2026.
     *
     * @return Attribute<string, never>
     */
    protected function bulanLabel(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->bulan === '') {
                return '-';
            }

            $bulan = Carbon::createFromFormat('Y-m', $this->bulan);

            if (! $bulan instanceof Carbon) {
                return '-';
            }

            $bulan->locale('id');

            return $bulan->translatedFormat('F Y');
        });
    }

    /**
     * Label sumber pembayaran: Manual (dicatat admin) atau Online.
     *
     * @return Attribute<string, never>
     */
    protected function metodeLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->metode === 'online' ? 'Online' : 'Manual'
        );
    }

    /**
     * Kelas badge untuk sumber pembayaran.
     *
     * @return Attribute<string, never>
     */
    protected function metodeBadge(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->metode === 'online'
                ? 'badge-info'
                : 'badge-secondary'
        );
    }

    /**
     * Label status transaksi, termasuk status batal (void).
     *
     * @return Attribute<string, never>
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status) {
            'batal' => 'Batal',
            'belum_lunas' => 'Belum Lunas',
            default => 'Lunas',
        });
    }

    /**
     * @return Attribute<string, never>
     */
    protected function statusBadge(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status) {
            'batal' => 'badge-danger',
            'belum_lunas' => 'badge-warning',
            default => 'badge-success',
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voidedOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /**
     * Menggabungkan baris alokasi bulanan menjadi satu transaksi.
     *
     * Satu pembayaran dapat dialokasikan ke beberapa bulan, sehingga
     * ditampilkan sebagai satu baris riwayat agar tidak berulang.
     *
     * @param  Collection<int, Pembayaran>  $pembayarans
     * @return Collection<int, TransaksiPembayaran>
     */
    /**
     * @param  Collection<int, Pembayaran>  $pembayarans
     * @return Collection<int, TransaksiPembayaran>
     */
    public static function kelompokkanTransaksi(Collection $pembayarans): Collection
    {
        return $pembayarans
            ->groupBy(fn (Pembayaran $pembayaran): string => $pembayaran->kode_transaksi ?: 'lama-'.$pembayaran->id)
            ->map(function (Collection $baris): TransaksiPembayaran {
                /** @var Collection<int, Pembayaran> $baris */
                $baris = $baris->sortBy('bulan')->values();

                /** @var Pembayaran $pertama */
                $pertama = $baris->first();
                /** @var Pembayaran $terakhir */
                $terakhir = $baris->last();
                /** @var Pembayaran $terbaru */
                $terbaru = $baris->sortByDesc('tanggal_bayar')->first();

                $bulanAwal = self::labelBulan($pertama->bulan);
                $bulanAkhir = self::labelBulan($terakhir->bulan);

                $total = $baris->reduce(
                    fn (float $nilai, Pembayaran $item): float => $nilai + (float) $item->jumlah,
                    0.0
                );

                $status = $pertama->status ?: 'belum_lunas';

                return new TransaksiPembayaran(
                    id: $pertama->id,
                    kode_transaksi: $pertama->kode_transaksi,
                    penghuni: $pertama->penghuni,
                    tanggal_bayar: $terbaru->tanggal_bayar,
                    periode: $baris->count() === 1
                        ? $bulanAwal
                        : $bulanAwal.' – '.$bulanAkhir,
                    jumlah_bulan: $baris->count(),
                    total: $total,
                    total_dihitung: $status === 'batal' ? 0.0 : $total,
                    metode: $pertama->metode ?: 'manual',
                    metode_label: $pertama->metode_label,
                    metode_badge: $pertama->metode_badge,
                    catatan: $baris->first(
                        fn (Pembayaran $item): bool => filled($item->catatan)
                    )?->catatan,
                    status: $status,
                    status_label: $pertama->status_label,
                    status_badge: $pertama->status_badge,
                    bulan_labels: $baris
                        ->map(fn (Pembayaran $item): string => self::labelBulan($item->bulan))
                        ->values()
                        ->all(),
                    rincian: $baris,
                );
            })
            ->sortByDesc(
                fn (TransaksiPembayaran $transaksi): int => $transaksi->tanggal_bayar !== null
                    ? $transaksi->tanggal_bayar->getTimestamp()
                    : 0
            )
            ->values();
    }

    private static function labelBulan(?string $bulan): string
    {
        if ($bulan === null || $bulan === '') {
            return '-';
        }

        $tanggal = Carbon::createFromFormat('Y-m', $bulan);

        if (! $tanggal instanceof Carbon) {
            return '-';
        }

        $tanggal->locale('id');

        return $tanggal->translatedFormat('F Y');
    }

    /**
     * @return BelongsTo<Penghuni, $this>
     */
    public function penghuni(): BelongsTo
    {
        return $this->belongsTo(Penghuni::class);
    }
}
