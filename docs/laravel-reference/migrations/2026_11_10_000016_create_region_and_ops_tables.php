<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::create('wilayah', function(Blueprint $t){$t->id();$t->string('kode',30)->unique();$t->string('nama',160);$t->string('kode_pos',10)->nullable();$t->enum('jenis',['provinsi','kabupaten','kota','kecamatan','kelurahan','desa']);$t->foreignId('induk_id')->nullable()->constrained('wilayah')->cascadeOnDelete();$t->timestamps();$t->index(['induk_id','jenis']);});
        Schema::create('scheduler_heartbeat', function(Blueprint $t){$t->unsignedTinyInteger('id')->primary();$t->timestamp('terakhir_jalan')->nullable();$t->timestamps();});
        Schema::create('berkas_versi', function(Blueprint $t){$t->id();$t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();$t->foreignId('pesanan_id')->nullable()->constrained('pesanan')->cascadeOnDelete();$t->string('kategori',40);$t->string('nama_asli',255);$t->string('path');$t->string('mime',120);$t->unsignedBigInteger('ukuran');$t->unsignedInteger('versi')->default(1);$t->timestamps();$t->index(['pesanan_id','kategori','versi']);});
    }
    public function down(): void {Schema::dropIfExists('berkas_versi');Schema::dropIfExists('scheduler_heartbeat');Schema::dropIfExists('wilayah');}
};
