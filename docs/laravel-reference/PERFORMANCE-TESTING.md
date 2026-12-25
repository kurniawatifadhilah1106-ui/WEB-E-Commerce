# Uji kinerja dan konkurensi

## Dataset sintetis

`database/sql/performance_fixture.sql` membuat tabel terpisah `data_uji_kinerja` dan prosedur `sp_buat_data_uji_kinerja(30000)`. Jalankan hanya pada database uji. Prosedur membatasi jumlah baris 1–100.000; tidak menambah atau mengubah data toko.

## Rencana query

Jalankan `database/sql/performance_explain.sql` sebelum dan sesudah migration indeks. Simpan output `EXPLAIN FORMAT=JSON`, periksa `access_type`, `key`, perkiraan rows, dan `filesort`. Indeks yang ditambahkan migration 000046 mencakup tanggal/status pesanan, pesanan per member, produk/kategori, aktivitas per hash IP, audit per entitas, dan notifikasi per pengguna.

## Konkurensi stok

Ikuti dua sesi pada `database/sql/concurrency_test.sql`. Untuk pengujian aplikasi, buat dua pesanan yang memperebutkan stok terakhir dan konfirmasi pembayaran secara bersamaan. Hasil yang benar: satu transaksi sukses, transaksi kedua ditolak karena stok tidak cukup; stok tidak boleh negatif.

## Load test

Jalankan di lingkungan uji dengan data sintetis. Catat jumlah pengguna virtual, durasi, throughput, p95/p99, error rate, dan versi PHP/MariaDB. Uji minimal katalog, pencarian, detail produk, login, checkout, dashboard laporan, dan API. Jangan jalankan load test pada database produksi.

## Keterbatasan bukti

EXPLAIN, generator, dan skenario konkurensi adalah prosedur uji yang disediakan. Hasil aktual belum boleh diklaim sebelum output dari database target disimpan sebagai bukti.

Untuk uji dua konfirmasi pembayaran sungguhan secara paralel, siapkan pada `toko_test` satu produk dengan stok 1 dan dua pesanan berbeda yang masing-masing berisi satu unit produk tersebut, keduanya berstatus `menunggu_konfirmasi`. Jalankan:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\test-concurrency.ps1 -ProductId 1 -OrderA 101 -OrderB 102 -AdminId 1
```

Ganti ID dengan fixture uji. Skrip hanya menerima database `toko_test`, menjalankan dua proses MySQL secara paralel, dan memverifikasi tepat satu pesanan menjadi `dikemas` serta stok akhir 0. Procedure mengunci baris produk sebelum pemeriksaan stok agar transaksi kedua membaca stok setelah transaksi pertama selesai.
