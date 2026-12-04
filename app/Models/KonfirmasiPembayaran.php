<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $penghuni_id
 * @property int|null $rekening_admin_id
 * @property string|null $bukti_transfer
 * @property string|null $no_referensi
 * @property Carbon|null $tanggal_kirim
 * @property string|null $bank_pengirim
 * @property string|null $nama_pengirim
 * @property string $nominal
 * @property string $status
 * @property string|null $kode_transaksi
 * @property string|null $catatan_admin
 * @property int|null $diverifikasi_oleh
 * @property Carbon|null $diverifikasi_pada
 * @property Carbon|null $ditutup_pada
 * @property-read Penghuni|null $penghuni
 * @property-read RekeningAdmin|null $rekeningAdmin
 * @property-read User|null $verifikator
 */
class KonfirmasiPembayaran extends Model
{
    protected $table = 'konfirmasi_pembayarans';

    protected $fillable = [
        'penghuni_id',
        'rekening_admin_id',
        'bukti_transfer',
        'no_referensi',
        'tanggal_kirim',
        'bank_pengirim',
        'nama_pengirim',
        'nominal',
        'status',
        'kode_transaksi',
        'catatan_admin',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'ditutup_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kirim' => 'date',
            'nominal' => 'decimal:2',
            'diverifikasi_pada' => 'datetime',
            'ditutup_pada' => 'datetime',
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
     * @return BelongsTo<RekeningAdmin, $this>
     */
    public function rekeningAdmin(): BelongsTo
    {
        return $this->belongsTo(RekeningAdmin::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
