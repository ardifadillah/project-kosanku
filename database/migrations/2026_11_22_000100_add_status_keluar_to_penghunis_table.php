<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Siklus hidup penghuni: aktif -> purna.
     * Unique room_id dilepas agar kamar bisa ditempati penghuni baru setelah
     * penghuni lama purna; keunikan kamar aktif dijaga di level aplikasi.
     *
     * MySQL memakai index unique tersebut untuk foreign key, sehingga FK harus
     * dilepas dahulu lalu dipasang kembali setelah index dihapus.
     */
    public function up(): void
    {
        Schema::table('penghunis', function (Blueprint $table) {
            if (! Schema::hasColumn('penghunis', 'status')) {
                $table->string('status', 20)->default('aktif')->after('tanggal_masuk');
            }

            if (! Schema::hasColumn('penghunis', 'tanggal_keluar')) {
                $table->date('tanggal_keluar')->nullable()->after('status');
            }

            $table->dropForeign(['room_id']);
            $table->dropUnique('penghunis_room_id_unique');
            $table->foreign('room_id')
                ->references('id')
                ->on('rooms')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('penghunis', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->unique('room_id');
            $table->foreign('room_id')
                ->references('id')
                ->on('rooms')
                ->restrictOnDelete();

            $table->dropColumn(['status', 'tanggal_keluar']);
        });
    }
};
