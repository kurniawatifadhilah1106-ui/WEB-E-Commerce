<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('aktivitas_pengguna', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->string('route_name', 180)->nullable();
            $table->string('method', 10);
            $table->string('action', 40)->nullable();
            $table->unsignedSmallInteger('response_status')->default(200);
            $table->char('ip_hash', 64)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('terjadi_pada')->useCurrent();
            $table->index(['pengguna_id', 'terjadi_pada'], 'aktivitas_pengguna_waktu_idx');
            $table->index(['terjadi_pada', 'id'], 'aktivitas_pengguna_retensi_idx');
        });

        Schema::create('aktivitas_pengguna_arsip', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('pengguna_id')->nullable();
            $table->string('route_name', 180)->nullable();
            $table->string('method', 10);
            $table->string('action', 40)->nullable();
            $table->unsignedSmallInteger('response_status')->default(200);
            $table->char('ip_hash', 64)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('terjadi_pada');
            $table->timestamp('diarsipkan_pada')->useCurrent();
            $table->index(['pengguna_id', 'terjadi_pada'], 'aktivitas_arsip_pengguna_waktu_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aktivitas_pengguna_arsip');
        Schema::dropIfExists('aktivitas_pengguna');
    }
};
