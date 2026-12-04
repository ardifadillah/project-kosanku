<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nama
 * @property string|null $no_wa
 * @property string|null $nik
 * @property string|null $foto_ktp
 * @property string|null $alamat
 * @property int|null $user_id
 * @property int|null $room_id
 * @property Carbon|null $tanggal_masuk
 * @property string $status
 * @property Carbon|null $tanggal_keluar
 * @property-read Room|null $room
 * @property-read User|null $user
 * @property-read Collection<int, Pembayaran> $pembayarans
 * @property-read Collection<int, KonfirmasiPembayaran> $konfirmasiPembayarans
 */
class Penghuni extends Model
{
    protected $table = 'penghunis';

    protected $fillable = [
        'nama',
        'no_wa',
        'nik',
        'foto_ktp',
        'alamat',
        'user_id',
        'room_id',
        'tanggal_masuk',
        'status',
        'tanggal_keluar',
    ];

    protected $casts = [
        'tanggal_masuk' => 'date',
        'tanggal_keluar' => 'date',
    ];

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Pembayaran, $this>
     */
    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    /**
     * @return HasMany<KonfirmasiPembayaran, $this>
     */
    public function konfirmasiPembayarans(): HasMany
    {
        return $this->hasMany(KonfirmasiPembayaran::class);
    }

    /**
     * @return HasMany<Tagihan, $this>
     */
    public function tagihans(): HasMany
    {
        return $this->hasMany(Tagihan::class);
    }

    /**
     * Tagihan pertama dari bulan `YYYY-mm` ke depan.
     */
    public function firstTagihanFrom(string $bulan): ?Tagihan
    {
        return $this->tagihans()
            ->where('bulan', '>=', $bulan)
            ->oldest('bulan')
            ->first();
    }
}
