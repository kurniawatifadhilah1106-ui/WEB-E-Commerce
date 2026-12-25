<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('penyesuaian_poin',function(Blueprint $t){$t->id();$t->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();$t->foreignId('dibuat_oleh')->constrained('pengguna');$t->integer('jumlah');$t->text('alasan');$t->string('status',30)->default('menunggu_persetujuan');$t->foreignId('diputuskan_oleh')->nullable()->constrained('pengguna')->nullOnDelete();$t->timestamp('diputuskan_pada')->nullable();$t->timestamps();$t->index(['pengguna_id','status']);});
    }
    public function down(): void { Schema::dropIfExists('penyesuaian_poin'); }
};
