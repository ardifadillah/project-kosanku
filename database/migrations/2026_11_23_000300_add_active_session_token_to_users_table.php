<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Token sesi aktif untuk aturan "login terbaru mengambil alih sesi".
     * Disimpan sebagai hash SHA-256; token mentah hanya ada di sesi perangkat.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('active_session_token', 64)
                ->nullable()
                ->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('active_session_token');
        });
    }
};
