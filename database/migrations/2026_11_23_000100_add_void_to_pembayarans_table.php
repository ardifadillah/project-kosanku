<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transaksi yang dibatalkan tetap disimpan untuk audit, tetapi tidak
     * dihitung sebagai pemasukan.
     */
    public function up(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->enum('status', [
                'lunas',
                'belum_lunas',
                'batal',
            ])->default('belum_lunas')->change();

            $table->timestamp('voided_at')->nullable()->after('catatan');
            $table->foreignId('voided_by')
                ->nullable()
                ->after('voided_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('void_keterangan')->nullable()->after('voided_by');

            $table->index(['status', 'tanggal_bayar']);
        });
    }

    public function down(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropIndex(['status', 'tanggal_bayar']);
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['voided_at', 'void_keterangan']);
        });

        DB::table('pembayarans')
            ->where('status', 'batal')
            ->update(['status' => 'belum_lunas']);

        Schema::table('pembayarans', function (Blueprint $table) {
            $table->enum('status', [
                'lunas',
                'belum_lunas',
            ])->default('belum_lunas')->change();
        });
    }
};
