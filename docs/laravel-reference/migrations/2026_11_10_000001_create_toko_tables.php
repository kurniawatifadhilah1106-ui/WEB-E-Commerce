<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('pengguna', function (Blueprint $t) {
            $t->id(); $t->string('nama'); $t->string('email')->unique(); $t->string('password')->nullable();
            $t->string('no_wa',20)->nullable(); $t->enum('peran',['admin_utama','admin','member'])->default('member');
            $t->boolean('aktif')->default(true); $t->rememberToken(); $t->timestamps(); $t->softDeletes('dihapus_pada');
        });
        Schema::create('produk', function (Blueprint $t) {
            $t->id(); $t->string('slug')->unique(); $t->string('nama_id'); $t->string('nama_en')->nullable();
            $t->text('deskripsi_id')->nullable(); $t->text('deskripsi_en')->nullable(); $t->text('kandungan')->nullable();
            $t->text('cara_pakai')->nullable(); $t->string('bpom')->nullable(); $t->unsignedBigInteger('harga');
            $t->unsignedBigInteger('harga_diskon')->nullable(); $t->unsignedInteger('stok')->default(0);
            $t->boolean('preorder')->default(false); $t->boolean('aktif')->default(true); $t->timestamps(); $t->softDeletes('dihapus_pada');
        });
        Schema::create('produk_foto', function (Blueprint $t) {
            $t->id(); $t->foreignId('produk_id')->constrained('produk')->cascadeOnDelete();
            $t->string('berkas'); $t->unsignedSmallInteger('urutan')->default(0);
            $t->enum('jenis',['produk','testimoni'])->default('produk'); $t->timestamps();
        });
        Schema::create('pesanan', function (Blueprint $t) {
            $t->id(); $t->string('nomor')->unique(); $t->string('token',64)->unique();
            $t->string('nama'); $t->string('no_wa',20); $t->text('alamat'); $t->string('provinsi'); $t->string('kota');
            $t->string('kecamatan'); $t->string('kode_pos',10)->nullable(); $t->enum('kurir',['J&T','MGM Express']);
            $t->string('catatan',200)->nullable(); $t->unsignedBigInteger('subtotal'); $t->unsignedBigInteger('diskon')->default(0);
            $t->unsignedBigInteger('ongkir')->nullable(); $t->unsignedBigInteger('total'); $t->string('status',40)->index();
            $t->timestamp('batas_waktu')->nullable(); $t->string('resi')->nullable(); $t->timestamp('tanggal_resi')->nullable();
            $t->timestamp('diterima_pada')->nullable(); $t->timestamps();
        });
        Schema::create('pesanan_item', function (Blueprint $t) {
            $t->id(); $t->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $t->foreignId('produk_id')->constrained('produk'); $t->string('nama_produk');
            $t->unsignedBigInteger('harga_satuan'); $t->unsignedInteger('jumlah'); $t->unsignedBigInteger('subtotal'); $t->timestamps();
        });
        Schema::create('bukti_pembayaran', function (Blueprint $t) {
            $t->id(); $t->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $t->string('berkas'); $t->string('mime',100); $t->unsignedBigInteger('ukuran'); $t->timestamps();
        });
        Schema::create('percakapan', function (Blueprint $t) {
            $t->id(); $t->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $t->enum('pengirim',['pembeli','admin']); $t->text('isi')->nullable(); $t->string('lampiran')->nullable();
            $t->timestamp('dibaca_pada')->nullable(); $t->timestamps();
        });
        Schema::create('riwayat_status_pesanan', function (Blueprint $t) {
            $t->id(); $t->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $t->string('dari_status')->nullable(); $t->string('ke_status'); $t->foreignId('diubah_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $t->text('alasan')->nullable(); $t->timestamp('terjadi_pada')->useCurrent();
        });
        Schema::create('audit_log', function (Blueprint $t) {
            $t->id(); $t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $t->string('aksi'); $t->string('entitas'); $t->unsignedBigInteger('entitas_id')->nullable();
            $t->json('data_lama')->nullable(); $t->json('data_baru')->nullable(); $t->timestamp('terjadi_pada')->useCurrent();
        });
        Schema::create('voucher', function (Blueprint $t) {
            $t->id(); $t->string('kode')->unique(); $t->string('judul'); $t->text('deskripsi')->nullable();
            $t->enum('jenis',['persen','nominal']); $t->unsignedBigInteger('nilai'); $t->unsignedBigInteger('maks_diskon')->nullable();
            $t->unsignedBigInteger('minimal_belanja')->default(0); $t->unsignedInteger('kuota_total')->nullable();
            $t->unsignedInteger('kuota_terpakai')->default(0); $t->unsignedInteger('batas_per_pengguna')->default(1);
            $t->timestamp('mulai_pada')->nullable(); $t->timestamp('berakhir_pada')->nullable(); $t->boolean('aktif')->default(true); $t->timestamps();
        });
        Schema::create('member_poin', function (Blueprint $t) {
            $t->id(); $t->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $t->foreignId('pesanan_id')->nullable()->constrained('pesanan')->nullOnDelete();
            $t->integer('jumlah'); $t->string('jenis',30); $t->timestamp('didapat_pada')->nullable();
            $t->timestamp('hangus_pada')->nullable()->index(); $t->string('keterangan')->nullable(); $t->timestamps();
        });
        Schema::create('hadiah_poin', function (Blueprint $t) {
            $t->id(); $t->string('nama'); $t->text('deskripsi')->nullable(); $t->string('jenis',60)->nullable();
            $t->string('wilayah_berlaku')->nullable(); $t->unsignedInteger('biaya_poin'); $t->unsignedInteger('stok')->default(0);
            $t->text('syarat')->nullable(); $t->timestamp('berakhir_pada')->nullable(); $t->boolean('aktif')->default(true); $t->timestamps();
        });
        Schema::create('permintaan_tukar_poin', function (Blueprint $t) {
            $t->id(); $t->foreignId('pengguna_id')->constrained('pengguna'); $t->foreignId('hadiah_id')->constrained('hadiah_poin');
            $t->string('status',30)->default('menunggu'); $t->text('catatan')->nullable(); $t->foreignId('diproses_oleh')->nullable()->constrained('pengguna')->nullOnDelete(); $t->timestamps();
        });
        Schema::create('pengajuan_retur', function (Blueprint $t) {
            $t->id(); $t->foreignId('pesanan_id')->constrained('pesanan'); $t->string('jenis',20); $t->text('alasan');
            $t->string('status',20)->default('diajukan'); $t->text('alasan_keputusan')->nullable(); $t->timestamps();
        });
        Schema::create('pengaturan_toko', function (Blueprint $t) {
            $t->id(); $t->string('kunci')->unique(); $t->text('nilai')->nullable(); $t->string('grup',50)->default('umum'); $t->timestamps();
        });
    }
    public function down(): void {
        foreach (['pengaturan_toko','pengajuan_retur','permintaan_tukar_poin','hadiah_poin','member_poin','voucher','audit_log','riwayat_status_pesanan','percakapan','bukti_pembayaran','pesanan_item','pesanan','produk_foto','produk','pengguna'] as $table) Schema::dropIfExists($table);
    }
};
