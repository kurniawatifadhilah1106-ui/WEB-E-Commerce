# Objek SQL Toko Online

Objek SQL dibuat menggunakan SQL mentah di migration `2026_11_10_000004_create_sql_objects.php`. File mandiri untuk inspeksi tersedia di `database/sql/toko_sql_objects.sql`.

| Objek | Tujuan |
|---|---|
| `v_ringkasan_pesanan` | View ringkasan pesanan dan jumlah baris item |
| `fn_hitung_poin(subtotal)` | Rp10.000 menghasilkan 5 poin, pembulatan ke bawah |
| `sp_ringkasan_penjualan(mulai, selesai)` | Rekap jumlah pesanan dan omzet per tanggal |
| `sp_konfirmasi_pembayaran(pesanan_id, admin_id)` | Transaksi atomik: kunci pesanan, validasi status dan stok gabungan, kurangi stok, tulis mutasi, terima bukti, ubah status, dan catat riwayat |
| `trg_produk_harga_riwayat` | Catat perubahan harga ke riwayat harga dan audit |
| `trg_audit_no_update` | Menolak perubahan pada audit log |
| `trg_audit_no_delete` | Menolak penghapusan audit log |
| `ev_hanguskan_poin` | Menulis ledger poin hangus dan mengosongkan sisa lot yang kedaluwarsa |

`sp_konfirmasi_pembayaran` memakai `START TRANSACTION`, `SELECT ... FOR UPDATE`, validasi jumlah stok agregat per produk, `SIGNAL`, handler `ROLLBACK`/`RESIGNAL`, dan `COMMIT`. Penggabungan jumlah penting karena satu produk dapat muncul sebagai item langsung sekaligus komponen beberapa paket bundling.

Checkout memakai transaksi Laravel `DB::transaction()` dan `lockForUpdate()` agar snapshot keranjang dicek ulang. Stok tidak berkurang ketika pesanan dibuat; stok hanya berkurang saat procedure pembayaran dipanggil.

Poin disimpan sebagai ledger: lot perolehan positif dikurangi ketika dipakai; transaksi `pakai`, `tarik`, dan `hangus` disimpan sebagai baris negatif. Event SQL `ev_hanguskan_poin` menghanguskan sisa lot positif (poin pesanan maupun penyesuaian manual) yang telah kedaluwarsa, sehingga histori tidak dihapus. Scheduler Laravel tidak menjalankan penghangusan poin agar tidak terjadi proses ganda.

Aktifkan event scheduler di MySQL:

```sql
SET GLOBAL event_scheduler = ON;
```

Akun database untuk migrasi harus memiliki izin `CREATE VIEW`, `CREATE ROUTINE`, `CREATE TRIGGER`, dan `EVENT`. Jangan jalankan file SQL mandiri setelah migration pada database yang sama kecuali objeknya sengaja di-drop dahulu; migration sudah membuat objek tersebut.

WhatsApp dan alamat pada tabel pesanan, pengguna, dan alamat member disimpan dengan `Crypt::encryptString()` di kolom khusus. Kolom pencarian menggunakan HMAC-SHA256 berbasis `APP_KEY`; nomor mentah pada kolom legacy diganti penanda `[terenkripsi]`. View ringkasan menampilkan `NULL` untuk WhatsApp. Jangan mengganti `APP_KEY` setelah data terenkripsi dibuat karena data dan hash pencarian bergantung pada kunci aplikasi.

Permintaan ekspor data member menghasilkan JSON dari akun sendiri. Permintaan penghapusan harus diketik dengan konfirmasi `HAPUS` dan disetujui Admin Utama; proses menghapus identitas/login dan lampiran, menganonimkan pesanan/ulasan/pesan, serta mempertahankan catatan transaksi yang tidak lagi mengidentifikasi pembeli.

Kolom `member_poin.jumlah_awal` menjaga nilai awal lot poin pesanan/penyesuaian tetap tercatat walaupun saldo lot berkurang saat penukaran. Proses refund menghitung kembali poin awal dan menariknya dari lot aktif secara FIFO; jika saldo sudah terpakai dan tidak mencukupi, persetujuan refund gagal aman sampai admin memulihkan saldo melalui mekanisme penyesuaian yang disetujui.

## Objek tambahan (migration 000015)

| Objek | Tujuan |
|---|---|
| `chk_produk_harga_positif`, `chk_pesanan_item_jumlah_positif`, `chk_voucher_quota` | Constraint CHECK untuk harga, jumlah item, dan kuota voucher |
| `ft_produk_pencarian` | FULLTEXT katalog untuk `MATCH ... AGAINST` |
| `v_admin_pesanan`, `v_member_pesanan`, `v_laporan_penjualan` | View untuk kebutuhan admin, member, dan pelaporan |
| `v_tren_penjualan` | Tren bulanan dengan `LAG` dan `SUM() OVER` |
| `trg_produk_stok_guard` | Menolak stok negatif/harga tidak valid pada UPDATE produk |
| `trg_poin_saldo_insert/update/delete` + `saldo_poin_member` | Menjaga ringkasan saldo lot poin positif saat lot berubah |
| `fn_validasi_wa`, `fn_validasi_kode_voucher` | Validasi format WA dan kode voucher di SQL |
| `sp_konfirmasi_pembayaran_out` | Varian procedure konfirmasi dengan parameter OUT kode/pesan |
| `sp_tukar_poin_savepoint_demo` | Contoh FIFO penukaran poin dengan SAVEPOINT dan transaksi |
| `audit_log_arsip` | Tabel arsip audit dengan partisi tahunan |

Uji semua objek tambahan melalui `database/sql/tes_objek_sql.sql`. Procedure demonstrasi poin memotong lot positif secara FIFO dan menyimpan baris ledger negatif; ringkasan `saldo_poin_member` hanya menghitung lot positif agar tidak menggandakan pemotongan.

## Objek wilayah dan operasional (migration 000016–000020)

- `wilayah` menyimpan kode, nama, jenis, parent, dan kode pos. Seeder dapat mengimpor CSV atau sinkronisasi satu kali dari API statis Emsifa v2; setelah tersimpan, checkout hanya membaca database lokal.
- `scheduler_heartbeat` menjadi sumber `/status` untuk memeriksa scheduler.
- `berkas_versi` menyimpan versi lampiran chat dan kuota tiga file per pesanan.
- Migration 000017 memindahkan lampiran lama dari disk public ke disk private; migration 000020 mengisi metadata versi lampiran lama.
- `pengguna.akses_ditinjau_pada/oleh` mencatat tinjauan berkala hak akses admin.

Akun DB berlapis dan pemilihan koneksi runtime dijelaskan di `docs/DATABASE-ROLES.md`. View `v_member_pesanan` tidak menggantikan filter kepemilikan di controller; pembatasan row-level MySQL belum lengkap.

## Objek tambahan hasil penyelesaian fitur

| Objek | Tujuan |
|---|---|
| `fn_validasi_nomor_identitas` | Memeriksa format nomor identitas 16 digit; fungsi validasi saja, nomor identitas tidak disimpan aplikasi |
| `fn_validasi_kode_dokumen` | Memeriksa format kode dokumen alfanumerik dengan `/`, `_`, atau `-` |
| `trg_pesanan_bi_auto_number` | Menghasilkan nomor pesanan jika aplikasi memasukkan nilai kosong |
| `trg_pesanan_item_ai_total/au_total/ad_total` | Menghitung ulang subtotal dan total header setelah rincian ditambah, diubah, atau dihapus |
| `trg_period_lock_*` | Menolak perubahan nilai transaksi/rincian pada periode laporan yang telah ditutup; perubahan status operasional tetap diperbolehkan |
| `trg_produk_ai/au`, `trg_pesanan_ai/au`, `trg_pengguna_ai/au`, `trg_voucher_ai/au` | Audit otomatis atas perubahan master/transaksi; email hanya dicatat sebagai hash dan data kontak tidak masuk snapshot |
| `trg_audit_log_no_update/no_delete` | Menjaga audit log append-only |

Migration 000038 membuat `jadwal_pesanan_berulang`, item, dan log idempotensi. Command `pesanan:berulang` membuat pesanan berstatus `menunggu_ongkir`; sistem tidak melakukan auto-charge dan stok tetap diperiksa lagi ketika pembayaran dikonfirmasi. Kegagalan jadwal dicatat dan diberitahukan kepada member.

Migration 000039 membuat kuota AI harian yang dikunci dengan transaksi dan `SELECT ... FOR UPDATE`. Migration 000040 mengaitkan API key dengan satu member dan memakai kuota harian atomik per key. API order lookup membatasi hasil ke pemilik key dan tetap memerlukan nomor pesanan serta WhatsApp yang cocok.

Migration 000041 menyimpan versi persetujuan privasi, waktu, serta hash IP/perangkat. Migration 000042 menyimpan snapshot penutupan periode; migration 000044 mengunci nilai finansial dan rincian pesanan pada periode tersebut. Migration 000043 menyediakan tabel ringkasan harian yang diperbarui oleh `laporan:rekap-harian`. Forecast bulanan menggunakan regresi linear sederhana dan harus dibaca sebagai perkiraan, bukan jaminan.

Migration 000045 menambah validasi format identitas/kode dan otomatisasi nomor pesanan serta total header. Tes terkait ada di `tests/Feature/DatabaseFunctionsTest.php`, `OrderAutomationTriggerTest.php`, `ClosedPeriodLockTest.php`, `DailyReportSummaryTest.php`, dan `tests/Unit/SalesForecastServiceTest.php`.

Sinkronisasi wilayah memakai API statis Emsifa v2 melalui cache 12 jam pada `WilayahSeeder`; command `wilayah:sync` dijadwalkan harian. Default konfigurasi hanya menyinkronkan provinsi Lampung (`WILAYAH_SYNC_PROVINCE_CODES=18`); ubah daftar kode jika cakupan proyek diperluas.
