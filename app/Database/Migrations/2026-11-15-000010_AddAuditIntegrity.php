<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddAuditIntegrity extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS aktivitas_pengguna (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pengguna_id BIGINT UNSIGNED NULL,
            metode VARCHAR(10) NOT NULL,
            path VARCHAR(255) NOT NULL,
            status_http SMALLINT NOT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_activity_user_time(pengguna_id,created_at),
            INDEX idx_activity_path(path,created_at),
            FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("CREATE TABLE IF NOT EXISTS audit_log_arsip (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            audit_id BIGINT UNSIGNED NOT NULL UNIQUE,
            data_audit JSON NOT NULL,
            hash_sebelumnya CHAR(64) NULL,
            hash_arsip CHAR(64) NOT NULL,
            diarsipkan_pada DATETIME NOT NULL,
            INDEX idx_audit_archive_time(diarsipkan_pada)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("CREATE TABLE IF NOT EXISTS audit_chain_lock (id TINYINT UNSIGNED PRIMARY KEY,versi BIGINT UNSIGNED NOT NULL DEFAULT 0) ENGINE=InnoDB");
        $this->db->query('INSERT IGNORE INTO audit_chain_lock(id,versi) VALUES(1,0)');
        $this->db->query('DROP TRIGGER IF EXISTS trg_audit_hash_after_insert');
        $this->db->query("CREATE TRIGGER trg_audit_hash_after_insert AFTER INSERT ON audit_log FOR EACH ROW
        BEGIN
            DECLARE previous_hash CHAR(64) DEFAULT NULL;
            UPDATE audit_chain_lock SET versi=versi+1 WHERE id=1;
            SELECT hash_saat_ini INTO previous_hash FROM audit_hash ORDER BY id DESC LIMIT 1;
            INSERT INTO audit_hash(audit_id,hash_sebelumnya,hash_saat_ini,created_at)
            VALUES(NEW.id,previous_hash,SHA2(CONCAT(COALESCE(previous_hash,''),'|',NEW.id,'|',COALESCE(NEW.pengguna_id,''),'|',NEW.aksi,'|',NEW.entitas,'|',COALESCE(NEW.entitas_id,''),'|',COALESCE(CAST(NEW.data_lama AS CHAR),''),'|',COALESCE(CAST(NEW.data_baru AS CHAR),''),'|',NEW.terjadi_pada),256),NOW());
        END");
        $this->db->query('DROP TRIGGER IF EXISTS trg_audit_immutable_update');
        $this->db->query("CREATE TRIGGER trg_audit_immutable_update BEFORE UPDATE ON audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Audit log bersifat immutable'");
        $this->db->query('DROP TRIGGER IF EXISTS trg_audit_immutable_delete');
        $this->db->query("CREATE TRIGGER trg_audit_immutable_delete BEFORE DELETE ON audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Audit log bersifat immutable'");
        $this->db->query('DROP TRIGGER IF EXISTS trg_product_audit_update');
        $this->db->query("CREATE TRIGGER trg_product_audit_update AFTER UPDATE ON produk FOR EACH ROW
        BEGIN
            IF NOT (OLD.nama_id <=> NEW.nama_id) OR NOT (OLD.harga <=> NEW.harga) OR NOT (OLD.harga_diskon <=> NEW.harga_diskon) OR NOT (OLD.stok <=> NEW.stok) OR NOT (OLD.aktif <=> NEW.aktif) OR NOT (OLD.deleted_at <=> NEW.deleted_at) THEN
                INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_lama,data_baru,terjadi_pada)
                VALUES(@toko_actor_id,'db_product_updated','produk',NEW.id,JSON_OBJECT('nama_id',OLD.nama_id,'harga',OLD.harga,'harga_diskon',OLD.harga_diskon,'stok',OLD.stok,'aktif',OLD.aktif,'deleted_at',OLD.deleted_at),JSON_OBJECT('nama_id',NEW.nama_id,'harga',NEW.harga,'harga_diskon',NEW.harga_diskon,'stok',NEW.stok,'aktif',NEW.aktif,'deleted_at',NEW.deleted_at),NOW());
            END IF;
        END");
        $this->db->query('DROP TRIGGER IF EXISTS trg_user_audit_update');
        $this->db->query("CREATE TRIGGER trg_user_audit_update AFTER UPDATE ON pengguna FOR EACH ROW
        BEGIN
            IF NOT (OLD.email <=> NEW.email) OR NOT (OLD.nama <=> NEW.nama) OR NOT (OLD.peran <=> NEW.peran) OR NOT (OLD.aktif <=> NEW.aktif) THEN
                INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_lama,data_baru,terjadi_pada)
                VALUES(@toko_actor_id,'db_user_updated','pengguna',NEW.id,JSON_OBJECT('email',OLD.email,'nama',OLD.nama,'peran',OLD.peran,'aktif',OLD.aktif),JSON_OBJECT('email',NEW.email,'nama',NEW.nama,'peran',NEW.peran,'aktif',NEW.aktif),NOW());
            END IF;
        END");
        $this->db->query('DROP TRIGGER IF EXISTS trg_order_audit_update');
        $this->db->query("CREATE TRIGGER trg_order_audit_update AFTER UPDATE ON pesanan FOR EACH ROW
        BEGIN
            IF NOT (OLD.status <=> NEW.status) OR NOT (OLD.total <=> NEW.total) OR NOT (OLD.resi <=> NEW.resi) THEN
                INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_lama,data_baru,terjadi_pada)
                VALUES(@toko_actor_id,'db_order_updated','pesanan',NEW.id,JSON_OBJECT('status',OLD.status,'total',OLD.total,'resi',OLD.resi),JSON_OBJECT('status',NEW.status,'total',NEW.total,'resi',NEW.resi),NOW());
            END IF;
        END");
    }
    public function down()
    {
        foreach(['trg_order_audit_update','trg_user_audit_update','trg_product_audit_update','trg_audit_immutable_delete','trg_audit_immutable_update','trg_audit_hash_after_insert'] as $trigger)$this->db->query('DROP TRIGGER IF EXISTS `'.$trigger.'`');
        foreach(['audit_chain_lock','audit_log_arsip','aktivitas_pengguna'] as $table)$this->db->query('DROP TABLE IF EXISTS `'.$table.'`');
    }
}
