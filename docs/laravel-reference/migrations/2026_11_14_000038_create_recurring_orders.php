<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('jadwal_pesanan_berulang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->foreignId('alamat_id')->nullable()->constrained('alamat_member')->nullOnDelete();
            $table->string('kurir', 60);
            $table->enum('frekuensi', ['mingguan', 'bulanan']);
            $table->unsignedTinyInteger('interval_nilai')->default(1);
            $table->timestamp('berikutnya_pada');
            $table->timestamp('terakhir_dijalankan_pada')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->foreign('kurir')->references('kode')->on('referensi_kurir')->restrictOnDelete()->cascadeOnUpdate();
            $table->index(['aktif', 'berikutnya_pada']);
        });

        Schema::create('jadwal_pesanan_berulang_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_id')->constrained('jadwal_pesanan_berulang')->cascadeOnDelete();
            $table->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->timestamps();
            $table->unique(['jadwal_id', 'produk_id']);
        });

        Schema::create('jadwal_pesanan_berulang_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_id')->constrained('jadwal_pesanan_berulang')->cascadeOnDelete();
            $table->timestamp('jadwal_pada');
            $table->foreignId('pesanan_id')->nullable()->constrained('pesanan')->nullOnDelete();
            $table->string('status', 20);
            $table->text('pesan')->nullable();
            $table->timestamps();
            $table->unique(['jadwal_id', 'jadwal_pada'], 'jadwal_pesanan_berulang_log_unique');
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->foreignId('jadwal_berulang_id')->nullable()->after('voucher_id')->constrained('jadwal_pesanan_berulang')->nullOnDelete();
            $table->timestamp('jadwal_berulang_pada')->nullable()->after('jadwal_berulang_id');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropForeign(['jadwal_berulang_id']);
            $table->dropColumn(['jadwal_berulang_id', 'jadwal_berulang_pada']);
        });
        Schema::dropIfExists('jadwal_pesanan_berulang_log');
        Schema::dropIfExists('jadwal_pesanan_berulang_item');
        Schema::dropIfExists('jadwal_pesanan_berulang');
    }
};
