<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ringkasan_laporan_harian', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->unsignedInteger('jumlah_pesanan')->default(0);
            $table->unsignedInteger('jumlah_selesai')->default(0);
            $table->unsignedInteger('jumlah_dibatalkan')->default(0);
            $table->unsignedBigInteger('omzet')->default(0);
            $table->unsignedInteger('member_baru')->default(0);
            $table->unsignedInteger('produk_terjual')->default(0);
            $table->json('detail_status')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ringkasan_laporan_harian');
    }
};
