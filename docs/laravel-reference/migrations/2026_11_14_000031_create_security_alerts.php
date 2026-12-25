<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('peringatan_keamanan', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 60);
            $table->char('fingerprint', 64);
            $table->string('tingkat', 20)->default('warning');
            $table->string('ringkasan', 255);
            $table->json('metadata')->nullable();
            $table->unsignedInteger('jumlah')->default(1);
            $table->timestamp('pertama_terdeteksi');
            $table->timestamp('terakhir_terdeteksi');
            $table->string('status', 20)->default('terbuka');
            $table->foreignId('ditangani_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->timestamp('ditangani_pada')->nullable();
            $table->timestamp('notifikasi_terakhir')->nullable();
            $table->timestamps();
            $table->unique(['jenis', 'fingerprint'], 'peringatan_keamanan_unique');
            $table->index(['status', 'terakhir_terdeteksi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peringatan_keamanan');
    }
};
