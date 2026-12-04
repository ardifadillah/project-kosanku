<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            // manual = dicatat admin, online = dari konfirmasi bukti transfer.
            $table->string('metode', 20)
                ->default('manual')
                ->after('status')
                ->index();
        });

        // Data lama: pembayaran yang berasal dari persetujuan bukti transfer.
        DB::table('pembayarans')
            ->where('catatan', 'like', '%Bukti transfer disetujui admin%')
            ->update(['metode' => 'online']);
    }

    public function down(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropIndex(['metode']);
            $table->dropColumn('metode');
        });
    }
};
