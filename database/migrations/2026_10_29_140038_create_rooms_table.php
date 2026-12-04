<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();

            $table->string('nomor_kamar')->unique();

            $table->decimal('harga', 12, 2);

            $table->enum('status', [
                'kosong',
                'terisi',
                'maintenance',
            ])->default('kosong');

            $table->json('fasilitas')->nullable();

            $table->text('deskripsi')->nullable();

            $table->string('foto')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
