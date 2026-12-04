<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekeningAdmin extends Model
{
    protected $table = 'rekening_admins';

    protected $fillable = [
        'nama_bank',
        'nomor_rekening',
        'atas_nama',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
