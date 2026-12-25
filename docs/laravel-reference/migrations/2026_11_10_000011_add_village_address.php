<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('pesanan',fn(Blueprint $t)=>$t->string('kelurahan',120)->nullable()->after('kecamatan'));
        Schema::table('alamat_member',fn(Blueprint $t)=>$t->string('kelurahan',120)->nullable()->after('kecamatan'));
    }
    public function down(): void {
        Schema::table('pesanan',fn(Blueprint $t)=>$t->dropColumn('kelurahan'));
        Schema::table('alamat_member',fn(Blueprint $t)=>$t->dropColumn('kelurahan'));
    }
};
