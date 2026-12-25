<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('kunci_api', function (Blueprint $table) {
            $table->foreignId('pengguna_id')->nullable()->after('nama')->constrained('pengguna')->nullOnDelete();
        });
        Schema::create('api_kuota_harian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kunci_api_id')->constrained('kunci_api')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('jumlah')->default(0);
            $table->timestamps();
            $table->unique(['kunci_api_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_kuota_harian');
        Schema::table('kunci_api', function (Blueprint $table) {
            $table->dropForeign(['pengguna_id']);
            $table->dropColumn('pengguna_id');
        });
    }
};
