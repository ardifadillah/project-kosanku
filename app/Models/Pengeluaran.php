<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $kategori
 * @property string $keterangan
 * @property string $jumlah
 * @property Carbon $tanggal
 * @property int|null $user_id
 * @property-read string $kategori_label
 * @property-read string $kategori_badge
 * @property-read User|null $user
 */
class Pengeluaran extends Model
{
    protected $table = 'pengeluarans';

    /**
     * Daftar kategori pengeluaran operasional kos.
     *
     * @var array<string, string>
     */
    public const KATEGORI = [
        'air' => 'Air',
        'wifi' => 'WiFi / Internet',
        'keamanan' => 'Gaji Keamanan',
        'sampah' => 'Uang Sampah',
        'maintenance_kamar' => 'Maintenance Kamar',
        'maintenance_kamar_mandi' => 'Maintenance Kamar Mandi',
        'lainnya' => 'Lain-lain',
    ];

    protected $fillable = [
        'kategori',
        'keterangan',
        'jumlah',
        'tanggal',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'tanggal' => 'date',
        ];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function kategoriLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => self::KATEGORI[$this->kategori] ?? ucfirst($this->kategori)
        );
    }

    /**
     * Kelas badge Bootstrap untuk warna kategori.
     *
     * @return Attribute<string, never>
     */
    protected function kategoriBadge(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->kategori) {
            'air' => 'badge-info',
            'wifi' => 'badge-primary',
            'keamanan' => 'badge-secondary',
            'sampah' => 'badge-warning',
            'maintenance_kamar', 'maintenance_kamar_mandi' => 'badge-danger',
            default => 'badge-light',
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
