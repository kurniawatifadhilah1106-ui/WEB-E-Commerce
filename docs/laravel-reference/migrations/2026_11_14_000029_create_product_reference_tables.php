<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('referensi_kategori_produk', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('nama', 100);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('referensi_satuan_produk', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 60);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        DB::statement("UPDATE produk SET kategori=TRIM(kategori) WHERE kategori IS NOT NULL");
        DB::statement("UPDATE produk SET kategori='lainnya' WHERE kategori IS NULL OR TRIM(kategori)=''");
        $categories = DB::table('produk')->select('kategori')->distinct()->get();
        foreach ($categories as $category) {
            $code = trim((string) $category->kategori);
            if ($code === '') $code = 'lainnya';
            DB::table('referensi_kategori_produk')->updateOrInsert(
                ['kode' => $code],
                ['nama' => ucwords(str_replace(['_', '-'], ' ', $code)), 'aktif' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }
        DB::table('referensi_kategori_produk')->updateOrInsert(
            ['kode' => 'bodycare'],
            ['nama' => 'Bodycare', 'aktif' => 1, 'created_at' => now(), 'updated_at' => now()]
        );

        foreach ([['pcs', 'Pieces'], ['gram', 'Gram'], ['ml', 'Mililiter'], ['set', 'Set'], ['botol', 'Botol']] as [$code, $name]) {
            DB::table('referensi_satuan_produk')->updateOrInsert(
                ['kode' => $code], ['nama' => $name, 'aktif' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        Schema::table('produk', function (Blueprint $table) {
            $table->string('satuan', 20)->default('pcs')->after('kategori');
            $table->foreign('kategori')->references('kode')->on('referensi_kategori_produk')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('satuan')->references('kode')->on('referensi_satuan_produk')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->dropForeign(['kategori']);
            $table->dropForeign(['satuan']);
            $table->dropColumn('satuan');
        });
        Schema::dropIfExists('referensi_satuan_produk');
        Schema::dropIfExists('referensi_kategori_produk');
    }
};
