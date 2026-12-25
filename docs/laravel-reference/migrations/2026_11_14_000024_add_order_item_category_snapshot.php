<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pesanan_item', function (Blueprint $table) {
            $table->string('kategori_produk', 60)->nullable()->after('produk_id')->index();
        });

        DB::statement("UPDATE pesanan_item pi JOIN produk p ON p.id = pi.produk_id SET pi.kategori_produk = COALESCE(NULLIF(TRIM(p.kategori), ''), 'lainnya') WHERE pi.kategori_produk IS NULL");
    }

    public function down(): void
    {
        Schema::table('pesanan_item', function (Blueprint $table) {
            $table->dropIndex(['kategori_produk']);
            $table->dropColumn('kategori_produk');
        });
    }
};
