<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $penghuni_id
 * @property int|null $pembayaran_id
 * @property int|null $admin_id
 * @property string $judul
 * @property string $pesan
 * @property string|null $jumlah
 * @property string|null $kode_transaksi
 * @property string|null $periode
 * @property Carbon|null $dibaca_pada
 * @property-read Penghuni $penghuni
 * @property-read Pembayaran|null $pembayaran
 * @property-read User|null $admin
 */
class NotifikasiPenghuni extends Model
{
    protected $table = 'notifikasi_penghunis';

    protected $fillable = [
        'penghuni_id',
        'pembayaran_id',
        'admin_id',
        'judul',
        'pesan',
        'jumlah',
        'kode_transaksi',
        'periode',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'dibaca_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Penghuni, $this>
     */
    public function penghuni(): BelongsTo
    {
        return $this->belongsTo(Penghuni::class);
    }

    /**
     * @return BelongsTo<Pembayaran, $this>
     */
    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
