<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tahap 2: keputusan dokumen yang tidak dapat diubah (persetujuan bertingkat, pemisahan tugas di basis data),
 * atasan-bawahan untuk pembatasan data, dan keputusan tinjauan hak akses.
 */
class AddApprovalsAndScopingTahap2 extends Migration
{
    private array $triggers = ['trg_pengguna_atasan_guard', 'trg_keputusan_sod', 'trg_keputusan_no_update', 'trg_keputusan_no_delete', 'trg_perubahan_hak_sod'];

    public function up()
    {
        $this->db->query('ALTER TABLE pengguna ADD COLUMN atasan_id BIGINT UNSIGNED NULL, ADD CONSTRAINT fk_pengguna_atasan FOREIGN KEY (atasan_id) REFERENCES pengguna(id) ON DELETE SET NULL ON UPDATE CASCADE');
        $this->db->query("ALTER TABLE tinjauan_hak_akses MODIFY hasil ENUM('sesuai','perlu_perubahan','pertahankan','cabut') NOT NULL");
        $this->db->query('ALTER TABLE retur_item ADD UNIQUE KEY uq_retur_item (retur_id, pesanan_item_id)');

        $this->db->query("CREATE TABLE IF NOT EXISTS keputusan_dokumen (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            jenis ENUM('retur','pembayaran','perubahan_hak') NOT NULL,
            dokumen_id BIGINT UNSIGNED NOT NULL,
            tingkat TINYINT UNSIGNED NOT NULL DEFAULT 1,
            keputusan ENUM('setuju','tolak') NOT NULL,
            alasan VARCHAR(255) NOT NULL,
            pelaku_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_keputusan_tingkat (jenis, dokumen_id, tingkat),
            UNIQUE KEY uq_keputusan_pelaku (jenis, dokumen_id, pelaku_id),
            CONSTRAINT fk_keputusan_pelaku FOREIGN KEY (pelaku_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT chk_keputusan_alasan CHECK (CHAR_LENGTH(alasan) >= 5)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $deny = "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT=";
        foreach ($this->triggers as $t) { $this->db->query('DROP TRIGGER IF EXISTS ' . $t); }
        $this->db->query("CREATE TRIGGER trg_pengguna_atasan_guard BEFORE UPDATE ON pengguna FOR EACH ROW
        BEGIN IF NEW.atasan_id IS NOT NULL AND NEW.atasan_id=NEW.id THEN {$deny}'Seseorang tidak dapat menjadi atasan dirinya sendiri';END IF;END");
        $this->db->query("CREATE TRIGGER trg_keputusan_sod BEFORE INSERT ON keputusan_dokumen FOR EACH ROW
        BEGIN
            DECLARE v_pembuat BIGINT UNSIGNED DEFAULT NULL;
            IF NEW.jenis='retur' THEN
                SELECT p.pengguna_id INTO v_pembuat FROM permintaan_retur r JOIN pesanan p ON p.id=r.pesanan_id WHERE r.id=NEW.dokumen_id;
            ELSEIF NEW.jenis='pembayaran' THEN
                SELECT pengguna_id INTO v_pembuat FROM pesanan WHERE id=NEW.dokumen_id;
            ELSE
                SELECT pemohon_id INTO v_pembuat FROM persetujuan_perubahan WHERE id=NEW.dokumen_id;
            END IF;
            IF v_pembuat IS NOT NULL AND v_pembuat=NEW.pelaku_id THEN {$deny}'Pemisahan tugas: pembuat dokumen tidak boleh memutuskan dokumennya sendiri';END IF;
        END");
        $this->db->query("CREATE TRIGGER trg_keputusan_no_update BEFORE UPDATE ON keputusan_dokumen FOR EACH ROW {$deny}'Keputusan dokumen tidak dapat diubah'");
        $this->db->query("CREATE TRIGGER trg_keputusan_no_delete BEFORE DELETE ON keputusan_dokumen FOR EACH ROW {$deny}'Keputusan dokumen tidak dapat dihapus'");
        $this->db->query("CREATE TRIGGER trg_perubahan_hak_sod BEFORE UPDATE ON persetujuan_perubahan FOR EACH ROW
        BEGIN IF NEW.penyetuju_id IS NOT NULL AND NEW.penyetuju_id=OLD.pemohon_id THEN {$deny}'Pemisahan tugas: pemohon tidak boleh menyetujui permintaannya sendiri';END IF;END");
    }

    public function down()
    {
        foreach ($this->triggers as $t) { $this->db->query('DROP TRIGGER IF EXISTS ' . $t); }
        $this->db->query('DROP TABLE IF EXISTS keputusan_dokumen');
        $this->db->query('ALTER TABLE retur_item DROP INDEX uq_retur_item');
        $this->db->query("ALTER TABLE tinjauan_hak_akses MODIFY hasil ENUM('sesuai','perlu_perubahan') NOT NULL");
        $this->db->query('ALTER TABLE pengguna DROP FOREIGN KEY fk_pengguna_atasan');
        $this->db->query('ALTER TABLE pengguna DROP COLUMN atasan_id');
    }
}
