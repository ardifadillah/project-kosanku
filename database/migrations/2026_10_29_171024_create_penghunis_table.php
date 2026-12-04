
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penghunis', function (Blueprint $table) {
            $table->id();

            // Data penghuni
            $table->string('nama');
            $table->string('no_wa', 20);
            $table->text('alamat')->nullable();

            // Hubungan dengan akun login
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();

            // Kamar yang ditempati
            $table->foreignId('room_id')
                ->unique()
                ->constrained('rooms')
                ->restrictOnDelete();

            // Tanggal masuk
            $table->date('tanggal_masuk');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penghunis');
    }
};
