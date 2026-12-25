<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
return new class extends Migration {
    public function up(): void {
        $move=function(string $table,string $column,string $whereColumn='id'){
            DB::table($table)->whereNotNull($column)->orderBy($whereColumn)->chunkById(100,function($rows)use($table,$column,$whereColumn){
                foreach($rows as $row){$path=$row->{$column};if(!$path||str_starts_with($path,'__dihapus_'))continue;if(Storage::disk('local')->exists($path)){if(Storage::disk('public')->exists($path))Storage::disk('public')->delete($path);continue;}if(!Storage::disk('public')->exists($path))continue;Storage::disk('local')->put($path,Storage::disk('public')->get($path));Storage::disk('public')->delete($path);DB::table($table)->where($whereColumn,$row->{$whereColumn})->update([$column=>$path]);}
            },$whereColumn);
        };
        $move('bukti_pembayaran','berkas');
        $move('percakapan','lampiran');
        $move('pengajuan_retur','video_path');
        $move('pengajuan_retur','foto_path');
    }
    public function down(): void {
        // Do not copy private files back into the public web root.
    }
};
