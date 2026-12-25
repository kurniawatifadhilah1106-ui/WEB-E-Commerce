<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tahap 1 (50 fitur): peran bebas (bukan ENUM), status berupa acuan, constraint tambahan,
 * trigger audit tambah/hapus, function validasi yang dipakai trigger, dan kode galat procedure.
 */
class AddIntegrityValidationAndAuditCoverage extends Migration
{
    private array $triggers = [
        'trg_user_audit_insert','trg_user_audit_delete','trg_order_audit_insert','trg_order_audit_delete',
        'trg_product_audit_insert','trg_product_audit_delete','trg_user_validate_insert','trg_user_validate_update',
        'trg_peran_validate_insert','trg_peran_validate_update','trg_pesanan_status_guard','trg_izin_validate_insert','trg_izin_validate_update',
    ];

    public function up()
    {
        // 1) Peran harus bisa ditambah tanpa mengubah kode/skema: kolom legacy bukan ENUM lagi.
        $this->db->query("ALTER TABLE pengguna MODIFY peran VARCHAR(60) NOT NULL DEFAULT 'member'");

        // 2) Status/kurir memakai tabel acuan (bukan teks bebas).
        $this->db->query('ALTER TABLE pesanan ADD CONSTRAINT fk_pesanan_status FOREIGN KEY (status) REFERENCES referensi_status_pesanan(kode) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE pesanan ADD CONSTRAINT fk_pesanan_kurir FOREIGN KEY (kurir) REFERENCES referensi_kurir(kode) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE pengiriman MODIFY kurir VARCHAR(40) NOT NULL');
        $this->db->query('ALTER TABLE pengiriman ADD CONSTRAINT fk_pengiriman_kurir FOREIGN KEY (kurir) REFERENCES referensi_kurir(kode) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query("ALTER TABLE pengiriman ADD CONSTRAINT chk_pengiriman_status CHECK (status IN ('menunggu','dikirim','diterima','dikembalikan','gagal'))");
        $this->db->query("ALTER TABLE permintaan_retur ADD CONSTRAINT chk_retur_status CHECK (status IN ('diajukan','disetujui','ditolak','selesai','dibatalkan'))");
        $this->db->query("ALTER TABLE permintaan_retur ADD CONSTRAINT chk_retur_jenis CHECK (jenis IN ('refund_sebagian','refund_penuh','tukar_barang'))");

        // 3) Aturan penjaga tambahan.
        $this->db->query('ALTER TABLE produk ADD CONSTRAINT chk_produk_harga CHECK (harga >= 0)');
        $this->db->query('ALTER TABLE pesanan_item ADD CONSTRAINT chk_item_jumlah CHECK (jumlah > 0)');
        $this->db->query('ALTER TABLE pesanan_item ADD CONSTRAINT chk_item_harga CHECK (harga_satuan >= 0)');

        // 4) Function validasi.
        foreach (['fn_valid_telepon', 'fn_valid_kode'] as $f) { $this->db->query('DROP FUNCTION IF EXISTS '.$f); }
        $this->db->query("CREATE FUNCTION fn_valid_telepon(p_telp VARCHAR(30)) RETURNS TINYINT DETERMINISTIC NO SQL
            RETURN IF(p_telp REGEXP '^(\\\\+62|62|0)8[1-9][0-9]{6,11}$',1,0)");
        $this->db->query("CREATE FUNCTION fn_valid_kode(p_kode VARCHAR(100)) RETURNS TINYINT DETERMINISTIC NO SQL
            RETURN IF(p_kode COLLATE utf8mb4_bin REGEXP '^[a-z][a-z0-9_.]{1,99}$',1,0)");

        $bad = "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT=";
        $this->db->query("CREATE TRIGGER trg_user_validate_insert BEFORE INSERT ON pengguna FOR EACH ROW
        BEGIN
            IF fn_valid_email(NEW.email)=0 THEN {$bad}'Format email tidak valid';END IF;
            IF NEW.no_wa IS NOT NULL AND NEW.no_wa<>'' AND fn_valid_telepon(NEW.no_wa)=0 THEN {$bad}'Format nomor telepon tidak valid';END IF;
        END");
        $this->db->query("CREATE TRIGGER trg_user_validate_update BEFORE UPDATE ON pengguna FOR EACH ROW
        BEGIN
            IF NOT (NEW.email<=>OLD.email) AND fn_valid_email(NEW.email)=0 THEN {$bad}'Format email tidak valid';END IF;
            IF NOT (NEW.no_wa<=>OLD.no_wa) AND NEW.no_wa IS NOT NULL AND NEW.no_wa<>'' AND fn_valid_telepon(NEW.no_wa)=0 THEN {$bad}'Format nomor telepon tidak valid';END IF;
        END");
        $this->db->query("CREATE TRIGGER trg_peran_validate_insert BEFORE INSERT ON peran FOR EACH ROW
        BEGIN IF fn_valid_kode(NEW.kode)=0 THEN {$bad}'Format kode peran tidak valid';END IF;END");
        $this->db->query("CREATE TRIGGER trg_peran_validate_update BEFORE UPDATE ON peran FOR EACH ROW
        BEGIN IF NOT (NEW.kode<=>OLD.kode) AND fn_valid_kode(NEW.kode)=0 THEN {$bad}'Format kode peran tidak valid';END IF;END");
        $this->db->query("CREATE TRIGGER trg_izin_validate_insert BEFORE INSERT ON izin FOR EACH ROW
        BEGIN IF fn_valid_kode(NEW.kode)=0 THEN {$bad}'Format kode izin tidak valid';END IF;END");
        $this->db->query("CREATE TRIGGER trg_izin_validate_update BEFORE UPDATE ON izin FOR EACH ROW
        BEGIN IF NOT (NEW.kode<=>OLD.kode) AND fn_valid_kode(NEW.kode)=0 THEN {$bad}'Format kode izin tidak valid';END IF;END");

        // Dokumen berstatus akhir (selesai/dibatalkan) tidak boleh berpindah status lagi, walau lewat alat basis data.
        $this->db->query("CREATE TRIGGER trg_pesanan_status_guard BEFORE UPDATE ON pesanan FOR EACH ROW
        BEGIN
            IF NOT (NEW.status<=>OLD.status) AND EXISTS(SELECT 1 FROM referensi_status_pesanan WHERE kode=OLD.status AND terminal=1) THEN
                {$bad}'Pesanan berstatus akhir tidak boleh diubah statusnya';
            END IF;
        END");

        // 5) Trigger audit tambah/hapus pada tabel penting.
        $this->db->query("CREATE TRIGGER trg_user_audit_insert AFTER INSERT ON pengguna FOR EACH ROW
        INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_baru,terjadi_pada)
        VALUES(@toko_actor_id,'db_user_created','pengguna',NEW.id,JSON_OBJECT('email',NEW.email,'nama',NEW.nama,'peran',NEW.peran,'aktif',NEW.aktif),NOW())");
        $this->db->query("CREATE TRIGGER trg_user_audit_delete AFTER DELETE ON pengguna FOR EACH ROW
        INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_lama,terjadi_pada)
        VALUES(@toko_actor_id,'db_user_deleted','pengguna',OLD.id,JSON_OBJECT('email',OLD.email,'nama',OLD.nama,'peran',OLD.peran,'aktif',OLD.aktif),NOW())");
        $this->db->query("CREATE TRIGGER trg_order_audit_insert AFTER INSERT ON pesanan FOR EACH ROW
        INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_baru,terjadi_pada)
        VALUES(@toko_actor_id,'db_order_created','pesanan',NEW.id,JSON_OBJECT('nomor',NEW.nomor,'status',NEW.status,'total',NEW.total),NOW())");
        $this->db->query("CREATE TRIGGER trg_order_audit_delete AFTER DELETE ON pesanan FOR EACH ROW
        INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_lama,terjadi_pada)
        VALUES(@toko_actor_id,'db_order_deleted','pesanan',OLD.id,JSON_OBJECT('nomor',OLD.nomor,'status',OLD.status,'total',OLD.total),NOW())");
        $this->db->query("CREATE TRIGGER trg_product_audit_insert AFTER INSERT ON produk FOR EACH ROW
        INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_baru,terjadi_pada)
        VALUES(@toko_actor_id,'db_product_created','produk',NEW.id,JSON_OBJECT('nama_id',NEW.nama_id,'harga',NEW.harga,'stok',NEW.stok,'aktif',NEW.aktif),NOW())");
        $this->db->query("CREATE TRIGGER trg_product_audit_delete AFTER DELETE ON produk FOR EACH ROW
        INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_lama,terjadi_pada)
        VALUES(@toko_actor_id,'db_product_deleted','produk',OLD.id,JSON_OBJECT('nama_id',OLD.nama_id,'harga',OLD.harga,'stok',OLD.stok,'aktif',OLD.aktif),NOW())");

        // 6) Procedure reservasi dengan kode galat terstruktur.
        $this->db->query('DROP PROCEDURE IF EXISTS sp_reservasi_produk');
        $this->db->query("CREATE PROCEDURE sp_reservasi_produk(IN p_order_id BIGINT UNSIGNED,IN p_produk_id BIGINT UNSIGNED,IN p_jumlah INT UNSIGNED,IN p_actor_id BIGINT UNSIGNED,OUT p_ok TINYINT,OUT p_pesan VARCHAR(255),OUT p_kode VARCHAR(30))
        BEGIN
            DECLARE v_stok INT DEFAULT NULL;
            DECLARE v_nama VARCHAR(190) DEFAULT NULL;
            DECLARE v_now DATETIME DEFAULT NOW();
            DECLARE v_expiry DATETIME DEFAULT DATE_ADD(NOW(),INTERVAL 24 HOUR);
            DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_stok=NULL;
            IF NOT EXISTS(SELECT 1 FROM pesanan WHERE id=p_order_id) THEN
                SET p_ok=0;SET p_kode='PESANAN_TIDAK_ADA';SET p_pesan='Pesanan tidak ditemukan';
            ELSE
                SELECT stok,nama_id INTO v_stok,v_nama FROM produk WHERE id=p_produk_id AND aktif=1 AND deleted_at IS NULL FOR UPDATE;
                IF v_stok IS NULL THEN SET p_ok=0;SET p_kode='PRODUK_TIDAK_TERSEDIA';SET p_pesan='Produk tidak tersedia';
                ELSEIF p_jumlah<1 THEN SET p_ok=0;SET p_kode='JUMLAH_TIDAK_VALID';SET p_pesan='Jumlah harus minimal 1';
                ELSEIF v_stok<p_jumlah THEN SET p_ok=0;SET p_kode='STOK_TIDAK_CUKUP';SET p_pesan=CONCAT('Stok ',v_nama,' tidak mencukupi');
                ELSE
                    UPDATE produk SET stok=stok-p_jumlah,updated_at=v_now WHERE id=p_produk_id;
                    INSERT INTO mutasi_stok(produk_id,jenis,jumlah,stok_sebelum,stok_sesudah,referensi,catatan,dibuat_oleh,created_at)
                    SELECT p_produk_id,'reservasi',-p_jumlah,v_stok,v_stok-p_jumlah,nomor,'Reservasi stok 24 jam',p_actor_id,v_now FROM pesanan WHERE id=p_order_id;
                    INSERT INTO reservasi_stok(pesanan_id,produk_id,jumlah,status,berakhir_pada,created_at) VALUES(p_order_id,p_produk_id,p_jumlah,'aktif',v_expiry,v_now);
                    SET p_ok=1;SET p_kode='OK';SET p_pesan='OK';
                END IF;
            END IF;
        END");
    }

    public function down()
    {
        foreach ($this->triggers as $t) { $this->db->query('DROP TRIGGER IF EXISTS '.$t); }
        $this->db->query('DROP FUNCTION IF EXISTS fn_valid_telepon');
        $this->db->query('DROP FUNCTION IF EXISTS fn_valid_kode');
        foreach (['chk_item_harga','chk_item_jumlah'] as $c) { $this->db->query("ALTER TABLE pesanan_item DROP CONSTRAINT $c"); }
        $this->db->query('ALTER TABLE produk DROP CONSTRAINT chk_produk_harga');
        $this->db->query('ALTER TABLE permintaan_retur DROP CONSTRAINT chk_retur_jenis');
        $this->db->query('ALTER TABLE permintaan_retur DROP CONSTRAINT chk_retur_status');
        $this->db->query('ALTER TABLE pengiriman DROP CONSTRAINT chk_pengiriman_status');
        $this->db->query('ALTER TABLE pengiriman DROP FOREIGN KEY fk_pengiriman_kurir');
        $this->db->query('ALTER TABLE pesanan DROP FOREIGN KEY fk_pesanan_kurir');
        $this->db->query('ALTER TABLE pesanan DROP FOREIGN KEY fk_pesanan_status');
    }
}
