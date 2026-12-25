<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('pengguna', function(Blueprint $t){
   $t->text('totp_secret')->nullable(); $t->boolean('totp_aktif')->default(false);
   $t->boolean('wajib_ganti_password')->default(false); $t->unsignedTinyInteger('gagal_login')->default(0);
   $t->timestamp('terkunci_sampai')->nullable(); $t->timestamp('login_terakhir')->nullable();
  });
  Schema::table('pesanan', function(Blueprint $t){
   $t->foreignId('pengguna_id')->nullable()->after('token')->constrained('pengguna')->nullOnDelete();
   $t->foreignId('voucher_id')->nullable()->after('pengguna_id')->constrained('voucher')->nullOnDelete();
   $t->string('alasan_batal')->nullable(); $t->string('dibatalkan_oleh')->nullable();
   $t->timestamp('banding_sampai')->nullable(); $t->timestamp('retur_sampai')->nullable();
  });
  Schema::table('pengajuan_retur',function(Blueprint $t){$t->string('video_path')->nullable();$t->string('foto_path')->nullable();});
  Schema::table('bukti_pembayaran', function(Blueprint $t){$t->string('status',20)->default('menunggu');$t->text('alasan_tolak')->nullable();$t->foreignId('diperiksa_oleh')->nullable()->constrained('pengguna')->nullOnDelete();});
  Schema::create('peran', function(Blueprint $t){$t->id();$t->string('kode')->unique();$t->string('nama');$t->foreignId('induk_id')->nullable()->constrained('peran')->nullOnDelete();$t->timestamps();});
  Schema::create('izin', function(Blueprint $t){$t->id();$t->string('kode')->unique();$t->string('nama');$t->timestamps();});
  Schema::create('peran_izin', function(Blueprint $t){$t->id();$t->foreignId('peran_id')->constrained('peran')->cascadeOnDelete();$t->foreignId('izin_id')->constrained('izin')->cascadeOnDelete();$t->unique(['peran_id','izin_id']);});
  Schema::create('pengguna_peran', function(Blueprint $t){$t->id();$t->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();$t->foreignId('peran_id')->constrained('peran')->cascadeOnDelete();$t->timestamp('berlaku_sampai')->nullable();$t->timestamps();$t->unique(['pengguna_id','peran_id']);});
  Schema::create('sesi_akun', function(Blueprint $t){$t->id();$t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();$t->string('session_id')->unique();$t->string('perangkat')->nullable();$t->string('ip',45)->nullable();$t->timestamp('kedaluwarsa');$t->timestamps();});
  Schema::create('jobs', function(Blueprint $t){$t->bigIncrements('id');$t->string('queue')->index();$t->longText('payload');$t->unsignedTinyInteger('attempts');$t->unsignedInteger('reserved_at')->nullable();$t->unsignedInteger('available_at');$t->unsignedInteger('created_at');});
  Schema::create('job_batches', function(Blueprint $t){$t->string('id')->primary();$t->string('name');$t->integer('total_jobs');$t->integer('pending_jobs');$t->integer('failed_jobs');$t->longText('failed_job_ids');$t->mediumText('options')->nullable();$t->integer('cancelled_at')->nullable();$t->integer('created_at');$t->integer('finished_at')->nullable();});
  Schema::create('failed_jobs', function(Blueprint $t){$t->bigIncrements('id');$t->string('uuid')->unique();$t->text('connection');$t->text('queue');$t->longText('payload');$t->longText('exception');$t->timestamp('failed_at')->useCurrent();});
  Schema::create('reset_admin_token', function(Blueprint $t){$t->id();$t->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();$t->string('token_hash',64)->unique();$t->foreignId('dibuat_oleh')->constrained('pengguna');$t->timestamp('berakhir_pada');$t->timestamp('dipakai_pada')->nullable();$t->timestamps();});
  Schema::create('alamat_member', function(Blueprint $t){$t->id();$t->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();$t->string('label')->default('Rumah');$t->string('nama_penerima');$t->string('no_wa',20);$t->text('alamat');$t->string('provinsi');$t->string('kota');$t->string('kecamatan');$t->string('kode_pos',10)->nullable();$t->boolean('utama')->default(false);$t->timestamps();});
  Schema::create('identitas_eksternal', function(Blueprint $t){$t->id();$t->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();$t->string('penyedia',30);$t->string('id_penyedia');$t->string('email')->nullable();$t->timestamps();$t->unique(['penyedia','id_penyedia']);});
  Schema::create('riwayat_masuk', function(Blueprint $t){$t->id();$t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();$t->string('email');$t->boolean('berhasil');$t->string('ip',45)->nullable();$t->text('perangkat')->nullable();$t->timestamp('terjadi_pada')->useCurrent();});
  Schema::create('mutasi_stok', function(Blueprint $t){$t->id();$t->foreignId('produk_id')->constrained('produk');$t->foreignId('pesanan_id')->nullable()->constrained('pesanan')->nullOnDelete();$t->integer('jumlah');$t->string('alasan');$t->foreignId('oleh')->nullable()->constrained('pengguna')->nullOnDelete();$t->timestamps();});
  Schema::create('notifikasi', function(Blueprint $t){$t->id();$t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->cascadeOnDelete();$t->string('jenis');$t->string('judul');$t->text('isi')->nullable();$t->string('url')->nullable();$t->timestamp('dibaca_pada')->nullable();$t->timestamps();});
  Schema::create('voucher_pemakaian', function(Blueprint $t){$t->id();$t->foreignId('voucher_id')->constrained('voucher');$t->foreignId('pesanan_id')->nullable()->constrained('pesanan')->nullOnDelete();$t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();$t->string('status')->default('terpakai');$t->timestamps();});
  Schema::create('terjemahan', function(Blueprint $t){$t->id();$t->string('kunci')->unique();$t->text('teks_id');$t->text('en')->nullable();$t->timestamps();});
  Schema::create('ringkasan_harian', function(Blueprint $t){$t->id();$t->date('tanggal')->unique();$t->unsignedInteger('jumlah_pesanan')->default(0);$t->unsignedBigInteger('omzet')->default(0);$t->unsignedInteger('item_terjual')->default(0);$t->timestamps();});
  Schema::create('simulasi_pembayaran', function(Blueprint $t){$t->id();$t->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();$t->string('reference')->unique();$t->string('idempotency_key')->unique();$t->string('status',20)->default('menunggu');$t->string('signature',64);$t->json('payload')->nullable();$t->timestamps();});
  Schema::create('kunci_api', function(Blueprint $t){$t->id();$t->string('nama');$t->string('kunci_hash',64)->unique();$t->string('peran')->default('read');$t->unsignedInteger('kuota_harian')->default(100);$t->boolean('aktif')->default(true);$t->timestamp('terakhir_dipakai')->nullable();$t->timestamps();});
  Schema::create('ai_log', function(Blueprint $t){$t->id();$t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();$t->text('perintah');$t->longText('jawaban')->nullable();$t->string('model')->nullable();$t->unsignedInteger('token')->default(0);$t->decimal('biaya',12,4)->default(0);$t->string('status',30);$t->timestamps();});
  Schema::create('persetujuan', function(Blueprint $t){$t->id();$t->string('jenis');$t->unsignedBigInteger('rujukan_id');$t->foreignId('diajukan_oleh')->constrained('pengguna');$t->foreignId('disetujui_oleh')->nullable()->constrained('pengguna');$t->string('status')->default('menunggu');$t->unsignedBigInteger('nilai')->default(0);$t->text('catatan')->nullable();$t->timestamps();});
  Schema::create('catatan_internal', function(Blueprint $t){$t->id();$t->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();$t->foreignId('admin_id')->constrained('pengguna');$t->text('isi');$t->timestamps();});
  Schema::create('produk_harga_riwayat', function(Blueprint $t){$t->id();$t->foreignId('produk_id')->constrained('produk');$t->unsignedBigInteger('harga_lama');$t->unsignedBigInteger('harga_baru');$t->unsignedBigInteger('harga_diskon_lama')->nullable();$t->unsignedBigInteger('harga_diskon_baru')->nullable();$t->foreignId('diubah_oleh')->nullable()->constrained('pengguna')->nullOnDelete();$t->timestamps();});
  Schema::create('paket_bundling', function(Blueprint $t){$t->id();$t->string('nama');$t->unsignedBigInteger('harga');$t->boolean('aktif')->default(true);$t->timestamps();});
  Schema::create('paket_bundling_item', function(Blueprint $t){$t->id();$t->foreignId('paket_id')->constrained('paket_bundling')->cascadeOnDelete();$t->foreignId('produk_id')->constrained('produk');$t->unsignedInteger('jumlah')->default(1);$t->timestamps();});
 }
 public function down(): void {
  Schema::table('pengajuan_retur',function(Blueprint $t){$t->dropColumn(['video_path','foto_path']);});
  Schema::table('bukti_pembayaran',function(Blueprint $t){$t->dropConstrainedForeignId('diperiksa_oleh');$t->dropColumn(['status','alasan_tolak']);});
  foreach(['reset_admin_token','simulasi_pembayaran','failed_jobs','job_batches','jobs','sesi_akun','pengguna_peran','peran_izin','izin','peran','catatan_internal','paket_bundling_item','paket_bundling','produk_harga_riwayat','persetujuan','ai_log','kunci_api','ringkasan_harian','terjemahan','voucher_pemakaian','notifikasi','mutasi_stok','riwayat_masuk','identitas_eksternal','alamat_member'] as $x) Schema::dropIfExists($x);
  Schema::table('pesanan',function(Blueprint $t){$t->dropConstrainedForeignId('pengguna_id');$t->dropConstrainedForeignId('voucher_id');$t->dropColumn(['alasan_batal','dibatalkan_oleh','banding_sampai','retur_sampai']);});
  Schema::table('pengguna',function(Blueprint $t){$t->dropColumn(['totp_secret','totp_aktif','wajib_ganti_password','gagal_login','terkunci_sampai','login_terakhir']);});
 }
};
