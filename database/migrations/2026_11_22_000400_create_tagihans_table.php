<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('penghuni_id')
                ->constrained('penghunis')
                ->cascadeOnDelete();

            $table->string('bulan', 7);

            // Nominal dikunci saat tagihan dibuat (snapshot harga kamar).
            $table->decimal('jumlah', 15, 2);

            $table->date('jatuh_tempo');

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['penghuni_id', 'bulan']);
            $table->index(['bulan', 'jatuh_tempo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihans');
    }
};
