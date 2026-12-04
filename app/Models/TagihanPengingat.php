<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $penghuni_id
 * @property int|null $tagihan_id
 * @property int|null $admin_id
 * @property float $jumlah
 * @property string $kanal
 * @property Carbon $waktu_kirim
 * @property string|null $keterangan
 * @property-read Penghuni $penghuni
 * @property-read User|null $admin
 */
class TagihanPengingat extends Model
{
    protected $table = 'tagihan_pengingats';

    protected $fillable = [
        'penghuni_id',
        'tagihan_id',
        'admin_id',
        'jumlah',
        'kanal',
        'waktu_kirim',
        'keterangan',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
        'waktu_kirim' => 'datetime',
    ];

    /**
     * @return BelongsTo<Penghuni, $this>
     */
    public function penghuni(): BelongsTo
    {
        return $this->belongsTo(Penghuni::class);
    }

    /**
     * @return BelongsTo<Tagihan, $this>
     */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
