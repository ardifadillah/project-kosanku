<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hubungkan riwayat pengingat dengan tagihan bulanan tertentu.
     */
    public function up(): void
    {
        Schema::table('tagihan_pengingats', function (Blueprint $table) {
            $table->foreignId('tagihan_id')
                ->nullable()
                ->after('penghuni_id')
                ->constrained('tagihans')
                ->cascadeOnDelete();

            $table->index(['tagihan_id', 'waktu_kirim']);
        });
    }

    public function down(): void
    {
        Schema::table('tagihan_pengingats', function (Blueprint $table) {
            $table->dropIndex(['tagihan_id', 'waktu_kirim']);
            $table->dropConstrainedForeignId('tagihan_id');
        });
    }
};
