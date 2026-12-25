# Pustaka Routine Basis Data Toko Online

Dibuat otomatis oleh `scripts/gen_routine_docs.py` dari skema `toko_ci4`: 15 function/procedure, 40 trigger, 3 event. Setiap objek punya penjelasan dan contoh pemakaian. Uji otomatis: `python3 tests/database/run_routine_tests.py`.

## Function dan Procedure

### `fn_harga_setelah_diskon` (function)

Harga setelah dipotong diskon nominal; NULL bila diskon lebih besar dari harga.

Parameter: `IN p_harga bigint(20)`; `IN p_diskon bigint(20)`

Contoh pemakaian:

```sql
SELECT fn_harga_setelah_diskon(100000, 10000);  -- 90000
```

### `fn_total_item` (function)

Menghitung subtotal satu rincian (harga x jumlah). Menghasilkan NULL bila harga negatif atau jumlah negatif.

Parameter: `IN p_harga bigint(20)`; `IN p_jumlah int(11)`

Contoh pemakaian:

```sql
SELECT fn_total_item(25000, 4);  -- 100000
```

### `fn_valid_email` (function)

Memeriksa format email (1 = valid). Dipakai trigger pengguna.

Parameter: `IN p_email varchar(190)`

Contoh pemakaian:

```sql
SELECT fn_valid_email('nama@contoh.id');  -- 1
```

### `fn_valid_kode` (function)

Memeriksa format kode peran/izin: huruf kecil, angka, titik, garis bawah, diawali huruf.

Parameter: `IN p_kode varchar(100)`

Contoh pemakaian:

```sql
SELECT fn_valid_kode('produk.view');  -- 1
```

### `fn_valid_telepon` (function)

Memeriksa nomor seluler Indonesia (08xx, 62xx, +62xx).

Parameter: `IN p_telp varchar(30)`

Contoh pemakaian:

```sql
SELECT fn_valid_telepon('081234567890');  -- 1
```

### `sp_anonimisasi_pengguna` (procedure)

Menganonimkan data pribadi pengguna (hak penghapusan data); Admin Utama dilindungi.

Parameter: `IN p_user_id bigint(20) unsigned`; `IN p_actor_id bigint(20) unsigned`; `OUT p_ok tinyint(4)`; `OUT p_message varchar(255)`

Contoh pemakaian:

```sql
CALL sp_anonimisasi_pengguna(25, 25, @ok, @pesan);
```

### `sp_batch_audit_review` (procedure)

Memproses sejumlah pengguna aktif untuk tinjauan hak akses berkala (batas 1-500).

Parameter: `IN p_limit int(11)`; `OUT p_count int(11)`

Contoh pemakaian:

```sql
CALL sp_batch_audit_review(100, @jumlah);
```

### `sp_buka_periode` (procedure)

Membuka kembali periode terkunci; wajib beralasan minimal 10 karakter dan tercatat di riwayat_periode.

Parameter: `IN p_tahun int(11)`; `IN p_bulan int(11)`; `IN p_actor bigint(20) unsigned`; `IN p_alasan varchar(255)`; `OUT p_ok tinyint(4)`; `OUT p_message varchar(255)`

Contoh pemakaian:

```sql
CALL sp_buka_periode(2026, 10, 1, 'Koreksi data penjualan', @ok, @pesan);
```

### `sp_hitung_denda_terlambat` (procedure)

Memakai kursor untuk menghitung biaya keterlambatan pesanan belum dibayar (persen per jam, dengan batas maksimal). Aman dijalankan ulang.

Parameter: `IN p_persen_per_jam decimal(5,2)`; `IN p_maks_persen decimal(5,2)`; `OUT p_diproses int(11)`

Contoh pemakaian:

```sql
CALL sp_hitung_denda_terlambat(0.5, 5, @n); SELECT @n;
```

### `sp_lepas_reservasi_kedaluwarsa` (procedure)

Memakai kursor untuk membatalkan semua pesanan yang reservasinya sudah kedaluwarsa, mengembalikan stok, dan mencatat riwayat. Dijadwalkan event ev_lepas_reservasi_kedaluwarsa.

Parameter: `OUT p_dibatalkan int(11)`

Contoh pemakaian:

```sql
CALL sp_lepas_reservasi_kedaluwarsa(@n); SELECT @n;
```

### `sp_lepas_reservasi_pesanan` (procedure)

Mengembalikan stok seluruh reservasi aktif sebuah pesanan dan mencatat mutasi pembalikan.

Parameter: `IN p_order_id bigint(20) unsigned`; `IN p_actor_id bigint(20) unsigned`; `OUT p_released int(11)`

Contoh pemakaian:

```sql
CALL sp_lepas_reservasi_pesanan(12, 1, @dilepas);
```

### `sp_pesanan_member` (procedure)

Daftar pesanan terbaru seorang pelanggan (maksimal 100).

Parameter: `IN p_user_id bigint(20) unsigned`; `IN p_limit int(11)`

Contoh pemakaian:

```sql
CALL sp_pesanan_member(25, 20);
```

### `sp_refresh_rekap_penjualan` (procedure)

Membangun ulang rekap penjualan harian 90 hari terakhir (idempotent). Dijadwalkan event ev_refresh_daily_sales.

Contoh pemakaian:

```sql
CALL sp_refresh_rekap_penjualan();
```

### `sp_reservasi_produk` (procedure)

Menahan stok untuk satu rincian pesanan secara atomik. Keluaran: kode galat OK, STOK_TIDAK_CUKUP, PRODUK_TIDAK_TERSEDIA, JUMLAH_TIDAK_VALID, PESANAN_TIDAK_ADA.

Parameter: `IN p_order_id bigint(20) unsigned`; `IN p_produk_id bigint(20) unsigned`; `IN p_jumlah int(10) unsigned`; `IN p_actor_id bigint(20) unsigned`; `OUT p_ok tinyint(4)`; `OUT p_pesan varchar(255)`; `OUT p_kode varchar(30)`

Contoh pemakaian:

```sql
CALL sp_reservasi_produk(12, 3, 1, NULL, @ok, @pesan, @kode); SELECT @ok, @pesan, @kode;
```

### `sp_tutup_periode` (procedure)

Mengunci periode bulanan; data keuangan periode itu tidak dapat diubah (dijaga trigger).

Parameter: `IN p_tahun int(11)`; `IN p_bulan int(11)`; `IN p_actor bigint(20) unsigned`; `OUT p_ok tinyint(4)`; `OUT p_message varchar(255)`

Contoh pemakaian:

```sql
CALL sp_tutup_periode(2026, 10, 1, @ok, @pesan);
```

## Trigger

| Trigger | Tabel | Waktu | Peristiwa | Fungsi |
|---|---|---|---|---|
| `trg_audit_hash_after_insert` | `audit_log` | AFTER | INSERT | Menghitung dan menyimpan hash berantai setiap baris audit baru. |
| `trg_audit_immutable_delete` | `audit_log` | BEFORE | DELETE | Menolak penghapusan baris audit. |
| `trg_audit_immutable_update` | `audit_log` | BEFORE | UPDATE | Menolak perubahan baris audit. |
| `trg_izin_validate_insert` | `izin` | BEFORE | INSERT | Menolak kode izin berformat salah saat ditambah. |
| `trg_izin_validate_update` | `izin` | BEFORE | UPDATE | Menolak kode izin berformat salah saat diubah. |
| `trg_keputusan_no_delete` | `keputusan_dokumen` | BEFORE | DELETE | Keputusan dokumen tidak boleh dihapus. |
| `trg_keputusan_no_update` | `keputusan_dokumen` | BEFORE | UPDATE | Keputusan dokumen tidak boleh diubah. |
| `trg_keputusan_sod` | `keputusan_dokumen` | BEFORE | INSERT | Pemisahan tugas: pembuat dokumen tidak boleh memutuskan dokumennya sendiri. |
| `trg_kurs_no_overlap` | `kurs_mata_uang` | BEFORE | INSERT | Menolak kurs yang rentang berlakunya tumpang tindih untuk pasangan mata uang yang sama. |
| `trg_stock_movement_validate` | `mutasi_stok` | BEFORE | INSERT | Memastikan mutasi stok seimbang (stok sesudah = sebelum + jumlah) dan tidak negatif. |
| `trg_pengguna_atasan_guard` | `pengguna` | BEFORE | UPDATE | Menolak pengguna menjadi atasan dirinya sendiri. |
| `trg_user_audit_delete` | `pengguna` | AFTER | DELETE | Mencatat penghapusan pengguna ke audit. |
| `trg_user_audit_insert` | `pengguna` | AFTER | INSERT | Mencatat penambahan pengguna ke audit. |
| `trg_user_audit_update` | `pengguna` | AFTER | UPDATE | Mencatat perubahan pengguna (nilai lama dan baru) ke audit. |
| `trg_user_validate_insert` | `pengguna` | BEFORE | INSERT | Memvalidasi email dan telepon pengguna baru memakai function validasi. |
| `trg_user_validate_update` | `pengguna` | BEFORE | UPDATE | Memvalidasi email dan telepon saat diubah. |
| `trg_peran_validate_insert` | `peran` | BEFORE | INSERT | Menolak kode peran berformat salah saat ditambah. |
| `trg_peran_validate_update` | `peran` | BEFORE | UPDATE | Menolak kode peran berformat salah saat diubah. |
| `trg_perubahan_hak_sod` | `persetujuan_perubahan` | BEFORE | UPDATE | Pemohon tidak boleh menyetujui permintaan perubahan hak aksesnya sendiri. |
| `trg_order_audit_delete` | `pesanan` | AFTER | DELETE | Mencatat penghapusan pesanan ke audit. |
| `trg_order_audit_insert` | `pesanan` | AFTER | INSERT | Mencatat pembuatan pesanan ke audit. |
| `trg_order_audit_update` | `pesanan` | AFTER | UPDATE | Mencatat perubahan pesanan ke audit. |
| `trg_order_number_before_insert` | `pesanan` | BEFORE | INSERT | Membuat nomor pesanan dan token otomatis. |
| `trg_pesanan_jatuh_tempo` | `pesanan` | BEFORE | INSERT | Mengisi batas pembayaran 12 jam bila belum diisi. |
| `trg_pesanan_periode_delete` | `pesanan` | BEFORE | DELETE | Menolak penghapusan pesanan pada periode terkunci. |
| `trg_pesanan_periode_update` | `pesanan` | BEFORE | UPDATE | Menolak perubahan data keuangan pesanan pada periode terkunci. |
| `trg_pesanan_status_guard` | `pesanan` | BEFORE | UPDATE | Pesanan berstatus akhir tidak boleh berpindah status. |
| `trg_item_periode_delete` | `pesanan_item` | BEFORE | DELETE | Menolak penghapusan rincian pada periode terkunci. |
| `trg_item_periode_insert` | `pesanan_item` | BEFORE | INSERT | Menolak penambahan rincian pada periode terkunci. |
| `trg_item_periode_update` | `pesanan_item` | BEFORE | UPDATE | Menolak perubahan rincian pada periode terkunci. |
| `trg_order_item_total_after_delete` | `pesanan_item` | AFTER | DELETE | Menghitung ulang total pesanan setelah rincian dihapus. |
| `trg_order_item_total_after_insert` | `pesanan_item` | AFTER | INSERT | Menghitung ulang total pesanan setelah rincian ditambah. |
| `trg_order_item_total_after_update` | `pesanan_item` | AFTER | UPDATE | Menghitung ulang total pesanan setelah rincian diubah. |
| `trg_order_item_validate` | `pesanan_item` | BEFORE | INSERT | Memvalidasi rincian baru (jumlah dan harga) dan mengisi subtotal. |
| `trg_order_item_validate_update` | `pesanan_item` | BEFORE | UPDATE | Memvalidasi rincian yang diubah. |
| `trg_product_audit_delete` | `produk` | AFTER | DELETE | Mencatat penghapusan produk ke audit. |
| `trg_product_audit_insert` | `produk` | AFTER | INSERT | Mencatat penambahan produk ke audit. |
| `trg_product_audit_update` | `produk` | AFTER | UPDATE | Mencatat perubahan produk ke audit. |
| `trg_product_guard_insert` | `produk` | BEFORE | INSERT | Menolak produk baru berharga nol/negatif atau stok negatif. |
| `trg_product_guard_update` | `produk` | BEFORE | UPDATE | Menolak perubahan produk menjadi berharga nol/negatif atau stok negatif. |

**Contoh pemakaian trigger** (dijalankan otomatis oleh basis data):

```sql
INSERT INTO pengguna(nama,email,peran,aktif) VALUES('X','bukan-email','member',1);  -- ditolak trg_user_validate_insert
```

## Event terjadwal

Aktifkan penjadwal: `SET GLOBAL event_scheduler = ON;` (atau `event_scheduler=ON` di my.cnf).

### `ev_hitung_denda_terlambat`

Setiap jam menghitung biaya keterlambatan pesanan. Jadwal: setiap 1 HOUR.

Contoh pemakaian:

```sql
SELECT * FROM denda_pesanan;
```

### `ev_lepas_reservasi_kedaluwarsa`

Setiap menit membatalkan pesanan dengan reservasi stok kedaluwarsa. Jadwal: setiap 1 MINUTE.

Contoh pemakaian:

```sql
SELECT event_name, interval_value FROM information_schema.events;
```

### `ev_refresh_daily_sales`

Setiap hari membangun ulang rekap penjualan harian. Jadwal: setiap 1 DAY.

Contoh pemakaian:

```sql
ALTER EVENT ev_refresh_daily_sales ON SCHEDULE EVERY 2 SECOND;  -- uji jadwal singkat
```
