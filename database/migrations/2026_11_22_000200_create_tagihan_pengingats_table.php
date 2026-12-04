<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat pengingat tagihan yang dikirim admin ke penghuni.
     */
    public function up(): void
    {
        Schema::create('tagihan_pengingats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penghuni_id')
                ->constrained('penghunis')
                ->cascadeOnDelete();
            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->decimal('jumlah', 15, 2);
            $table->string('kanal', 20)->default('whatsapp');
            $table->timestamp('waktu_kirim');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['penghuni_id', 'waktu_kirim']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan_pengingats');
    }
};
