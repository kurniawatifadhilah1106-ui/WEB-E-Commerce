<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
return new class extends Migration {
    public function up(): void {
        Schema::table('pesanan', function(Blueprint $t){$t->timestamp('lampiran_dihapus_pada')->nullable();$t->longText('no_wa_terenkripsi')->nullable();$t->longText('alamat_terenkripsi')->nullable();$t->char('no_wa_hash',64)->nullable()->index();});
        Schema::table('pengguna', function(Blueprint $t){$t->longText('no_wa_terenkripsi')->nullable();$t->char('no_wa_hash',64)->nullable()->index();});
        Schema::table('alamat_member', function(Blueprint $t){$t->longText('no_wa_terenkripsi')->nullable();$t->longText('alamat_terenkripsi')->nullable();$t->char('no_wa_hash',64)->nullable()->index();});
        Schema::table('voucher_pemakaian', function(Blueprint $t){$t->char('no_wa_hash',64)->nullable()->index();});
        DB::table('pesanan')->whereNotNull('no_wa')->orderBy('id')->chunkById(100,function($rows){foreach($rows as $row){$phone=normalize_wa($row->no_wa);DB::table('pesanan')->where('id',$row->id)->update(['no_wa_terenkripsi'=>Crypt::encryptString($row->no_wa),'alamat_terenkripsi'=>$row->alamat?Crypt::encryptString($row->alamat):null,'no_wa_hash'=>$phone?wa_hash($row->no_wa):null,'no_wa'=>'[terenkripsi]','alamat'=>'[terenkripsi]']);}});
        DB::table('pengguna')->whereNotNull('no_wa')->orderBy('id')->chunkById(100,function($rows){foreach($rows as $row){$phone=normalize_wa($row->no_wa);DB::table('pengguna')->where('id',$row->id)->update(['no_wa_terenkripsi'=>Crypt::encryptString($row->no_wa),'no_wa_hash'=>$phone?wa_hash($row->no_wa):null,'no_wa'=>'[terenkripsi]']);}});
        DB::table('alamat_member')->whereNotNull('no_wa')->orderBy('id')->chunkById(100,function($rows){foreach($rows as $row){$phone=normalize_wa($row->no_wa);DB::table('alamat_member')->where('id',$row->id)->update(['no_wa_terenkripsi'=>Crypt::encryptString($row->no_wa),'alamat_terenkripsi'=>$row->alamat?Crypt::encryptString($row->alamat):null,'no_wa_hash'=>$phone?wa_hash($row->no_wa):null,'no_wa'=>'[terenkripsi]','alamat'=>'[terenkripsi]']);}});
        DB::table('voucher_pemakaian')->whereNotNull('no_wa')->orderBy('id')->chunkById(100,function($rows){foreach($rows as $row){$phone=normalize_wa($row->no_wa);DB::table('voucher_pemakaian')->where('id',$row->id)->update(['no_wa_hash'=>$phone?wa_hash($row->no_wa):null,'no_wa'=>'[terenkripsi]']);}});
        DB::statement("UPDATE voucher_pemakaian vp JOIN pesanan p ON p.id=vp.pesanan_id SET vp.no_wa_hash=p.no_wa_hash, vp.no_wa='[terenkripsi]' WHERE vp.no_wa_hash IS NULL AND p.no_wa_hash IS NOT NULL");
    }
    public function down(): void {
        foreach(['pesanan'=>['no_wa_terenkripsi','alamat_terenkripsi'],'pengguna'=>['no_wa_terenkripsi'],'alamat_member'=>['no_wa_terenkripsi','alamat_terenkripsi']] as $table=>$cols){DB::table($table)->orderBy('id')->chunkById(100,function($rows)use($table,$cols){foreach($rows as $row){$data=[];foreach($cols as $col){$plainCol=str_replace('_terenkripsi','',$col);$encrypted=$row->{$col}??null;if($encrypted){try{$data[$plainCol]=Crypt::decryptString($encrypted);}catch(\Throwable $e){}}}if($data)DB::table($table)->where('id',$row->id)->update($data);}});}
        DB::table('voucher_pemakaian')->orderBy('id')->chunkById(100,function($rows){foreach($rows as $row){if(!empty($row->no_wa_hash)){} }});
        Schema::table('voucher_pemakaian',fn(Blueprint $t)=>$t->dropIndex(['no_wa_hash']));Schema::table('voucher_pemakaian',fn(Blueprint $t)=>$t->dropColumn('no_wa_hash'));
        Schema::table('alamat_member',function(Blueprint $t){$t->dropIndex(['no_wa_hash']);$t->dropColumn(['no_wa_terenkripsi','alamat_terenkripsi','no_wa_hash','lampiran_dihapus_pada']);});
        Schema::table('pengguna',function(Blueprint $t){$t->dropIndex(['no_wa_hash']);$t->dropColumn(['no_wa_terenkripsi','no_wa_hash']);});
        Schema::table('pesanan',function(Blueprint $t){$t->dropIndex(['no_wa_hash']);$t->dropColumn(['no_wa_terenkripsi','alamat_terenkripsi','no_wa_hash','lampiran_dihapus_pada']);});
    }
};
