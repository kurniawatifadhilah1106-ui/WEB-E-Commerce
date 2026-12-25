<?php
declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Melengkapi fitur 113 (anonimisasi dan penghapusan data pribadi).
 *
 * Masalah yang diperbaiki:
 * 1. Trigger audit tabel pengguna menyalin email dan nama asli ke audit_log. Log audit bersifat immutable dan
 *    masuk rantai hash, sehingga data itu tidak mungkin dihapus. Trigger kini hanya mencatat data non-pribadi
 *    (peran, status aktif, dan penanda bahwa email atau nama berubah).
 * 2. Prosedur lama hanya membersihkan sebagian tabel. Prosedur baru membersihkan seluruh tabel yang memuat data
 *    pribadi pengguna, termasuk antrean surel, riwayat masuk (juga percobaan gagal dengan email yang sama),
 *    data terenkripsi, kunci API, webhook, berkas, dan hasil AI. Catatan keuangan pesanan tetap utuh.
 * Berkas fisik dihapus oleh App\Libraries\PersonalDataEraser sebelum/sesudah prosedur ini dipanggil.
 */
class CompleteAnonymization extends Migration
{
    public function up()
    {
        foreach (['trg_user_audit_insert', 'trg_user_audit_update', 'trg_user_audit_delete'] as $trigger) {
            $this->db->query('DROP TRIGGER IF EXISTS ' . $trigger);
        }

        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_user_audit_insert AFTER INSERT ON pengguna FOR EACH ROW
INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_baru,terjadi_pada)
VALUES(@toko_actor_id,'db_user_created','pengguna',NEW.id,JSON_OBJECT('peran',NEW.peran,'aktif',NEW.aktif),NOW())
SQL);

        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_user_audit_update AFTER UPDATE ON pengguna FOR EACH ROW
BEGIN
    IF NOT (OLD.email <=> NEW.email) OR NOT (OLD.nama <=> NEW.nama) OR NOT (OLD.peran <=> NEW.peran) OR NOT (OLD.aktif <=> NEW.aktif) THEN
        INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_lama,data_baru,terjadi_pada)
        VALUES(@toko_actor_id,'db_user_updated','pengguna',NEW.id,
            JSON_OBJECT('peran',OLD.peran,'aktif',OLD.aktif),
            JSON_OBJECT('peran',NEW.peran,'aktif',NEW.aktif,'email_diubah',IF(OLD.email <=> NEW.email,'tidak','ya'),'nama_diubah',IF(OLD.nama <=> NEW.nama,'tidak','ya')),
            NOW());
    END IF;
END
SQL);

        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_user_audit_delete AFTER DELETE ON pengguna FOR EACH ROW
INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_lama,terjadi_pada)
VALUES(@toko_actor_id,'db_user_deleted','pengguna',OLD.id,JSON_OBJECT('peran',OLD.peran,'aktif',OLD.aktif),NOW())
SQL);

        $this->db->query('DROP PROCEDURE IF EXISTS sp_anonimisasi_pengguna');
        $this->db->query(<<<'SQL'
CREATE PROCEDURE sp_anonimisasi_pengguna(IN p_user_id BIGINT UNSIGNED,IN p_actor_id BIGINT UNSIGNED,OUT p_ok TINYINT,OUT p_message VARCHAR(255))
BEGIN
    DECLARE v_exists INT DEFAULT 0;
    DECLARE v_email VARCHAR(190) DEFAULT NULL;
    DECLARE v_username VARCHAR(60) DEFAULT NULL;
    SELECT COUNT(*) INTO v_exists FROM pengguna WHERE id=p_user_id AND peran<>'admin_utama';
    IF v_exists=0 THEN
        SET p_ok=0;SET p_message='Pengguna tidak ditemukan atau Admin Utama dilindungi';
    ELSE
        SELECT email,username INTO v_email,v_username FROM pengguna WHERE id=p_user_id;

        DELETE FROM email_outbox WHERE recipient=v_email;
        DELETE FROM riwayat_login WHERE pengguna_id=p_user_id OR identitas=v_email OR (v_username IS NOT NULL AND identitas=v_username);

        UPDATE pengguna SET nama=CONCAT('Pengguna dihapus #',id),email=CONCAT('hapus-',id,'@example.invalid'),username=NULL,no_wa=NULL,password=SHA2(CONCAT(UUID(),RAND()),256),two_factor_secret=NULL,aktif=0,deleted_at=NOW(),updated_at=NOW() WHERE id=p_user_id;

        DELETE v FROM versi_berkas_pengguna v JOIN berkas_pengguna b ON b.id=v.berkas_id WHERE b.pengguna_id=p_user_id;
        DELETE FROM berkas_pengguna WHERE pengguna_id=p_user_id;
        DELETE FROM video_unboxing WHERE pengguna_id=p_user_id;
        DELETE FROM permintaan_ekspor_data WHERE pengguna_id=p_user_id;

        DELETE FROM alamat_pengguna WHERE pengguna_id=p_user_id;
        UPDATE pesanan SET nama='Data dihapus',no_wa='-',alamat='Data dihapus',provinsi='-',kota='-',kecamatan='-',kode_pos=NULL,catatan=NULL WHERE pengguna_id=p_user_id;
        UPDATE komentar_pesanan SET isi='[komentar dihapus]' WHERE pengguna_id=p_user_id;
        DELETE FROM keranjang WHERE pengguna_id=p_user_id;
        DELETE FROM pesanan_berulang WHERE pengguna_id=p_user_id;

        DELETE FROM sesi_akun WHERE pengguna_id=p_user_id;
        DELETE FROM perangkat_tepercaya WHERE pengguna_id=p_user_id;
        DELETE FROM token_pemulihan_sandi WHERE pengguna_id=p_user_id;
        DELETE FROM token_verifikasi_surel WHERE pengguna_id=p_user_id;
        DELETE FROM tautan_masuk WHERE pengguna_id=p_user_id;
        DELETE FROM kode_pemulihan_2fa WHERE pengguna_id=p_user_id;
        DELETE FROM identitas_eksternal WHERE pengguna_id=p_user_id;
        DELETE FROM pengguna_peran WHERE pengguna_id=p_user_id;

        DELETE FROM data_pribadi_terenkripsi WHERE pengguna_id=p_user_id;
        DELETE FROM api_key WHERE pengguna_id=p_user_id;
        DELETE FROM webhook WHERE pengguna_id=p_user_id;
        DELETE FROM laporan_favorit WHERE pengguna_id=p_user_id;
        DELETE FROM laporan_terjadwal WHERE pengguna_id=p_user_id;
        DELETE FROM preferensi_pengguna WHERE pengguna_id=p_user_id;
        DELETE FROM notifikasi WHERE pengguna_id=p_user_id;
        DELETE FROM aktivitas_pengguna WHERE pengguna_id=p_user_id;
        DELETE FROM antrean_pekerjaan WHERE pengguna_id=p_user_id;
        DELETE FROM ai_ringkasan_dokumen WHERE pengguna_id=p_user_id;
        DELETE FROM ai_embedding WHERE pengguna_id=p_user_id;
        UPDATE log_kesalahan SET pengguna_id=NULL WHERE pengguna_id=p_user_id;

        INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_baru,terjadi_pada) VALUES(p_actor_id,'personal_data_anonymized','pengguna',p_user_id,JSON_OBJECT('reason','Permintaan hak penghapusan data'),NOW());
        SET p_ok=1;SET p_message='Data pribadi dianonimkan; catatan transaksi dipertahankan';
    END IF;
END
SQL);
    }

    public function down()
    {
        // Sengaja tidak dikembalikan: versi lama menaruh email dan nama asli di audit_log yang tidak dapat dihapus.
    }
}
