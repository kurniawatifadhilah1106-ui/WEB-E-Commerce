<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('voucher', function (Blueprint $t) {
            $t->string('berlaku_untuk', 20)->default('semua')->after('batas_per_pengguna');
            $t->foreignId('produk_id')->nullable()->after('berlaku_untuk')->constrained('produk')->nullOnDelete();
        });
        Schema::table('voucher_pemakaian', function (Blueprint $t) {
            $t->string('no_wa', 20)->nullable()->after('pengguna_id')->index();
            $t->string('asal', 20)->default('checkout')->after('status');
        });
        Schema::table('pengajuan_retur', function (Blueprint $t) {
            $t->string('dibuka_oleh', 20)->default('pembeli')->after('jenis');
            $t->foreignId('diputuskan_oleh')->nullable()->after('alasan_keputusan')->constrained('pengguna')->nullOnDelete();
            $t->timestamp('diputuskan_pada')->nullable()->after('diputuskan_oleh');
        });
        Schema::table('hadiah_poin', function (Blueprint $t) {
            $t->string('gambar')->nullable()->after('nama');
        });
        Schema::table('pesanan_item', function (Blueprint $t) {
            $t->foreignId('paket_id')->nullable()->after('produk_id')->constrained('paket_bundling')->nullOnDelete();
        });
        Schema::table('percakapan', function (Blueprint $t) {
            $t->string('label_ai', 40)->nullable();
            $t->string('label_koreksi', 40)->nullable();
        });
        Schema::create('log_galat', function (Blueprint $t) {
            $t->id();$t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();$t->string('kelas',180);$t->string('kode',40)->nullable();$t->string('route',180)->nullable();$t->char('sidik_jari',64)->index();$t->timestamp('terjadi_pada')->index();$t->timestamps();
        });
        Schema::create('ai_evaluasi', function (Blueprint $t) {
            $t->id(); $t->string('versi_model', 100); $t->text('pertanyaan'); $t->text('jawaban_acuan');
            $t->text('jawaban_model')->nullable(); $t->unsignedTinyInteger('skor')->nullable();
            $t->foreignId('dinilai_oleh')->nullable()->constrained('pengguna')->nullOnDelete(); $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('ai_evaluasi');
        Schema::dropIfExists('log_galat');
        Schema::table('percakapan', fn (Blueprint $t) => $t->dropColumn(['label_ai','label_koreksi']));
        Schema::table('pesanan_item', fn (Blueprint $t) => $t->dropConstrainedForeignId('paket_id'));
        Schema::table('hadiah_poin', fn (Blueprint $t) => $t->dropColumn('gambar'));
        Schema::table('pengajuan_retur', function (Blueprint $t) {
            $t->dropConstrainedForeignId('diputuskan_oleh');
            $t->dropColumn(['dibuka_oleh','diputuskan_pada']);
        });
        Schema::table('voucher_pemakaian', fn (Blueprint $t) => $t->dropColumn(['no_wa','asal']));
        Schema::table('voucher', function (Blueprint $t) {
            $t->dropConstrainedForeignId('produk_id');
            $t->dropColumn('berlaku_untuk');
        });
    }
};
