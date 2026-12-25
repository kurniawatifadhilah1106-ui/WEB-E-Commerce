-- Jalankan setelah php artisan migrate --seed pada database uji.
SELECT * FROM v_ringkasan_pesanan ORDER BY dibuat_pada DESC LIMIT 10;
SELECT fn_hitung_poin(100000) AS poin_100rb; -- hasil: 50
CALL sp_ringkasan_penjualan(CURDATE() - INTERVAL 30 DAY, CURDATE());
SELECT * FROM audit_log WHERE aksi='ubah_harga' ORDER BY terjadi_pada DESC;
SELECT EVENT_NAME, STATUS FROM information_schema.EVENTS WHERE EVENT_SCHEMA=DATABASE();
SHOW TRIGGERS;
SHOW PROCEDURE STATUS WHERE Db=DATABASE();
SHOW FUNCTION STATUS WHERE Db=DATABASE();
-- Uji transaksi atomik pada pesanan uji yang sudah berstatus menunggu_konfirmasi:
-- CALL sp_konfirmasi_pembayaran(<id_pesanan_uji>, <id_admin>);
-- Jika stok tidak cukup, procedure SIGNAL dan seluruh perubahan ROLLBACK.

-- Contoh transaksi SQL mentah untuk demonstrasi BEGIN/ROLLBACK tanpa mengubah data.
START TRANSACTION;
SELECT id, stok FROM produk WHERE id = 1 FOR UPDATE;
ROLLBACK;

-- Pemeriksaan skema dan jejak transaksi:
SHOW CREATE VIEW v_ringkasan_pesanan;
SHOW CREATE FUNCTION fn_hitung_poin;
SHOW CREATE PROCEDURE sp_konfirmasi_pembayaran;
SELECT * FROM mutasi_stok ORDER BY id DESC LIMIT 20;
SELECT * FROM riwayat_status_pesanan ORDER BY id DESC LIMIT 20;

-- Pemeriksaan penyimpanan PII: kolom legacy harus hanya berisi penanda, nilai terenkripsi berada di kolom khusus.
SELECT id, no_wa, LENGTH(no_wa_terenkripsi) AS panjang_cipher, LEFT(no_wa_hash,12) AS hash_prefix FROM pesanan ORDER BY id DESC LIMIT 10;


-- Objek tambahan dari migrasi 000015:
SELECT fn_validasi_wa('081234567890') AS wa_valid; -- 1
SELECT fn_validasi_kode_voucher('TOKO10') AS kode_valid; -- 1
SELECT * FROM v_admin_pesanan ORDER BY created_at DESC LIMIT 5;
SELECT * FROM v_member_pesanan WHERE pengguna_id = 1 LIMIT 5;
SELECT * FROM v_laporan_penjualan ORDER BY tanggal DESC LIMIT 12;
SELECT * FROM v_tren_penjualan ORDER BY bulan DESC LIMIT 12;
SELECT * FROM saldo_poin_member ORDER BY saldo DESC LIMIT 10;
SHOW CREATE PROCEDURE sp_konfirmasi_pembayaran_out;
SHOW CREATE PROCEDURE sp_tukar_poin_savepoint_demo;
SHOW CREATE TABLE audit_log_arsip;
-- Prosedur OUT: CALL sp_konfirmasi_pembayaran_out(<id>,<admin_id>,@kode,@pesan); SELECT @kode,@pesan;
-- SAVEPOINT: CALL sp_tukar_poin_savepoint_demo(<member_id>,10,@kode,@pesan); SELECT @kode,@pesan;
-- FULLTEXT: SELECT id,nama_id,MATCH(nama_id,nama_en,deskripsi_id,deskripsi_en) AGAINST('+serum*' IN BOOLEAN MODE) skor FROM produk ORDER BY skor DESC;
-- Data uji performa (hanya DB uji): SOURCE database/sql/performance_fixture.sql; CALL sp_buat_data_uji_kinerja(30000);
