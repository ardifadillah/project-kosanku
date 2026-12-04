<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konfirmasi_pembayarans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('penghuni_id')
                ->constrained('penghunis')
                ->cascadeOnDelete();

            $table->foreignId('rekening_admin_id')
                ->nullable()
                ->constrained('rekening_admins')
                ->nullOnDelete();

            // Bukti transfer yang diunggah penghuni.
            $table->string('bukti_transfer');

            // Detail transfer yang diisi penghuni.
            $table->string('no_referensi')->nullable();
            $table->date('tanggal_kirim');
            $table->string('bank_pengirim');
            $table->string('nama_pengirim');
            $table->decimal('nominal', 14, 2);

            $table->enum('status', [
                'menunggu',
                'disetujui',
                'ditolak',
            ])->default('menunggu');

            // Kode transaksi pembayaran setelah disetujui admin.
            $table->string('kode_transaksi')->nullable();

            $table->text('catatan_admin')->nullable();

            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('diverifikasi_pada')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['penghuni_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konfirmasi_pembayarans');
    }
};
