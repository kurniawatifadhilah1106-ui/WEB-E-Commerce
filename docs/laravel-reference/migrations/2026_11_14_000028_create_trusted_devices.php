<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('perangkat_tepercaya', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->char('perangkat_hash', 64);
            $table->string('perangkat', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('terakhir_dipakai')->nullable();
            $table->timestamp('berakhir_pada');
            $table->timestamps();
            $table->index(['pengguna_id', 'berakhir_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perangkat_tepercaya');
    }
};
