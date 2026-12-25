<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tahap 1 (50 fitur): kunci periode dipaksa oleh basis data, pembukaan periode
 * dengan alasan tercatat, dan riwayat periode.
 */
class AddPeriodLockAndAcceptanceFixes extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS riwayat_periode (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            tahun SMALLINT NOT NULL,
            bulan TINYINT NOT NULL,
            aksi ENUM('kunci','buka') NOT NULL,
            alasan VARCHAR(255) NULL,
            pelaku_id BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_riwayat_periode (tahun,bulan,created_at),
            CONSTRAINT fk_riwayat_periode_pelaku FOREIGN KEY (pelaku_id) REFERENCES pengguna(id) ON DELETE SET NULL ON UPDATE CASCADE,
            CONSTRAINT chk_riwayat_periode_bulan CHECK (bulan BETWEEN 1 AND 12)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query('DROP PROCEDURE IF EXISTS sp_tutup_periode');
        $this->db->query("CREATE PROCEDURE sp_tutup_periode(IN p_tahun INT,IN p_bulan INT,IN p_actor BIGINT UNSIGNED,OUT p_ok TINYINT,OUT p_message VARCHAR(255))
        BEGIN
            IF p_tahun<2020 OR p_tahun>2100 OR p_bulan<1 OR p_bulan>12 THEN
                SET p_ok=0;SET p_message='Periode tidak valid';
            ELSEIF EXISTS(SELECT 1 FROM status_periode WHERE tahun=p_tahun AND bulan=p_bulan AND dikunci=1) THEN
                SET p_ok=0;SET p_message='Periode sudah terkunci';
            ELSE
                INSERT INTO status_periode(tahun,bulan,dikunci,dikunci_oleh,dikunci_pada) VALUES(p_tahun,p_bulan,1,p_actor,NOW())
                ON DUPLICATE KEY UPDATE dikunci=1,dikunci_oleh=p_actor,dikunci_pada=NOW();
                INSERT INTO riwayat_periode(tahun,bulan,aksi,alasan,pelaku_id) VALUES(p_tahun,p_bulan,'kunci','Penutupan periode',p_actor);
                SET p_ok=1;SET p_message='Periode dikunci';
            END IF;
        END");

        $this->db->query('DROP PROCEDURE IF EXISTS sp_buka_periode');
        $this->db->query("CREATE PROCEDURE sp_buka_periode(IN p_tahun INT,IN p_bulan INT,IN p_actor BIGINT UNSIGNED,IN p_alasan VARCHAR(255),OUT p_ok TINYINT,OUT p_message VARCHAR(255))
        BEGIN
            IF p_alasan IS NULL OR CHAR_LENGTH(TRIM(p_alasan))<10 THEN
                SET p_ok=0;SET p_message='Alasan pembukaan periode minimal 10 karakter';
            ELSEIF NOT EXISTS(SELECT 1 FROM status_periode WHERE tahun=p_tahun AND bulan=p_bulan AND dikunci=1) THEN
                SET p_ok=0;SET p_message='Periode tidak sedang terkunci';
            ELSE
                UPDATE status_periode SET dikunci=0 WHERE tahun=p_tahun AND bulan=p_bulan;
                INSERT INTO riwayat_periode(tahun,bulan,aksi,alasan,pelaku_id) VALUES(p_tahun,p_bulan,'buka',TRIM(p_alasan),p_actor);
                SET p_ok=1;SET p_message='Periode dibuka kembali';
            END IF;
        END");

        foreach (['trg_pesanan_periode_update','trg_pesanan_periode_delete','trg_item_periode_insert','trg_item_periode_update','trg_item_periode_delete'] as $t) {
            $this->db->query('DROP TRIGGER IF EXISTS '.$t);
        }
        $msg = "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Periode sudah ditutup: data tidak boleh diubah'";
        // Data keuangan pesanan terkunci; kolom data pribadi tetap boleh dianonimkan (hak penghapusan data).
        $this->db->query("CREATE TRIGGER trg_pesanan_periode_update BEFORE UPDATE ON pesanan FOR EACH ROW
        BEGIN
            IF EXISTS(SELECT 1 FROM status_periode WHERE tahun=YEAR(OLD.created_at) AND bulan=MONTH(OLD.created_at) AND dikunci=1)
               AND NOT (NEW.subtotal<=>OLD.subtotal AND NEW.diskon<=>OLD.diskon AND NEW.total<=>OLD.total AND NEW.ongkir<=>OLD.ongkir
                        AND NEW.status<=>OLD.status AND NEW.nomor<=>OLD.nomor AND NEW.pengguna_id<=>OLD.pengguna_id AND NEW.created_at<=>OLD.created_at) THEN
                {$msg};
            END IF;
        END");
        $this->db->query("CREATE TRIGGER trg_pesanan_periode_delete BEFORE DELETE ON pesanan FOR EACH ROW
        BEGIN IF EXISTS(SELECT 1 FROM status_periode WHERE tahun=YEAR(OLD.created_at) AND bulan=MONTH(OLD.created_at) AND dikunci=1) THEN {$msg};END IF;END");
        $this->db->query("CREATE TRIGGER trg_item_periode_insert BEFORE INSERT ON pesanan_item FOR EACH ROW
        BEGIN IF EXISTS(SELECT 1 FROM pesanan p JOIN status_periode s ON s.tahun=YEAR(p.created_at) AND s.bulan=MONTH(p.created_at) AND s.dikunci=1 WHERE p.id=NEW.pesanan_id) THEN {$msg};END IF;END");
        $this->db->query("CREATE TRIGGER trg_item_periode_update BEFORE UPDATE ON pesanan_item FOR EACH ROW
        BEGIN IF EXISTS(SELECT 1 FROM pesanan p JOIN status_periode s ON s.tahun=YEAR(p.created_at) AND s.bulan=MONTH(p.created_at) AND s.dikunci=1 WHERE p.id=OLD.pesanan_id) THEN {$msg};END IF;END");
        $this->db->query("CREATE TRIGGER trg_item_periode_delete BEFORE DELETE ON pesanan_item FOR EACH ROW
        BEGIN IF EXISTS(SELECT 1 FROM pesanan p JOIN status_periode s ON s.tahun=YEAR(p.created_at) AND s.bulan=MONTH(p.created_at) AND s.dikunci=1 WHERE p.id=OLD.pesanan_id) THEN {$msg};END IF;END");
    }

    public function down()
    {
        foreach (['trg_pesanan_periode_update','trg_pesanan_periode_delete','trg_item_periode_insert','trg_item_periode_update','trg_item_periode_delete'] as $t) {
            $this->db->query('DROP TRIGGER IF EXISTS '.$t);
        }
        $this->db->query('DROP PROCEDURE IF EXISTS sp_buka_periode');
        $this->db->query('DROP TABLE IF EXISTS riwayat_periode');
    }
}
