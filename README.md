# Toko Online — CodeIgniter 4 + MySQL

Proyek pembangunan ulang Toko Online dari Laravel ke CodeIgniter 4. Proyek Laravel asli dipertahankan sebagai referensi sampai migrasi, pengujian, dan verifikasi data selesai.

## Sasaran kontrak PBD

Katalog resmi berisi 170 fitur dalam 13 kategori. Target pemilik proyek adalah minimal 90% per kategori dan minimal 156/170 fitur. Daftar fitur, prasyarat, dan kriteria penerimaan tersimpan di `docs/katalog-170-fitur.json` dan `docs/matriks-170-fitur.csv`. Status CI4 membedakan implementasi kode awal dari hasil pengujian. Keberadaan kode/tabel tidak otomatis membuat fitur lulus; semua fitur tetap `dihitung_terpenuhi=false` sampai acceptance test integrasi CI4 dan MySQL berhasil.

| Kategori | Fitur | Target 90% |
|---|---:|---:|
| Login dan Autentikasi | 20 | 18 |
| Pengguna, Peran, dan Hak Akses | 13 | 12 |
| Data Induk dan Skema | 15 | 14 |
| Transaksi dan Proses Bisnis | 17 | 16 |
| Laporan dan Analitik | 14 | 13 |
| Audit, Log, dan Kepatuhan | 12 | 11 |
| Logika di Dalam Basis Data | 12 | 11 |
| Kinerja, Pemulihan, dan Mutu | 14 | 13 |
| Integrasi Kecerdasan Buatan | 11 | 10 |
| Integrasi Layanan dan API | 11 | 10 |
| Keamanan Aplikasi dan Data | 11 | 10 |
| Pengalaman Pengguna dan Fitur Pendukung | 10 | 9 |
| Operasional dan Mutu Perangkat Lunak | 10 | 9 |
| **Total** | **170** | **156** |

## Persyaratan
- PHP 8.1+ (disarankan PHP 8.3/8.4) dan ekstensi `intl`, `mbstring`, `mysqli`, `curl`, `fileinfo`, `openssl`.
- Composer 2, MySQL 8.0+, XAMPP.

## Instalasi Windows/XAMPP
1. Ekstrak folder `Toko-Online-CI4` ke `C:\xampp\htdocs\Toko-Online-CI4`.
2. Buat database baru bernama `toko_ci4` dengan collation `utf8mb4_unicode_ci`. Jangan gunakan database Laravel yang aktif.
3. Salin `env` menjadi `.env`, atur `app.baseURL`, `database.default.*`, dan `CI_ENVIRONMENT = development` (lokal). Untuk server nyata pakai `env.production.example`.
4. Jalankan `composer install`.
5. Jalankan migrasi CI4: `php spark migrate`, lalu jalankan `docs/security/mysql_roles.sql` (ganti kedua password), dan isi `database.default.*` dengan `toko_app` serta `database.reporting.*` dengan `toko_report`. Tanpa langkah ini halaman laporan, audit, dan `/health/metrics` error.
6. Jalankan server: `php spark serve` lalu buka `http://localhost:8080`.
7. Jalankan verifikasi pada database uji terpisah: `powershell -ExecutionPolicy Bypass -File scripts/verify-local.ps1`.

## Status uji
Batch 1 (50 fitur): `docs/STATUS-TAHAP-1.md`. Batch 2 (50 fitur tambahan, total 100 dari 170): `docs/STATUS-BATCH-2.md`.

## Cakupan kode tahap 5

- Matriks katalog saat ini mencatat 165 dari 170 fitur memiliki implementasi kode, dan target 90% per kategori tercapai pada tingkat cakupan kode.
- 5 fitur belum dibangun: 84, 86, 90, 116, dan 120.
- 100 fitur (tahap 1 dan batch 2) terbukti lulus uji penerimaan di MySQL, sedangkan 65 fitur lain sudah dikodekan tetapi uji integrasinya belum lolos atau belum dijalankan. Periksa `docs/STATUS-PEMBANGUNAN.md` untuk status rinci dan bukti yang masih diperlukan.

## Aturan migrasi
- Jangan menghapus atau menimpa folder Laravel.
- Jangan menjalankan migrasi CI4 pada database produksi/Laravel. Gunakan database `toko_ci4` yang baru.
- Migration dan SQL Laravel di `docs/laravel-reference/` adalah bahan referensi, bukan migration CI4 yang bisa langsung dieksekusi.
- Status fitur hanya boleh berubah menjadi `terpenuhi` setelah implementasi CI4 ada dan pengujian yang relevan lulus.
- Jika hanya sebagian kriteria uji yang dipenuhi, tandai `parsial`; jika belum ada, `belum`.

## Rencana porting
1. Fondasi aplikasi, konfigurasi, keamanan, skema pengguna/role/permission.
2. Autentikasi, sesi, verifikasi, pemulihan akun.
3. Produk, kategori, foto, katalog dan pencarian.
4. Keranjang, checkout, pesanan, pembayaran manual, stok, retur/refund.
5. Member, poin, voucher, ulasan, notifikasi.
6. Admin, laporan, audit, API, webhook, AI dan operasi.
7. Uji regresi, backup/restore, dokumentasi dan demo.

## Catatan status
Paket ini memiliki implementasi kode untuk 165/170 fitur, dengan 100 fitur terbukti lulus uji. Target 156 fitur belum seluruhnya terbukti lulus. PHPUnit, migration MySQL, alur HTTP, OAuth/SMTP, konkurensi, beban, dan pemulihan harus lulus sebelum fitur dihitung terpenuhi.


## Modul transaksi awal

Tahap ini menambahkan keranjang, checkout transaksional, reservasi stok 24 jam, mutasi stok, riwayat status, pembayaran, pengiriman, retur, API/webhook, antrean, notifikasi, audit, privasi, dan tabel tata kelola. Migration bersifat additive dan tidak menghapus tabel yang sudah ada. Jalankan `php spark migrate` setelah konfigurasi `.env`. Modul yang membutuhkan provider eksternal (OAuth, pembayaran, surel, AI, kurir) memerlukan kredensial dan pengujian integrasi sebelum dinyatakan selesai.


## Email dan keamanan akun

Salin `env` ke `.env`, lalu isi `encryption.key` dengan kunci acak minimal 32 karakter dan `TOKO_DATA_ENCRYPTION_KEY` dengan 64 karakter heksadesimal (`php -r "echo bin2hex(random_bytes(32));"`). Isi SMTP untuk verifikasi email serta reset kata sandi. Jangan gunakan satu kunci untuk dua tujuan bila kebijakan keamanan server mensyaratkan pemisahan kunci. Secret TOTP disimpan terenkripsi AES-256-GCM. Jika SMTP belum disetel, pendaftaran tetap membuat akun dan token verifikasi, tetapi email tidak akan terkirim sehingga member belum dapat masuk.

## Pengelolaan hak akses

Admin Utama dapat membuka `/admin/akses` untuk mengelola peran dan izin. Admin biasa hanya mendapat izin operasional dan tidak dapat mengelola hak akses maupun pengaturan toko. Pengguna dapat membuka `/akun/keamanan` untuk TOTP dan sesi perangkat.

Google OAuth membutuhkan `google.clientId`, `google.clientSecret`, dan `google.redirectUri` pada `.env`, serta redirect URI yang sama persis di Google Cloud Console. Masuk Google tidak otomatis menggabungkan akun yang emailnya sudah terdaftar; pengguna harus masuk dahulu lalu menghubungkan Google dari halaman Keamanan Akun. Tautan masuk tanpa sandi berlaku 15 menit. Perangkat tepercaya berlaku 30 hari dan hanya dapat didaftarkan setelah 2FA aktif serta kode TOTP diverifikasi.

Untuk pembatasan hak minimum MySQL, lihat `docs/security/mysql_roles.sql`. Jalankan migration menggunakan akun database berhak DDL terlebih dahulu; setelah selesai, ubah `database.default.username/password` pada `.env` menjadi `toko_app` (CRUD/EXECUTE tanpa DDL). Laporan memakai koneksi terpisah `database.reporting.*` dengan akun `toko_report` yang hanya memiliki SELECT. Pastikan password pada skrip SQL dan `.env` sama dan bukan placeholder.

Perintah tugas terjadwal: `php spark toko:proses-tenggat` (jalankan per jam) dan `php spark toko:proses-pesanan-berulang` (jalankan harian). Keduanya perlu dijadwalkan lewat Windows Task Scheduler. Untuk upload video unboxing 500 MB, atur `upload_max_filesize=500M` dan `post_max_size=520M` di `php.ini`, kemudian restart Apache.

Perintah laporan: `php spark toko:perbarui-rekap-harian` (jadwalkan harian) dan `php spark toko:kirim-laporan-terjadwal` (jadwalkan harian; SMTP wajib). Laporan memakai koneksi MySQL SELECT-only.

Perintah audit: `php spark toko:verifikasi-audit`, `php spark toko:deteksi-aktivitas-mencurigakan`, dan `php spark toko:arsip-audit`. Jalankan deteksi secara berkala dan arsip minimal bulanan. Migration audit menggunakan trigger MySQL 8 dan belum dianggap lulus sebelum diuji di server MySQL.

## Pemeriksaan lokal Windows/XAMPP

Setelah `.env` dibuat dan database MySQL kosong `toko_ci4` disiapkan, jalankan PowerShell dari folder proyek:

```powershell
Set-ExecutionPolicy -Scope Process Bypass
.\scripts\verify-local.ps1
```

Script memeriksa ekstensi PHP, memasang dependency, membuat database uji `toko_test`, menjalankan migration, PHPUnit termasuk tes MySQL, uji konkurensi reservasi stok, dan pemeriksaan statis. Script tidak mengubah database Laravel atau database aplikasi `toko_ci4`.
