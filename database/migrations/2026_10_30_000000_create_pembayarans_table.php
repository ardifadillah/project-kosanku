<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('penghuni_id')
                ->constrained('penghunis')
                ->cascadeOnDelete();

            // Format: YYYY-MM
            $table->char('bulan', 7);

            $table->decimal('jumlah', 12, 2);

            $table->enum('status', [
                'lunas',
                'belum_lunas',
            ])->default('belum_lunas');

            $table->date('tanggal_bayar')->nullable();

            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->index(['penghuni_id', 'bulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayarans');
    }
};
