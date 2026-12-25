<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::table('pesanan',fn(Blueprint $t)=>$t->timestamp('retur_kedaluwarsa_diberitahu_pada')->nullable()); }
 public function down():void { Schema::table('pesanan',fn(Blueprint $t)=>$t->dropColumn('retur_kedaluwarsa_diberitahu_pada')); }
};
