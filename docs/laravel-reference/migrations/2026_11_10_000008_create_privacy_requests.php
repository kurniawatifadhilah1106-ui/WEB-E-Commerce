<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('permintaan_privasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $t->string('jenis',20)->default('hapus');
            $t->string('status',20)->default('menunggu');
            $t->text('alasan')->nullable();
            $t->foreignId('diputuskan_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $t->timestamp('diputuskan_pada')->nullable();
            $t->text('catatan_keputusan')->nullable();
            $t->timestamps();
            $t->index(['status','created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('permintaan_privasi'); }
};
