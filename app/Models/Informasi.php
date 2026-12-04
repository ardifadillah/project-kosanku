<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $judul
 * @property string|null $kategori
 * @property string $isi
 * @property bool $is_published
 * @property Carbon|null $published_at
 * @property-read User|null $user
 */
class Informasi extends Model
{
    protected $table = 'informasis';

    protected $fillable = [
        'user_id',
        'judul',
        'kategori',
        'isi',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<Informasi>  $query
     * @return Builder<Informasi>
     */
    public function scopeTerbit(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $query) {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function ringkasan(int $limit = 140): string
    {
        return Str::limit(trim(strip_tags($this->isi)), $limit);
    }
}
