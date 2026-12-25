<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('member_poin',fn(Blueprint $t)=>$t->integer('jumlah_awal')->nullable()->after('jumlah'));
        DB::table('member_poin')->whereNull('jumlah_awal')->whereIn('jenis',['dapat','penyesuaian'])->update(['jumlah_awal'=>DB::raw('jumlah')]);
    }
    public function down(): void { Schema::table('member_poin',fn(Blueprint $t)=>$t->dropColumn('jumlah_awal')); }
};
