<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('produk_foto',function(Blueprint $t){$t->string('berkas_kecil')->nullable();$t->string('berkas_sedang')->nullable();$t->string('berkas_besar')->nullable();}); }
    public function down(): void { Schema::table('produk_foto',fn(Blueprint $t)=>$t->dropColumn(['berkas_kecil','berkas_sedang','berkas_besar'])); }
};
