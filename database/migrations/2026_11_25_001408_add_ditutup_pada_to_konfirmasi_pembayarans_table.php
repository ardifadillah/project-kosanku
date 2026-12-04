<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan status tutup alert konfirmasi di dashboard penghuni.
     */
    public function up(): void
    {
        Schema::table('konfirmasi_pembayarans', function (Blueprint $table) {
            $table->timestamp('ditutup_pada')
                ->nullable()
                ->after('diverifikasi_pada');
        });
    }

    public function down(): void
    {
        Schema::table('konfirmasi_pembayarans', function (Blueprint $table) {
            $table->dropColumn('ditutup_pada');
        });
    }
};
