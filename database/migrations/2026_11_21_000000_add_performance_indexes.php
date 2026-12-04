<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks pada kolom yang dipakai filter/query dashboard & konfirmasi email.
 * Tanpa perubahan skema logis: hanya mempercepat pencarian data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('pending_email_token', 'users_pending_email_token_index');
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->index('status', 'rooms_status_index');
        });

        Schema::table('pembayarans', function (Blueprint $table) {
            $table->index('status', 'pembayarans_status_index');
            $table->index('tanggal_bayar', 'pembayarans_tanggal_bayar_index');
        });

        Schema::table('konfirmasi_pembayarans', function (Blueprint $table) {
            $table->index('kode_transaksi', 'konfirmasi_pembayarans_kode_transaksi_index');
        });
    }

    public function down(): void
    {
        Schema::table('konfirmasi_pembayarans', function (Blueprint $table) {
            $table->dropIndex('konfirmasi_pembayarans_kode_transaksi_index');
        });

        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropIndex('pembayarans_tanggal_bayar_index');
            $table->dropIndex('pembayarans_status_index');
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->dropIndex('rooms_status_index');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_pending_email_token_index');
        });
    }
};
