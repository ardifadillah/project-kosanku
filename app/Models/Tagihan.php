<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $penghuni_id
 * @property string $bulan
 * @property string $jumlah
 * @property Carbon $jatuh_tempo
 * @property int|null $user_id
 * @property-read Penghuni $penghuni
 * @property-read User|null $user
 */
class Tagihan extends Model
{
    protected $table = 'tagihans';

    protected $fillable = [
        'penghuni_id',
        'bulan',
        'jumlah',
        'jatuh_tempo',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'jatuh_tempo' => 'date',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
