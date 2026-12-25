<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  DB::table('percakapan')->whereNotNull('lampiran')->orderBy('id')->chunkById(100,function($rows){
   foreach($rows as $row){if(DB::table('berkas_versi')->where('pesanan_id',$row->pesanan_id)->where('kategori','percakapan')->where('path',$row->lampiran)->exists())continue;$name=basename($row->lampiran);$version=(int)DB::table('berkas_versi')->where('pesanan_id',$row->pesanan_id)->where('kategori','percakapan')->where('nama_asli',$name)->max('versi')+1;DB::table('berkas_versi')->insert(['pengguna_id'=>$row->pengguna_id,'pesanan_id'=>$row->pesanan_id,'kategori'=>'percakapan','nama_asli'=>$name,'path'=>$row->lampiran,'mime'=>'application/octet-stream','ukuran'=>0,'versi'=>$version,'created_at'=>$row->created_at??now(),'updated_at'=>now()]);}
  });
 }
 public function down():void { /* Keep file history metadata; rollback must not erase audit history. */ }
};
