<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('referensi_status_pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama', 100);
            $table->boolean('terminal')->default(false);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
        Schema::create('referensi_kurir', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('nama', 100);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        $statuses = [
            'menunggu_ongkir' => 'Menunggu ongkir',
            'menunggu_pembayaran' => 'Menunggu pembayaran',
            'menunggu_konfirmasi' => 'Menunggu konfirmasi pembayaran',
            'bukti_ditolak' => 'Bukti pembayaran ditolak',
            'dikemas' => 'Dikemas / dikirim',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            'dikembalikan' => 'Dikembalikan',
        ];
        foreach ($statuses as $code => $name) {
            DB::table('referensi_status_pesanan')->updateOrInsert(
                ['kode' => $code], ['nama' => $name, 'terminal' => in_array($code, ['selesai', 'dibatalkan', 'dikembalikan'], true), 'urutan' => array_search($code, array_keys($statuses), true), 'aktif' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }
        foreach (DB::table('pesanan')->select('status')->distinct()->get() as $row) {
            $code = (string) $row->status;
            DB::table('referensi_status_pesanan')->updateOrInsert(
                ['kode' => $code], ['nama' => ucwords(str_replace('_', ' ', $code)), 'terminal' => in_array($code, ['selesai', 'dibatalkan', 'dikembalikan'], true), 'aktif' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $couriers = DB::table('pesanan')->select('kurir')->distinct()->get();
        foreach ($couriers as $courier) {
            $code = trim((string) $courier->kurir);
            if ($code !== '') DB::table('referensi_kurir')->updateOrInsert(
                ['kode' => $code], ['nama' => $code, 'aktif' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }
        foreach (['J&T', 'MGM Express'] as $code) {
            DB::table('referensi_kurir')->updateOrInsert(
                ['kode' => $code], ['nama' => $code, 'aktif' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        DB::statement('ALTER TABLE pesanan MODIFY kurir VARCHAR(60) NOT NULL');
        Schema::table('pesanan', function (Blueprint $table) {
            $table->foreign('status')->references('kode')->on('referensi_status_pesanan')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('kurir')->references('kode')->on('referensi_kurir')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropForeign(['status']);
            $table->dropForeign(['kurir']);
        });
        DB::statement("ALTER TABLE pesanan MODIFY kurir ENUM('J&T','MGM Express') NOT NULL");
        Schema::dropIfExists('referensi_kurir');
        Schema::dropIfExists('referensi_status_pesanan');
    }
};
