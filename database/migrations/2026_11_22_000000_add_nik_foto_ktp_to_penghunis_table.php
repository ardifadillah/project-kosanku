<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan data identitas penghuni: NIK KTP dan foto KTP.
     * Keduanya nullable agar data lama tetap valid.
     */
    public function up(): void
    {
        Schema::table('penghunis', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->after('no_wa');
            $table->string('foto_ktp')->nullable()->after('nik');
        });
    }

    public function down(): void
    {
        Schema::table('penghunis', function (Blueprint $table) {
            $table->dropColumn(['nik', 'foto_ktp']);
        });
    }
};
