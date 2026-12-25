<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach (DB::table('bukti_pembayaran as b')->join('pesanan as p', 'p.id', '=', 'b.pesanan_id')
            ->whereNotNull('b.berkas')->select('b.*', 'p.pengguna_id')->get() as $file) {
            if (DB::table('berkas_versi')->where('pesanan_id', $file->pesanan_id)->where('path', $file->berkas)->exists()) continue;
            $name = basename($file->berkas);
            DB::table('berkas_versi')->insert([
                'pengguna_id' => $file->pengguna_id, 'pesanan_id' => $file->pesanan_id,
                'kategori' => 'bukti', 'nama_asli' => $name, 'path' => $file->berkas,
                'mime' => $file->mime ?: 'application/octet-stream', 'ukuran' => (int) ($file->ukuran ?? 0),
                'versi' => 1, 'created_at' => $file->created_at ?: now(), 'updated_at' => now(),
            ]);
        }

        foreach (DB::table('pengajuan_retur as r')->join('pesanan as p', 'p.id', '=', 'r.pesanan_id')
            ->where(function ($query) { $query->whereNotNull('r.video_path')->orWhereNotNull('r.foto_path'); })
            ->select('r.*', 'p.pengguna_id')->get() as $return) {
            foreach ([['retur-video', $return->video_path, 'video/mp4'], ['retur-foto', $return->foto_path, 'image/jpeg']] as [$category, $path, $mime]) {
                if (!$path || DB::table('berkas_versi')->where('pesanan_id', $return->pesanan_id)->where('path', $path)->exists()) continue;
                DB::table('berkas_versi')->insert([
                    'pengguna_id' => $return->pengguna_id, 'pesanan_id' => $return->pesanan_id,
                    'kategori' => $category, 'nama_asli' => basename($path), 'path' => $path,
                    'mime' => $mime, 'ukuran' => 0, 'versi' => 1,
                    'created_at' => $return->created_at ?: now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('berkas_versi')->whereIn('kategori', ['bukti', 'retur-video', 'retur-foto'])->delete();
    }
};
