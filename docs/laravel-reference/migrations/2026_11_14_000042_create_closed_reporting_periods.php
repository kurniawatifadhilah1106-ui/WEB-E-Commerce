<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('periode_laporan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 7)->unique();
            $table->date('mulai');
            $table->date('selesai');
            $table->string('status', 20)->default('tertutup');
            $table->json('snapshot');
            $table->foreignId('ditutup_oleh')->constrained('pengguna');
            $table->timestamp('ditutup_pada');
            $table->timestamps();
            $table->index(['mulai', 'selesai', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_laporan');
    }
};
