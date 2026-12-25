# Kinerja, backup, dan pemulihan

## Data uji dan EXPLAIN

Gunakan database uji saja. Jalankan `database/sql/performance_fixture.sql`, lalu `CALL sp_buat_data_uji_kinerja(30000);`. Jalankan EXPLAIN query sebelum indeks, buat indeks `idx_fixture_status_date`, lalu ulangi EXPLAIN. Simpan hasil kedua perintah sebagai bukti penerimaan. Jangan memasukkan data sintetis ke database toko.

## Slow query log dan monitor aplikasi

Untuk MariaDB/MySQL lokal, aktifkan sementara di `my.ini`/`my.cnf` pada bagian `[mysqld]`:

```ini
slow_query_log=1
slow_query_log_file=slow-query.log
long_query_time=1
log_queries_not_using_indexes=0
```

Restart MySQL, jalankan skenario laporan dan katalog, lalu tinjau log. Aplikasi juga mencatat query di atas `DB_SLOW_QUERY_THRESHOLD_MS` ke log Laravel, dengan fingerprint dan tanpa nilai binding.

## Backup dan restore aman

- Backup harian: `scripts/backup-mysql.bat`; membuat dump transaksi konsisten, routines, triggers, events, koordinat binary log, dan SHA-256 di folder `backups/`.
- Jadwalkan dengan `scripts/install-backup-task.ps1 -Time 02:00`. Task memakai S4U dan mencatat hasil di `backups/backup.log`.
- Restore uji: `scripts/restore-mysql.bat backups\\nama-file.sql`; hanya memulihkan ke database tetap `toko_restore_test`. Skrip menulis ulang `USE` dan menolak perintah `CREATE/DROP DATABASE`. Jangan gunakan dump langsung ke database produksi sebagai pengujian.
- Batasi akses folder backup dan simpan salinan terenkripsi di lokasi terpisah.

## Point-in-time recovery (PITR)

Aktifkan binary log pada MariaDB (`log_bin`, `server_id`, format ROW, `sync_binlog=1`, dan `innodb_flush_log_at_trx_commit=1`). Backup menyertakan koordinat file/posisi. Uji pemulihan dengan `scripts/restore-pitr-test.ps1`, berikan binlog berurutan mulai dari file koordinat backup, dan tentukan waktu berhenti. Skrip hanya replay ke `toko_restore_test`, memeriksa dukungan `--rewrite-db`, dan menolak SQL yang masih merujuk database sumber. Simpan binary log di media terpisah.

## Konkurensi dan beban

Buka dua sesi SQL pada database uji dan ikuti `database/sql/concurrency_test.sql`. Sesi A mengunci stok produk dengan `SELECT ... FOR UPDATE`, lalu sesi B mencoba konfirmasi pesanan yang memakai produk sama. Pastikan hanya satu pesanan menghabiskan stok terakhir; sesi lain harus menerima error stok dan tidak mengubah status. Uji HTTP lokal dapat memakai `scripts/load-test.ps1 -Requests 100 -Concurrency 5`. Catat waktu respons, error, CPU/RAM. Hasil uji harus berasal dari laptop/server demo, bukan diasumsikan dari kode.

## Pemulihan bencana

Ikuti `docs/DR-PLAN.md` untuk host bersih, pemulihan database dan file, verifikasi, serta latihan kehilangan database/disk. Rotasi `APP_KEY` dapat membuat data terenkripsi lama tidak terbaca tanpa prosedur re-enkripsi.

Belum ada hasil benchmark, backup terjadwal, restore, PITR, atau simulasi DR yang diklaim pada paket ini; seluruhnya harus dijalankan dan dicatat pada XAMPP.
