<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuthLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'email',
        'ip_address',
        'user_agent',
        'berhasil',
    ];

    protected function casts(): array
    {
        return [
            'berhasil' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Catat percobaan login (berhasil maupun gagal).
     */
    public static function catat(
        Request $request,
        bool $berhasil,
        ?string $email = null,
        ?int $userId = null
    ): void {
        self::create([
            'user_id' => $userId,
            'email' => $email ? mb_strtolower($email) : null,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'berhasil' => $berhasil,
        ]);
    }
}
