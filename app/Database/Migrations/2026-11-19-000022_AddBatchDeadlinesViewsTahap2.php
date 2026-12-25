<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tahap 2: tenggat pembayaran dan daftar terlambat, biaya keterlambatan (prosedur kursor),
 * pelepasan reservasi kedaluwarsa oleh event, serta view berlapis untuk peran terbatas.
 */
class AddBatchDeadlinesViewsTahap2 extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE pesanan ADD COLUMN jatuh_tempo DATETIME NULL AFTER status');
        $this->db->query('DROP TRIGGER IF EXISTS trg_pesanan_jatuh_tempo');
        $this->db->query('CREATE TRIGGER trg_pesanan_jatuh_tempo BEFORE INSERT ON pesanan FOR EACH ROW BEGIN IF NEW.jatuh_tempo IS NULL THEN SET NEW.jatuh_tempo=NOW()+INTERVAL 12 HOUR; END IF; END');
        $this->db->query('CREATE OR REPLACE VIEW vw_pesanan_terlambat AS SELECT p.id, p.nomor, p.nama AS pemilik, p.total, p.jatuh_tempo, TIMESTAMPDIFF(HOUR, p.jatuh_tempo, NOW()) AS jam_terlambat FROM pesanan p WHERE p.status=\'menunggu_pembayaran\' AND p.jatuh_tempo IS NOT NULL AND p.jatuh_tempo < NOW()');

        $this->db->query("CREATE TABLE IF NOT EXISTS denda_pesanan (
            pesanan_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
            jam_terlambat INT UNSIGNED NOT NULL,
            nominal BIGINT UNSIGNED NOT NULL,
            dihitung_pada DATETIME NOT NULL,
            CONSTRAINT fk_denda_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query('DROP PROCEDURE IF EXISTS sp_hitung_denda_terlambat');
        $this->db->query("CREATE PROCEDURE sp_hitung_denda_terlambat(IN p_persen_per_jam DECIMAL(5,2), IN p_maks_persen DECIMAL(5,2), OUT p_diproses INT)
        BEGIN
            DECLARE done INT DEFAULT 0;
            DECLARE v_id BIGINT UNSIGNED; DECLARE v_total BIGINT UNSIGNED; DECLARE v_jam INT; DECLARE v_nominal BIGINT UNSIGNED;
            DECLARE c CURSOR FOR SELECT id, total, TIMESTAMPDIFF(HOUR, jatuh_tempo, NOW()) FROM pesanan WHERE status='menunggu_pembayaran' AND jatuh_tempo IS NOT NULL AND TIMESTAMPDIFF(HOUR, jatuh_tempo, NOW()) >= 1;
            DECLARE CONTINUE HANDLER FOR NOT FOUND SET done=1;
            SET p_diproses=0;
            OPEN c;
            baca: LOOP
                FETCH c INTO v_id, v_total, v_jam;
                IF done=1 THEN LEAVE baca; END IF;
                SET v_nominal = FLOOR(LEAST(v_total * p_persen_per_jam / 100 * v_jam, v_total * p_maks_persen / 100));
                INSERT INTO denda_pesanan(pesanan_id, jam_terlambat, nominal, dihitung_pada) VALUES (v_id, v_jam, v_nominal, NOW())
                ON DUPLICATE KEY UPDATE jam_terlambat=VALUES(jam_terlambat), nominal=VALUES(nominal), dihitung_pada=NOW();
                SET p_diproses = p_diproses + 1;
            END LOOP;
            CLOSE c;
        END");

        $this->db->query('DROP PROCEDURE IF EXISTS sp_lepas_reservasi_kedaluwarsa');
        $this->db->query("CREATE PROCEDURE sp_lepas_reservasi_kedaluwarsa(OUT p_dibatalkan INT)
        BEGIN
            DECLARE done INT DEFAULT 0;
            DECLARE v_order BIGINT UNSIGNED; DECLARE v_nomor VARCHAR(60); DECLARE v_user BIGINT UNSIGNED; DECLARE v_released INT;
            DECLARE c CURSOR FOR SELECT DISTINCT p.id FROM reservasi_stok r JOIN pesanan p ON p.id=r.pesanan_id WHERE r.status='aktif' AND r.berakhir_pada<=NOW() AND p.status='menunggu_pembayaran';
            DECLARE CONTINUE HANDLER FOR NOT FOUND SET done=1;
            SET p_dibatalkan=0;
            OPEN c;
            baca: LOOP
                FETCH c INTO v_order;
                IF done=1 THEN LEAVE baca; END IF;
                BEGIN
                    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN END;
                    CALL sp_lepas_reservasi_pesanan(v_order, NULL, v_released);
                    SELECT nomor, pengguna_id INTO v_nomor, v_user FROM pesanan WHERE id=v_order;
                    UPDATE pesanan SET status='dibatalkan', updated_at=NOW() WHERE id=v_order AND status='menunggu_pembayaran';
                    INSERT INTO riwayat_status_pesanan(pesanan_id, dari_status, ke_status, alasan, terjadi_pada) VALUES (v_order, 'menunggu_pembayaran', 'dibatalkan', 'Batas penahanan stok berakhir (otomatis oleh basis data)', NOW());
                    INSERT INTO audit_log(aksi, entitas, entitas_id, data_baru, terjadi_pada) VALUES ('order_expired', 'pesanan', v_order, JSON_OBJECT('nomor', v_nomor, 'sumber', 'event'), NOW());
                    SET p_dibatalkan = p_dibatalkan + 1;
                END;
            END LOOP;
            CLOSE c;
        END");

        foreach (['ev_lepas_reservasi_kedaluwarsa' => 'EVERY 1 MINUTE', 'ev_hitung_denda_terlambat' => 'EVERY 1 HOUR'] as $name => $every) {
            $this->db->query('DROP EVENT IF EXISTS ' . $name);
        }
        $this->db->query('CREATE EVENT ev_lepas_reservasi_kedaluwarsa ON SCHEDULE EVERY 1 MINUTE DO CALL sp_lepas_reservasi_kedaluwarsa(@dibatalkan_event)');
        $this->db->query('CREATE EVENT ev_hitung_denda_terlambat ON SCHEDULE EVERY 1 HOUR DO CALL sp_hitung_denda_terlambat(0.5, 5, @denda_event)');

        $this->db->query("CREATE OR REPLACE VIEW vw_cs_pesanan AS SELECT p.nomor, p.status, DATE(p.created_at) AS tanggal, p.kurir, p.total FROM pesanan p WHERE p.status IN ('menunggu_pembayaran','dibayar','diproses','dikirim')");
        $this->db->query('CREATE OR REPLACE VIEW vw_gudang_stok AS SELECT id, nama_id, stok FROM produk WHERE deleted_at IS NULL');
    }

    public function down()
    {
        $this->db->query('DROP VIEW IF EXISTS vw_gudang_stok');
        $this->db->query('DROP VIEW IF EXISTS vw_cs_pesanan');
        $this->db->query('DROP EVENT IF EXISTS ev_hitung_denda_terlambat');
        $this->db->query('DROP EVENT IF EXISTS ev_lepas_reservasi_kedaluwarsa');
        $this->db->query('DROP PROCEDURE IF EXISTS sp_lepas_reservasi_kedaluwarsa');
        $this->db->query('DROP PROCEDURE IF EXISTS sp_hitung_denda_terlambat');
        $this->db->query('DROP TABLE IF EXISTS denda_pesanan');
        $this->db->query('DROP VIEW IF EXISTS vw_pesanan_terlambat');
        $this->db->query('DROP TRIGGER IF EXISTS trg_pesanan_jatuh_tempo');
        $this->db->query('ALTER TABLE pesanan DROP COLUMN jatuh_tempo');
    }
}
