<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::table('pengguna',function(Blueprint $t){$t->timestamp('akses_ditinjau_pada')->nullable();$t->foreignId('akses_ditinjau_oleh')->nullable()->constrained('pengguna')->nullOnDelete();}); }
 public function down():void { Schema::table('pengguna',function(Blueprint $t){$t->dropConstrainedForeignId('akses_ditinjau_oleh');$t->dropColumn('akses_ditinjau_pada');}); }
};
