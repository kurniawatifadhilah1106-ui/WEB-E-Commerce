<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('voucher', function (Blueprint $t) {
            $t->unsignedInteger('batas_per_wa')->default(1)->after('batas_per_pengguna');
        });
        DB::statement("ALTER TABLE produk ADD CONSTRAINT chk_produk_harga_positif CHECK (harga > 0 AND (harga_diskon IS NULL OR (harga_diskon > 0 AND harga_diskon <= harga)))");
        DB::statement("ALTER TABLE pesanan_item ADD CONSTRAINT chk_pesanan_item_jumlah_positif CHECK (jumlah > 0 AND subtotal >= 0)");
        DB::statement("ALTER TABLE voucher ADD CONSTRAINT chk_voucher_quota CHECK (kuota_terpakai >= 0 AND (kuota_total IS NULL OR kuota_total >= kuota_terpakai) AND batas_per_pengguna > 0 AND batas_per_wa > 0)");
        DB::statement("CREATE FULLTEXT INDEX ft_produk_pencarian ON produk (nama_id, nama_en, deskripsi_id, deskripsi_en)");
        DB::statement("CREATE OR REPLACE VIEW v_admin_pesanan AS SELECT id, nomor, nama, no_wa, status, subtotal, diskon, ongkir, total, kurir, resi, created_at FROM pesanan");
        DB::statement("CREATE OR REPLACE VIEW v_member_pesanan AS SELECT id, pengguna_id, nomor, status, subtotal, diskon, ongkir, total, resi, created_at FROM pesanan WHERE pengguna_id IS NOT NULL");
        DB::statement("CREATE OR REPLACE VIEW v_laporan_penjualan AS SELECT DATE(tanggal_resi) tanggal, COUNT(*) jumlah_pesanan, SUM(total) omzet FROM pesanan WHERE status='selesai' GROUP BY DATE(tanggal_resi)");
        DB::statement("CREATE OR REPLACE VIEW v_tren_penjualan AS SELECT bulan, omzet, LAG(omzet) OVER (ORDER BY bulan) omzet_bulan_lalu, SUM(omzet) OVER (ORDER BY bulan ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW) omzet_kumulatif FROM (SELECT DATE_FORMAT(tanggal_resi,'%Y-%m-01') bulan, SUM(total) omzet FROM pesanan WHERE status='selesai' AND tanggal_resi IS NOT NULL GROUP BY DATE_FORMAT(tanggal_resi,'%Y-%m-01')) x");
        DB::statement("CREATE TABLE saldo_poin_member (pengguna_id BIGINT UNSIGNED PRIMARY KEY, saldo BIGINT NOT NULL DEFAULT 0, updated_at TIMESTAMP NULL) ENGINE=InnoDB");
        DB::statement("INSERT INTO saldo_poin_member (pengguna_id,saldo,updated_at) SELECT pengguna_id,SUM(CASE WHEN jumlah>0 THEN jumlah ELSE 0 END),NOW() FROM member_poin GROUP BY pengguna_id");
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_produk_stok_guard BEFORE UPDATE ON produk FOR EACH ROW
BEGIN
    IF NEW.stok < 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stok produk tidak boleh negatif'; END IF;
    IF NEW.harga <= 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Harga produk harus lebih dari nol'; END IF;
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_poin_saldo_insert AFTER INSERT ON member_poin FOR EACH ROW
BEGIN
    IF NEW.jumlah > 0 AND NEW.jenis <> 'hangus' THEN
      INSERT INTO saldo_poin_member (pengguna_id,saldo,updated_at) VALUES (NEW.pengguna_id,NEW.jumlah,NOW())
      ON DUPLICATE KEY UPDATE saldo=saldo+NEW.jumlah,updated_at=NOW();
    END IF;
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_poin_saldo_update AFTER UPDATE ON member_poin FOR EACH ROW
BEGIN
    IF OLD.jumlah > 0 THEN
      INSERT INTO saldo_poin_member (pengguna_id,saldo,updated_at) VALUES (OLD.pengguna_id,-OLD.jumlah,NOW())
      ON DUPLICATE KEY UPDATE saldo=saldo-OLD.jumlah,updated_at=NOW();
    END IF;
    IF NEW.jumlah > 0 AND NEW.jenis <> 'hangus' THEN
      INSERT INTO saldo_poin_member (pengguna_id,saldo,updated_at) VALUES (NEW.pengguna_id,NEW.jumlah,NOW())
      ON DUPLICATE KEY UPDATE saldo=saldo+NEW.jumlah,updated_at=NOW();
    END IF;
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_poin_saldo_delete AFTER DELETE ON member_poin FOR EACH ROW
BEGIN
    IF OLD.jumlah > 0 THEN
      INSERT INTO saldo_poin_member (pengguna_id,saldo,updated_at) VALUES (OLD.pengguna_id,-OLD.jumlah,NOW())
      ON DUPLICATE KEY UPDATE saldo=saldo-OLD.jumlah,updated_at=NOW();
    END IF;
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE FUNCTION fn_validasi_wa(p_wa VARCHAR(30)) RETURNS TINYINT DETERMINISTIC
RETURN IF(REGEXP_REPLACE(p_wa,'[^0-9]','') REGEXP '^(62|0)8[0-9]{7,11}$',1,0)
SQL);
        DB::unprepared(<<<'SQL'
CREATE FUNCTION fn_validasi_kode_voucher(p_kode VARCHAR(60)) RETURNS TINYINT DETERMINISTIC
RETURN IF(UPPER(p_kode) REGEXP '^[A-Z0-9][A-Z0-9_-]{2,59}$',1,0)
SQL);
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_konfirmasi_pembayaran_out(IN p_pesanan_id BIGINT, IN p_admin_id BIGINT, OUT p_kode INT, OUT p_pesan VARCHAR(255))
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 p_pesan = MESSAGE_TEXT;
        SET p_kode = 1;
    END;
    CALL sp_konfirmasi_pembayaran(p_pesanan_id,p_admin_id);
    SET p_kode = 0;
    SET p_pesan = 'Pembayaran dikonfirmasi';
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_tukar_poin_savepoint_demo(IN p_pengguna_id BIGINT, IN p_biaya INT, OUT p_kode INT, OUT p_pesan VARCHAR(255))
BEGIN
    DECLARE v_saldo BIGINT DEFAULT 0;
    DECLARE v_sisa BIGINT DEFAULT 0;
    DECLARE v_id BIGINT;
    DECLARE v_user_id BIGINT;
    DECLARE v_jumlah BIGINT;
    DECLARE v_pakai BIGINT;
    DECLARE v_done TINYINT DEFAULT 0;
    DECLARE c_poin CURSOR FOR
      SELECT id,jumlah FROM member_poin
       WHERE pengguna_id=p_pengguna_id AND jumlah>0
         AND (hangus_pada IS NULL OR hangus_pada>NOW())
       ORDER BY hangus_pada IS NULL,hangus_pada,id FOR UPDATE;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done=1;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN ROLLBACK; SET p_kode=1; SET p_pesan='Transaksi penukaran gagal'; END;
    START TRANSACTION;
    SELECT id INTO v_user_id FROM pengguna WHERE id=p_pengguna_id FOR UPDATE;
    SELECT COALESCE(SUM(jumlah),0) INTO v_saldo FROM member_poin
     WHERE pengguna_id=p_pengguna_id AND jumlah>0
       AND (hangus_pada IS NULL OR hangus_pada>NOW());
    SAVEPOINT sebelum_pemotongan;
    IF p_biaya<=0 OR v_saldo<p_biaya THEN
        ROLLBACK TO SAVEPOINT sebelum_pemotongan;
        ROLLBACK;
        SET p_kode=2; SET p_pesan='Saldo poin tidak mencukupi';
    ELSE
        SET v_sisa=p_biaya;
        SET v_done=0;
        OPEN c_poin;
        poin_loop: LOOP
            FETCH c_poin INTO v_id,v_jumlah;
            IF v_done=1 OR v_sisa<=0 THEN LEAVE poin_loop; END IF;
            SET v_pakai=LEAST(v_sisa,v_jumlah);
            UPDATE member_poin SET jumlah=jumlah-v_pakai,updated_at=NOW() WHERE id=v_id;
            INSERT INTO member_poin(pengguna_id,jumlah,jenis,keterangan,created_at,updated_at)
            VALUES(p_pengguna_id,-v_pakai,'pakai','Contoh transaksi SAVEPOINT',NOW(),NOW());
            SET v_sisa=v_sisa-v_pakai;
        END LOOP;
        CLOSE c_poin;
        IF v_sisa>0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Saldo poin berubah saat transaksi'; END IF;
        COMMIT; SET p_kode=0; SET p_pesan='Contoh SAVEPOINT berhasil';
    END IF;
END
SQL);
        DB::statement("CREATE TABLE audit_log_arsip (id BIGINT UNSIGNED NOT NULL, tahun SMALLINT NOT NULL, payload JSON NULL, terjadi_pada DATETIME NOT NULL, PRIMARY KEY(id,tahun)) ENGINE=InnoDB PARTITION BY RANGE (tahun) (PARTITION p2026 VALUES LESS THAN (2027), PARTITION p2027 VALUES LESS THAN (2028), PARTITION p2028 VALUES LESS THAN (2029), PARTITION pmax VALUES LESS THAN MAXVALUE)");
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS audit_log_arsip');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_tukar_poin_savepoint_demo');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_konfirmasi_pembayaran_out');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_validasi_kode_voucher');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_validasi_wa');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_poin_saldo_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_poin_saldo_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_poin_saldo_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_produk_stok_guard');
        DB::statement('DROP TABLE IF EXISTS saldo_poin_member');
        DB::statement('DROP VIEW IF EXISTS v_tren_penjualan');
        DB::statement('DROP VIEW IF EXISTS v_laporan_penjualan');
        DB::statement('DROP VIEW IF EXISTS v_member_pesanan');
        DB::statement('DROP VIEW IF EXISTS v_admin_pesanan');
        DB::statement('DROP INDEX ft_produk_pencarian ON produk');
        DB::statement('ALTER TABLE voucher DROP CHECK chk_voucher_quota');
        DB::statement('ALTER TABLE pesanan_item DROP CHECK chk_pesanan_item_jumlah_positif');
        DB::statement('ALTER TABLE produk DROP CHECK chk_produk_harga_positif');
        Schema::table('voucher', fn(Blueprint $t) => $t->dropColumn('batas_per_wa'));
    }
};
