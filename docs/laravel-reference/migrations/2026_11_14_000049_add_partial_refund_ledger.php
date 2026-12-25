<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pengajuan_retur', function (Blueprint $table) {
            $table->unsignedBigInteger('jumlah_refund')->nullable()->after('jenis');
        });
        Schema::create('pengembalian_dana', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan');
            $table->foreignId('pengajuan_retur_id')->unique()->constrained('pengajuan_retur');
            $table->unsignedBigInteger('jumlah');
            $table->string('status', 24)->default('menunggu_transfer');
            $table->foreignId('diproses_oleh')->constrained('pengguna');
            $table->foreignId('dibayar_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->string('referensi_transfer', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('dibayar_pada')->nullable();
            $table->timestamps();
            $table->index(['pesanan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengembalian_dana');
        Schema::table('pengajuan_retur', function (Blueprint $table) {
            $table->dropColumn('jumlah_refund');
        });
    }
};
