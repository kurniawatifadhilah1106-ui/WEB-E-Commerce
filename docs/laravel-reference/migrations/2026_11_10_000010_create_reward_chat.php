<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('percakapan_tukar_poin',function(Blueprint $t){$t->id();$t->foreignId('permintaan_tukar_id')->constrained('permintaan_tukar_poin')->cascadeOnDelete();$t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();$t->string('pengirim',20);$t->text('isi');$t->timestamp('dibaca_pada')->nullable();$t->timestamps();$t->index(['permintaan_tukar_id','id']);});
    }
    public function down(): void { Schema::dropIfExists('percakapan_tukar_poin'); }
};
