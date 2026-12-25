# Status Tahap 1: 50 fitur lulus uji penerimaan

Tanggal: 16 November 2026. Bukti: `docs/testing/HASIL-UJI-50-FITUR.md` (114 kriteria uji, semua lolos, dijalankan dari database kosong).

## Cara menjalankan ulang
1. Siapkan proyek sesuai README (migrasi, lalu `docs/security/mysql_roles.sql` dengan password asli, isi `.env`).
2. Jalankan server: `php spark serve --port 8099` (mode `CI_ENVIRONMENT = production` disarankan agar hasil tidak terganggu debug toolbar).
3. Jalankan: `PROJECT=. BASE=http://127.0.0.1:8099 python3 tests/acceptance/acceptance_50.py`.
   Skrip membuat Admin Utama uji, memakai HTTP dan SQL nyata, lalu menulis ulang `HASIL-UJI-50-FITUR.md`, `BUKTI-SQLI-LOGIN.md`, dan `MATRIKS-HAK-AKSES-CI4.md`.
4. Dokumen skema dibuat dari basis data: `python3 scripts/gen_docs.py` (kamus data, ERD, aturan FK).

## 50 fitur tahap 1 (prasyarat lengkap)
Login: 01 02 03 04 05 06 08 09 11 12. Hak akses: 13 14 15 16 17 19 20. Data induk: 23 24 25 26 27 29 30 31. Transaksi: 34 35 36 37 39 40 41 44. Audit: 54 55 56 58 59. Logika basis data: 63 64 65 66 67 70. Keamanan: 140 141 142 145 146. Operasional: 168.

## Perbaikan yang dilakukan
Boot: berkas starter CI4 yang hilang, `spark` dan `public/index.php` yang salah, `Logger`, `App`, dan alias `Filters`. Konfigurasi: kunci `database.default.*` ganda di `env`, API dikecualikan dari CSRF, simulasi pembayaran dikunci flag `toko.allowPaymentSimulation`, `env.production.example`.
Fungsional: unggah bukti pembayaran/video/retur yang selalu error 500 (mime dibaca setelah file dipindah), peran kustom (kolom `pengguna.peran` bukan ENUM lagi), cabut peran, tambah izin dari web, pewarisan izin peran induk dari peran anak, menu berbasis izin, riwayat masuk, pencarian dan halaman pada daftar produk dan kategori, ekspor tercatat di audit.
Basis data: kunci periode dipaksa trigger plus buka periode beralasan, trigger audit tambah dan hapus, trigger status akhir pesanan, FK dan CHECK untuk status, function validasi yang dipakai trigger, kode galat `sp_reservasi_produk`, hak akun aplikasi per tabel (audit hanya INSERT).
Keamanan: CSP aktif tanpa skrip sebaris, kueri katalog berparameter, kebijakan sandi tunggal dan daftar sandi umum diperluas.

## Yang belum dikerjakan
120 fitur lain belum diuji. Status di `katalog-170-fitur.json` hanya menandai 50 fitur ini sebagai terpenuhi; sisanya tetap belum dihitung. Uji dijalankan di MariaDB 10.11, jalankan juga di MySQL 8.0 sebelum demo. PHPUnit belum dijalankan (uji statis `php tests/run-static-tests.php` lolos).
