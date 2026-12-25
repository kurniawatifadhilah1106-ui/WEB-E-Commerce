<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        // SQL asli sengaja dipisahkan dari Eloquent agar objek SQL mudah diperiksa.
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_ringkasan_pesanan AS
SELECT p.id, p.nomor, NULL AS nama, NULL AS no_wa, p.status, p.subtotal, p.diskon, p.ongkir, p.total,
       p.created_at AS dibuat_pada, COUNT(pi.id) AS jumlah_baris
FROM pesanan p LEFT JOIN pesanan_item pi ON pi.pesanan_id = p.id
GROUP BY p.id, p.nomor, p.status, p.subtotal, p.diskon, p.ongkir, p.total, p.created_at
SQL);
        DB::unprepared(<<<'SQL'
CREATE FUNCTION fn_hitung_poin(p_subtotal BIGINT)
RETURNS INT DETERMINISTIC
RETURN FLOOR(p_subtotal / 10000) * 5
SQL);
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_ringkasan_penjualan(IN p_mulai DATE, IN p_selesai DATE)
BEGIN
    SELECT DATE(tanggal_resi) AS tanggal, COUNT(*) AS jumlah_pesanan, SUM(total) AS omzet
    FROM pesanan
    WHERE status = 'selesai' AND tanggal_resi >= p_mulai
      AND tanggal_resi < DATE_ADD(p_selesai, INTERVAL 1 DAY)
    GROUP BY DATE(tanggal_resi)
    ORDER BY tanggal;
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_produk_harga_riwayat
AFTER UPDATE ON produk FOR EACH ROW
BEGIN
    IF OLD.harga <> NEW.harga OR NOT (OLD.harga_diskon <=> NEW.harga_diskon) THEN
        INSERT INTO produk_harga_riwayat (produk_id, harga_lama, harga_baru, harga_diskon_lama, harga_diskon_baru, diubah_oleh, created_at, updated_at)
        VALUES (NEW.id, OLD.harga, NEW.harga, OLD.harga_diskon, NEW.harga_diskon, NULL, NOW(), NOW());
        INSERT INTO audit_log (pengguna_id, aksi, entitas, entitas_id, data_lama, data_baru, terjadi_pada)
        VALUES (NULL, 'ubah_harga', 'produk', NEW.id,
            JSON_OBJECT('harga', OLD.harga, 'harga_diskon', OLD.harga_diskon),
            JSON_OBJECT('harga', NEW.harga, 'harga_diskon', NEW.harga_diskon), NOW());
    END IF;
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_konfirmasi_pembayaran(IN p_pesanan_id BIGINT, IN p_admin_id BIGINT)
BEGIN
    DECLARE v_status VARCHAR(40);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    START TRANSACTION;
    SELECT status INTO v_status FROM pesanan WHERE id = p_pesanan_id FOR UPDATE;
    IF v_status NOT IN ('menunggu_konfirmasi', 'bukti_ditolak') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status pesanan tidak dapat dikonfirmasi';
    END IF;
    -- Ambil row lock produk sebelum memeriksa stok agar dua konfirmasi serentak tidak membaca stok yang sama.
    UPDATE produk pr
       JOIN (SELECT produk_id, SUM(jumlah) AS total_jumlah FROM pesanan_item WHERE pesanan_id=p_pesanan_id GROUP BY produk_id) pi ON pi.produk_id=pr.id
       SET pr.stok=pr.stok WHERE pr.preorder=0;
    IF EXISTS (
        SELECT 1 FROM (SELECT produk_id, SUM(jumlah) AS total_jumlah FROM pesanan_item WHERE pesanan_id=p_pesanan_id GROUP BY produk_id) pi
        JOIN produk pr ON pr.id=pi.produk_id
        WHERE pr.preorder=0 AND pr.stok<pi.total_jumlah
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok produk tidak mencukupi';
    END IF;
    UPDATE produk pr JOIN (SELECT produk_id, SUM(jumlah) AS total_jumlah FROM pesanan_item WHERE pesanan_id=p_pesanan_id GROUP BY produk_id) pi ON pi.produk_id=pr.id
       SET pr.stok=pr.stok-pi.total_jumlah WHERE pr.preorder=0;
    INSERT INTO mutasi_stok (produk_id,pesanan_id,jumlah,alasan,oleh,created_at,updated_at)
    SELECT pr.id,p_pesanan_id,-pi.total_jumlah,'Pembayaran dikonfirmasi',p_admin_id,NOW(),NOW()
      FROM (SELECT produk_id,SUM(jumlah) AS total_jumlah FROM pesanan_item WHERE pesanan_id=p_pesanan_id GROUP BY produk_id) pi
      JOIN produk pr ON pr.id=pi.produk_id WHERE pr.preorder=0;
    UPDATE pesanan SET status = 'dikemas', batas_waktu = NULL WHERE id = p_pesanan_id;
    UPDATE bukti_pembayaran SET status = 'diterima', diperiksa_oleh = p_admin_id, updated_at = NOW()
     WHERE pesanan_id = p_pesanan_id;
    INSERT INTO riwayat_status_pesanan (pesanan_id, dari_status, ke_status, diubah_oleh, terjadi_pada)
    VALUES (p_pesanan_id, v_status, 'dikemas', p_admin_id, NOW());
    COMMIT;
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_audit_no_update BEFORE UPDATE ON audit_log FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log bersifat append-only';
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_audit_no_delete BEFORE DELETE ON audit_log FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log tidak boleh dihapus';
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE EVENT ev_hanguskan_poin
ON SCHEDULE EVERY 1 DAY
DO
BEGIN
    INSERT INTO member_poin (pengguna_id, pesanan_id, jumlah, jenis, didapat_pada, keterangan, created_at, updated_at)
    SELECT pengguna_id, pesanan_id, -jumlah, 'hangus', NOW(), 'Poin kedaluwarsa', NOW(), NOW()
      FROM member_poin
     WHERE jenis IN ('dapat','penyesuaian') AND jumlah > 0 AND hangus_pada IS NOT NULL AND hangus_pada <= NOW();
    UPDATE member_poin SET jumlah = 0, updated_at = NOW()
     WHERE jenis IN ('dapat','penyesuaian') AND hangus_pada IS NOT NULL AND hangus_pada <= NOW() AND jumlah > 0;
END
SQL);
    }
    public function down(): void {
        DB::unprepared("DROP EVENT IF EXISTS ev_hanguskan_poin");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_audit_no_delete");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_audit_no_update");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_produk_harga_riwayat");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_konfirmasi_pembayaran");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_ringkasan_penjualan");
        DB::unprepared("DROP FUNCTION IF EXISTS fn_hitung_poin");
        DB::unprepared("DROP VIEW IF EXISTS v_ringkasan_pesanan");
    }
};
