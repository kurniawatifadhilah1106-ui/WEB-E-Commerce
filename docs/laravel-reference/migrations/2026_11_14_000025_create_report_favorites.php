<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('laporan_favorit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->json('filter');
            $table->timestamps();
            $table->unique(['pengguna_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_favorit');
    }
};
