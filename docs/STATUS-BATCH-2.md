# Status Batch 2: 50 fitur tambahan lulus uji penerimaan

Tanggal: 22 November 2026. Bukti: `docs/testing/HASIL-UJI-BATCH2.md` (150 kriteria uji, semua lolos, dijalankan dari database kosong setelah batch 1). Batch 1 tetap lolos penuh (50/50 fitur, 114/114 kriteria) pada database yang sama.

## Progres terhadap target 90% (156 fitur)
| Kategori | Lolos | Dari | Target 90% | Kurang |
|---|---:|---:|---:|---:|
| Login dan Autentikasi | 17 | 20 | 18 | 1 |
| Pengguna, Peran, dan Hak Akses | 12 | 13 | 12 | 0 |
| Data Induk dan Skema | 15 | 15 | 14 | 0 |
| Transaksi dan Proses Bisnis | 15 | 17 | 16 | 1 |
| Laporan dan Analitik | 8 | 14 | 13 | 5 |
| Audit, Log, dan Kepatuhan | 11 | 12 | 11 | 0 |
| Logika di Dalam Basis Data | 11 | 12 | 11 | 0 |
| Kinerja, Pemulihan, dan Mutu | 0 | 14 | 13 | 13 |
| Integrasi Kecerdasan Buatan | 0 | 11 | 10 | 10 |
| Integrasi Layanan dan API | 0 | 11 | 10 | 10 |
| Keamanan Aplikasi dan Data | 10 | 11 | 10 | 0 |
| Pengalaman Pengguna dan Fitur Pendukung | 0 | 10 | 9 | 9 |
| Operasional dan Mutu Perangkat Lunak | 1 | 10 | 9 | 8 |
| **Total** | **100** | **170** | **156** | **56** |

Kategori yang sudah mencapai 90%: Hak Akses, Data Induk, Audit, Logika Database, dan Keamanan. Login dan Transaksi kurang 1 fitur lagi.

## 50 fitur batch 2
Login: 07 10 82 85 87 88 89. Hak akses: 18 21 22 91 92. Keamanan data: 143 144 148 149 150. Audit dan log: 57 60 61 108 109 (108: pemberitahuan keamanan). Data induk: 28 32 33 93 94 95 96. Transaksi: 38 42 43 62 97 99 101 102. Laporan: 45 46 47 48 49 51 52 53. Logika database: 68 69 71 111 112.

## Cara menjalankan ulang
1. Terapkan migrasi 000016 sampai 000022 memakai akun database yang boleh ALTER (misalnya root), lalu jalankan ulang `docs/security/mysql_roles.sql` dengan password asli. Skrip itu kini juga membuat akun `toko_cs` dan `toko_gudang` (hanya membaca view).
2. Aktifkan penjadwal event: `SET GLOBAL event_scheduler = ON;` dan tambahkan `event_scheduler=ON` di my.cnf.
3. Di `.env` untuk uji: `toko.mailFileTransport = true` (surel ditulis ke writable/mail) dan `toko.errorProbe = true` (rute uji galat). Keduanya harus `false` di server nyata.
4. Jalankan server, lalu: `PROJECT=. BASE=http://127.0.0.1:8099 python3 tests/acceptance/acceptance_batch2.py` (butuh `php spark toko:buat-admin-utama` otomatis oleh skrip, serta `pip install requests`).
5. Dokumen turunan: `python3 scripts/gen_docs.py` (kamus data, ERD, aturan FK) dan `python3 scripts/gen_routine_docs.py` (pustaka routine). Uji routine: `python3 tests/database/run_routine_tests.py`.

## Perubahan penting
Login: surel lewat Mailer (transport berkas untuk uji), TOTP sekali pakai, sesi terhubung perangkat tepercaya, pemberitahuan keamanan, pelepasan akun Google dengan penjelasan. Data pribadi: halaman data terenkripsi, persetujuan privasi berversi, permintaan hapus data bersatus dan berbatas 30 hari, ekspor pengguna tersamarkan, UploadGuard untuk semua unggahan. Persetujuan: retur per barang, persetujuan bertingkat (>= Rp500.000 butuh dua orang berbeda), keputusan dokumen tak dapat diubah, pemisahan tugas dijaga trigger. Laporan: tabel silang dinamis, peringkat, perbandingan periode, penyaring aman, isi menurut izin (laporan.keuangan). Basis data: event terjadwal, prosedur kursor, view berlapis untuk peran terbatas, log kesalahan terstruktur, verifikasi rantai audit dari halaman admin.

## Yang belum
Sisa 70 fitur belum dikerjakan atau diuji (Kinerja, AI, API, Pengalaman Pengguna, sebagian Laporan dan Operasional). Uji berjalan di MariaDB 10.11; jalankan juga di MySQL 8.0. PHPUnit belum dijalankan.
