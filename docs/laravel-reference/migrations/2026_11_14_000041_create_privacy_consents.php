<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('persetujuan_privasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->string('versi', 30);
            $table->string('status', 20)->default('setuju');
            $table->timestamp('setuju_pada')->nullable();
            $table->timestamp('ditarik_pada')->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->char('perangkat_hash', 64)->nullable();
            $table->timestamps();
            $table->unique(['pengguna_id', 'versi']);
            $table->index(['status', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan_privasi');
    }
};
