# Operasional lokal, backup, dan kinerja

## Scheduler dan queue worker

Jalankan `scripts/start-workers.bat` pada Windows setelah konfigurasi `.env`. Dua jendela terpisah menjalankan `schedule:work` dan `queue:work`; jangan ditutup selama aplikasi demo harus memproses pengingat, sinkronisasi wilayah, pesanan berulang, dan webhook. Untuk uji manual, jalankan `php artisan wilayah:sync` dan `php artisan pesanan:berulang`.

## Backup database XAMPP terjadwal

1. Pastikan `.env` menunjuk database aplikasi yang benar dan kredensial runtime tidak dibagikan.
2. Jalankan `scripts/backup-mysql.bat` untuk membuat dump dengan transaksi konsisten, routine, trigger, event, koordinat binary log (`--master-data=2`), dan checksum SHA-256. File disimpan di `backups/`; log keberhasilan/kegagalan ada di `backups/backup.log`.
3. Untuk jadwal harian pukul 02.00, buka PowerShell sebagai Administrator dan jalankan:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\install-backup-task.ps1 -Time 02:00
```

Task memakai S4U agar dapat berjalan saat pengguna logout tanpa menyimpan password Windows. Backup lokal tetap berisi data pribadi: batasi ACL folder `backups`, gunakan BitLocker atau media terenkripsi, dan salin salinan ke media/offsite yang terlindungi.

Uji manual dengan `scripts/restore-test.ps1 -BackupFile .\backups\NAMA-BACKUP.sql`. Skrip menulis ulang perintah `USE` ke database tetap `toko_restore_test`, menolak perintah `CREATE/DROP DATABASE`, dan tidak mengimpor dump ke database sumber. Periksa jumlah tabel dan jalankan suite uji terhadap database restore tersebut.

## Point-in-time recovery (PITR) MariaDB

PITR memerlukan full backup dan binary log yang berkesinambungan. Pada `my.ini` XAMPP, bagian `[mysqld]` perlu memuat konfigurasi berikut, lalu restart MariaDB:

```ini
server_id=1
log_bin=mysql-bin
binlog_format=ROW
sync_binlog=1
innodb_flush_log_at_trx_commit=1
expire_logs_days=7
```

Verifikasi di phpMyAdmin atau CLI:

```sql
SHOW VARIABLES LIKE 'log_bin';
SHOW VARIABLES LIKE 'binlog_format';
SHOW MASTER STATUS;
SHOW BINARY LOGS;
```

Pastikan `log_bin=ON`, `binlog_format=ROW`, dan file binary log tidak dihapus sebelum full backup yang bergantung padanya kedaluwarsa. Simpan binary log bersama backup dan checksum-nya. Backup yang dibuat oleh skrip menyimpan koordinat file/posisi awal.

Untuk latihan PITR tanpa menyentuh database sumber, salin semua binary log berurutan mulai dari file yang tercatat di dump, kemudian jalankan:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\restore-pitr-test.ps1 -BackupFile .\backups\NAMA-BACKUP.sql -BinlogFiles @('C:\xampp\mysql\data\mysql-bin.000001','C:\xampp\mysql\data\mysql-bin.000002') -StopDateTime '2026-11-14 14:30:00'
```

Sesuaikan nama file dan waktu target. Skrip membaca koordinat dari dump, memastikan file binlog pertama cocok, menggunakan `mysqlbinlog --rewrite-db` untuk memetakan database sumber ke `toko_restore_test`, memeriksa SQL hasil replay, dan hanya menerapkannya ke database uji. Jika versi `mysqlbinlog` tidak mendukung `--rewrite-db`, skrip berhenti aman. Jangan melakukan PITR langsung ke database produksi sebelum latihan restore, pemeriksaan integritas, dan persetujuan pemilik sistem.

## Pemeriksaan query

Contoh pemeriksaan indeks dan rencana eksekusi:

```sql
EXPLAIN SELECT id, nomor, status, created_at
FROM pesanan
WHERE status='menunggu_ongkir'
ORDER BY created_at DESC;

EXPLAIN SELECT pesanan_id, COUNT(*)
FROM percakapan
WHERE pengirim='pembeli' AND dibaca_pada IS NULL
GROUP BY pesanan_id;
```

## Rencana uji beban dan konkurensi

- Buat data sintetis di database uji, bukan data pembeli nyata.
- Jalankan dua checkout terhadap satu stok terakhir, lalu konfirmasi pembayaran bergantian.
- Uji 20, 50, dan 100 request katalog/API; catat waktu respons dan penggunaan memori.
- Periksa slow query log MySQL, `EXPLAIN`, indeks, ukuran lampiran, dan ruang disk.
- Uji backup dan restore sebelum mengaktifkan scheduler/event di database produksi.

Belum ada hasil benchmark, backup terjadwal, restore, atau PITR yang diklaim pada paket ini; prosedur di atas harus dijalankan dan hasilnya dicatat pada XAMPP.

## Database runtime berlapis

Lihat `docs/DATABASE-ROLES.md`. Untuk uji lokal awal, semua koneksi runtime dapat memakai akun XAMPP yang sama. Setelah lulus, buat tiga akun database melalui `database/sql/create_app_roles.sql`, isi kredensial koneksi terpisah di `.env`, lalu ulangi pengujian member, admin, dan API. Jalankan migrasi dengan akun DBA, bukan akun runtime terbatas.

## Penutupan periode dan rekap harian

Admin Utama menutup periode dari halaman laporan setelah rekonsiliasi selesai. Snapshot periode disimpan dan trigger database menolak perubahan nilai finansial/rincian untuk pesanan dengan tanggal resi di periode tertutup; status operasional tetap dapat berubah. Rekap harian dijalankan otomatis pukul 00.15 oleh `laporan:rekap-harian`. Perkiraan omzet bulan berikutnya menggunakan regresi linear sederhana dan bukan jaminan pendapatan.

## Status layanan

Buka `/status` untuk memeriksa koneksi database, disk private, cache, dan heartbeat scheduler. Status scheduler akan `degraded` sampai `php artisan schedule:work` berjalan dan menulis heartbeat.

## Mengisi wilayah offline
Saat internet tersedia, jalankan `php artisan wilayah:sync` atau biarkan scheduler menjalankannya setiap hari. Hasil API Emsifa v2 disimpan di MySQL lokal; respons API eksternal di-cache 12 jam. Default `WILAYAH_SYNC_PROVINCE_CODES=18` menyinkronkan Lampung; isi daftar kode provinsi lain yang dibutuhkan untuk memperluas cakupan. Alternatifnya gunakan CSV hierarki. Sumber Emsifa v2 menyatakan cakupan 38 provinsi, 514 kabupaten/kota, 7.285 kecamatan, dan 83.762 desa/kelurahan; sumber data hulunya merujuk Kepmendagri/BIG.
