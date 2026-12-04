<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $nomor_kamar
 * @property string $harga
 * @property string $status
 * @property array<int, string>|null $fasilitas
 * @property string|null $deskripsi
 * @property string|null $foto
 */
class Room extends Model
{
    protected $fillable = [
        'nomor_kamar',
        'harga',
        'status',
        'fasilitas',
        'deskripsi',
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'fasilitas' => 'array',
            'harga' => 'decimal:2',
        ];
    }

    /**
     * Seluruh penghuni yang pernah menempati kamar ini.
     *
     * @return HasMany<Penghuni, $this>
     */
    public function penghunis(): HasMany
    {
        return $this->hasMany(Penghuni::class);
    }

    /**
     * Penghuni yang saat ini masih aktif di kamar ini.
     *
     * @return HasOne<Penghuni, $this>
     */
    public function penghuniAktif(): HasOne
    {
        return $this->hasOne(Penghuni::class)->where('status', 'aktif');
    }
}
