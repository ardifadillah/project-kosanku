<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Notifikasi in-app untuk penghuni (saat ini: pembayaran dibatalkan admin).
     */
    public function up(): void
    {
        Schema::create('notifikasi_penghunis', function (Blueprint $table) {
            $table->id();

            $table->foreignId('penghuni_id')
                ->constrained('penghunis')
                ->cascadeOnDelete();

            $table->foreignId('pembayaran_id')
                ->nullable()
                ->constrained('pembayarans')
                ->nullOnDelete();

            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('judul', 150);
            $table->text('pesan');
            $table->decimal('jumlah', 15, 2)->nullable();
            $table->string('kode_transaksi', 100)->nullable();
            $table->string('periode', 7)->nullable();

            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['penghuni_id', 'dibaca_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_penghunis');
    }
};
