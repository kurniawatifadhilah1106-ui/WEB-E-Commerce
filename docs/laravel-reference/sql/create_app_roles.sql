-- Jalankan sebagai DBA setelah mengganti nama database dan kata sandi unik.
-- Contoh untuk MySQL/MariaDB lokal. Jangan gunakan kata sandi contoh di produksi.
CREATE USER IF NOT EXISTS 'app_admin'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_ADMIN_UNIK';

CREATE USER IF NOT EXISTS 'app_public'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_PUBLIC';
GRANT SELECT ON toko.pengguna TO 'app_public'@'localhost';
GRANT SELECT ON toko.produk TO 'app_public'@'localhost';
GRANT SELECT ON toko.produk_foto TO 'app_public'@'localhost';
GRANT SELECT ON toko.paket_bundling TO 'app_public'@'localhost';
GRANT SELECT ON toko.paket_bundling_item TO 'app_public'@'localhost';
GRANT SELECT ON toko.referensi_kategori_produk TO 'app_public'@'localhost';
GRANT SELECT ON toko.referensi_satuan_produk TO 'app_public'@'localhost';
GRANT SELECT ON toko.referensi_kurir TO 'app_public'@'localhost';
GRANT SELECT ON toko.pengaturan_toko TO 'app_public'@'localhost';
GRANT SELECT, UPDATE ON toko.voucher TO 'app_public'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.voucher_pemakaian TO 'app_public'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.alamat_member TO 'app_public'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.pesanan TO 'app_public'@'localhost';
GRANT SELECT, INSERT ON toko.pesanan_item TO 'app_public'@'localhost';
GRANT SELECT, INSERT ON toko.riwayat_status_pesanan TO 'app_public'@'localhost';
GRANT SELECT, INSERT ON toko.bukti_pembayaran TO 'app_public'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.percakapan TO 'app_public'@'localhost';
GRANT SELECT, INSERT ON toko.pengajuan_retur TO 'app_public'@'localhost';
GRANT SELECT, INSERT ON toko.berkas_versi TO 'app_public'@'localhost';
GRANT SELECT, INSERT ON toko.ulasan_produk TO 'app_public'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.simulasi_pembayaran TO 'app_public'@'localhost';
GRANT SELECT, INSERT ON toko.notifikasi TO 'app_public'@'localhost';
GRANT SELECT ON toko.pengembalian_dana TO 'app_public'@'localhost';
GRANT SELECT ON toko.scheduler_heartbeat TO 'app_public'@'localhost';
GRANT EXECUTE ON PROCEDURE toko.sp_konfirmasi_pembayaran TO 'app_public'@'localhost';

CREATE USER IF NOT EXISTS 'app_member'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_MEMBER_UNIK';
CREATE USER IF NOT EXISTS 'app_laporan'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_LAPORAN_UNIK';
CREATE USER IF NOT EXISTS 'app_audit_writer'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_AUDIT_UNIK';

GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, CREATE TEMPORARY TABLES, LOCK TABLES
ON toko.* TO 'app_admin'@'localhost';
GRANT INSERT ON toko.audit_log TO 'app_audit_writer'@'localhost';

GRANT SELECT ON toko.pengguna TO 'app_member'@'localhost';
GRANT SELECT ON toko.terjemahan TO 'app_member'@'localhost';
GRANT SELECT ON toko.pengaturan_toko TO 'app_member'@'localhost';
GRANT SELECT ON toko.produk TO 'app_member'@'localhost';
GRANT SELECT ON toko.produk_foto TO 'app_member'@'localhost';
GRANT SELECT ON toko.voucher TO 'app_member'@'localhost';
GRANT SELECT, INSERT ON toko.pesanan_item TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.voucher_pemakaian TO 'app_member'@'localhost';
GRANT SELECT, UPDATE ON toko.voucher TO 'app_member'@'localhost';
GRANT SELECT ON toko.percakapan TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.member_poin TO 'app_member'@'localhost';
GRANT SELECT ON toko.hadiah_poin TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.permintaan_tukar_poin TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.percakapan_tukar_poin TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.permintaan_privasi TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.notifikasi TO 'app_member'@'localhost';
GRANT SELECT ON toko.ulasan_produk TO 'app_member'@'localhost';
GRANT SELECT ON toko.penyesuaian_poin TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON toko.alamat_member TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.percakapan TO 'app_member'@'localhost';
GRANT SELECT ON toko.v_member_pesanan_sesi TO 'app_member'@'localhost';
GRANT SELECT ON toko.referensi_kurir TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE ON toko.preferensi_notifikasi TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON toko.jadwal_pesanan_berulang TO 'app_member'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON toko.jadwal_pesanan_berulang_item TO 'app_member'@'localhost';
GRANT SELECT ON toko.jadwal_pesanan_berulang_log TO 'app_member'@'localhost';
GRANT EXECUTE ON FUNCTION toko.fn_sesi_pengguna TO 'app_member'@'localhost';
GRANT EXECUTE ON FUNCTION toko.fn_hitung_poin TO 'app_member'@'localhost';
GRANT EXECUTE ON PROCEDURE toko.sp_klaim_pesanan_member TO 'app_member'@'localhost';

GRANT SELECT ON toko.v_laporan_penjualan TO 'app_laporan'@'localhost';
GRANT SELECT ON toko.v_tren_penjualan TO 'app_laporan'@'localhost';
GRANT SELECT ON toko.kunci_api TO 'app_laporan'@'localhost';
GRANT SELECT ON toko.ai_log TO 'app_laporan'@'localhost';
GRANT SELECT ON toko.wilayah TO 'app_laporan'@'localhost';
GRANT SELECT ON toko.produk TO 'app_laporan'@'localhost';
GRANT SELECT ON toko.pesanan TO 'app_laporan'@'localhost';
GRANT SELECT ON toko.ringkasan_harian TO 'app_laporan'@'localhost';
FLUSH PRIVILEGES;
