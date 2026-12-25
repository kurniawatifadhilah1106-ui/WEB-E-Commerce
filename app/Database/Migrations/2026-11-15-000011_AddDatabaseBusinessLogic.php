<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddDatabaseBusinessLogic extends Migration
{
    public function up()
    {
        foreach(['ev_refresh_daily_sales','trg_product_guard_insert','trg_product_guard_update','trg_stock_movement_validate','trg_order_item_validate','trg_order_item_validate_update','trg_order_item_total_after_insert','trg_order_item_total_after_update','trg_order_item_total_after_delete','trg_order_number_before_insert'] as $name)$this->db->query('DROP '.(str_starts_with($name,'ev_')?'EVENT':'TRIGGER').' IF EXISTS `'.$name.'`');
        foreach(['vw_produk_publik','vw_pesanan_admin_summary'] as $view)$this->db->query('DROP VIEW IF EXISTS `'.$view.'`');
        foreach(['sp_reservasi_produk','sp_lepas_reservasi_pesanan','sp_pesanan_member','sp_tutup_periode','sp_refresh_rekap_penjualan','sp_anonimisasi_pengguna','sp_batch_audit_review'] as $routine)$this->db->query('DROP PROCEDURE IF EXISTS `'.$routine.'`');
        foreach(['fn_valid_email','fn_total_item','fn_harga_setelah_diskon'] as $routine)$this->db->query('DROP FUNCTION IF EXISTS `'.$routine.'`');

        $this->db->query("CREATE FUNCTION fn_valid_email(p_email VARCHAR(190)) RETURNS TINYINT DETERMINISTIC NO SQL RETURN IF(p_email REGEXP '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\\\\.[A-Za-z]{2,}$',1,0)");
        $this->db->query("CREATE FUNCTION fn_total_item(p_harga BIGINT,p_jumlah INT) RETURNS BIGINT DETERMINISTIC NO SQL RETURN IF(p_harga<0 OR p_jumlah<0,NULL,p_harga*p_jumlah)");
        $this->db->query("CREATE FUNCTION fn_harga_setelah_diskon(p_harga BIGINT,p_diskon BIGINT) RETURNS BIGINT DETERMINISTIC NO SQL RETURN IF(p_diskon IS NULL,p_harga,IF(p_diskon>p_harga,NULL,p_harga-p_diskon))");

        $this->db->query("CREATE PROCEDURE sp_reservasi_produk(IN p_order_id BIGINT UNSIGNED,IN p_produk_id BIGINT UNSIGNED,IN p_jumlah INT UNSIGNED,IN p_actor_id BIGINT UNSIGNED,OUT p_ok TINYINT,OUT p_pesan VARCHAR(255))
        BEGIN
            DECLARE v_stok INT DEFAULT NULL;
            DECLARE v_nama VARCHAR(190) DEFAULT NULL;
            DECLARE v_now DATETIME DEFAULT NOW();
            DECLARE v_expiry DATETIME DEFAULT DATE_ADD(NOW(),INTERVAL 24 HOUR);
            DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_stok=NULL;
            SELECT stok,nama_id INTO v_stok,v_nama FROM produk WHERE id=p_produk_id AND aktif=1 AND deleted_at IS NULL FOR UPDATE;
            IF v_stok IS NULL THEN SET p_ok=0;SET p_pesan='Produk tidak tersedia';
            ELSEIF p_jumlah<1 OR v_stok<p_jumlah THEN SET p_ok=0;SET p_pesan=CONCAT('Stok ',v_nama,' tidak mencukupi');
            ELSE
                UPDATE produk SET stok=stok-p_jumlah,updated_at=v_now WHERE id=p_produk_id;
                INSERT INTO mutasi_stok(produk_id,jenis,jumlah,stok_sebelum,stok_sesudah,referensi,catatan,dibuat_oleh,created_at)
                SELECT p_produk_id,'reservasi',-p_jumlah,v_stok,v_stok-p_jumlah,nomor,'Reservasi stok 24 jam',p_actor_id,v_now FROM pesanan WHERE id=p_order_id;
                INSERT INTO reservasi_stok(pesanan_id,produk_id,jumlah,status,berakhir_pada,created_at) VALUES(p_order_id,p_produk_id,p_jumlah,'aktif',v_expiry,v_now);
                SET p_ok=1;SET p_pesan='OK';
            END IF;
        END");

        $this->db->query("CREATE PROCEDURE sp_lepas_reservasi_pesanan(IN p_order_id BIGINT UNSIGNED,IN p_actor_id BIGINT UNSIGNED,OUT p_released INT)
        BEGIN
            DECLARE done INT DEFAULT 0;DECLARE v_id BIGINT UNSIGNED;DECLARE v_product BIGINT UNSIGNED;DECLARE v_qty INT;DECLARE v_stock INT;DECLARE v_number VARCHAR(60);
            DECLARE c CURSOR FOR SELECT id,produk_id,jumlah FROM reservasi_stok WHERE pesanan_id=p_order_id AND status='aktif' FOR UPDATE;
            DECLARE CONTINUE HANDLER FOR NOT FOUND SET done=1;
            SET p_released=0;SELECT nomor INTO v_number FROM pesanan WHERE id=p_order_id FOR UPDATE;
            OPEN c;release_loop: LOOP FETCH c INTO v_id,v_product,v_qty;IF done=1 THEN LEAVE release_loop;END IF;
                SELECT stok INTO v_stock FROM produk WHERE id=v_product FOR UPDATE;
                UPDATE produk SET stok=stok+v_qty,updated_at=NOW() WHERE id=v_product;
                INSERT INTO mutasi_stok(produk_id,jenis,jumlah,stok_sebelum,stok_sesudah,referensi,catatan,dibuat_oleh,created_at) VALUES(v_product,'lepas_reservasi',v_qty,v_stock,v_stock+v_qty,v_number,'Reservasi dilepas melalui prosedur',p_actor_id,NOW());
                UPDATE reservasi_stok SET status='dilepas' WHERE id=v_id;SET p_released=p_released+1;
            END LOOP;CLOSE c;
        END");

        $this->db->query("CREATE PROCEDURE sp_pesanan_member(IN p_user_id BIGINT UNSIGNED,IN p_limit INT)
        BEGIN DECLARE v_limit INT DEFAULT 50; SET v_limit=LEAST(GREATEST(p_limit,1),100); SELECT id,nomor,total,status,created_at,diterima_pada FROM pesanan WHERE pengguna_id=p_user_id ORDER BY created_at DESC LIMIT v_limit; END");
        $this->db->query("CREATE PROCEDURE sp_tutup_periode(IN p_tahun SMALLINT,IN p_bulan TINYINT,IN p_actor BIGINT UNSIGNED,OUT p_ok TINYINT,OUT p_message VARCHAR(255))
        BEGIN IF p_tahun<2020 OR p_tahun>2100 OR p_bulan<1 OR p_bulan>12 THEN SET p_ok=0;SET p_message='Periode tidak valid';ELSE INSERT INTO status_periode(tahun,bulan,dikunci,dikunci_oleh,dikunci_pada) VALUES(p_tahun,p_bulan,1,p_actor,NOW()) ON DUPLICATE KEY UPDATE dikunci=1,dikunci_oleh=p_actor,dikunci_pada=NOW();SET p_ok=1;SET p_message='Periode dikunci';END IF;END");
        $this->db->query("CREATE PROCEDURE sp_refresh_rekap_penjualan()
        BEGIN
            DECLARE v_from DATE DEFAULT DATE_SUB(CURDATE(),INTERVAL 90 DAY);
            DELETE FROM rekap_penjualan_harian WHERE tanggal>=v_from;
            INSERT INTO rekap_penjualan_harian(tanggal,kategori_key,kategori_id,kategori_nama,jumlah_pesanan,jumlah_item,omzet,diperbarui_pada)
            SELECT DATE(p.created_at),COALESCE(pr.kategori_id,0),pr.kategori_id,COALESCE(k.nama,'Tanpa kategori'),COUNT(DISTINCT p.id),SUM(pi.jumlah),SUM(pi.subtotal),NOW()
            FROM pesanan p JOIN pesanan_item pi ON pi.pesanan_id=p.id LEFT JOIN produk pr ON pr.id=pi.produk_id LEFT JOIN kategori_produk k ON k.id=pr.kategori_id
            WHERE p.status='selesai' AND p.created_at>=v_from GROUP BY DATE(p.created_at),pr.kategori_id,k.nama;
        END");
        $this->db->query("CREATE PROCEDURE sp_anonimisasi_pengguna(IN p_user_id BIGINT UNSIGNED,IN p_actor_id BIGINT UNSIGNED,OUT p_ok TINYINT,OUT p_message VARCHAR(255))
        BEGIN
            DECLARE v_exists INT DEFAULT 0;SELECT COUNT(*) INTO v_exists FROM pengguna WHERE id=p_user_id AND peran<>'admin_utama';
            IF v_exists=0 THEN SET p_ok=0;SET p_message='Pengguna tidak ditemukan atau Admin Utama dilindungi';
            ELSE
                UPDATE pengguna SET nama=CONCAT('Pengguna dihapus #',id),email=CONCAT('hapus-',id,'@example.invalid'),aktif=0,deleted_at=NOW(),updated_at=NOW() WHERE id=p_user_id;
                DELETE FROM alamat_pengguna WHERE pengguna_id=p_user_id;
                UPDATE pesanan SET nama='Data dihapus',no_wa='-',alamat='Data dihapus',provinsi='-',kota='-',kecamatan='-',kode_pos=NULL WHERE pengguna_id=p_user_id;
                DELETE FROM sesi_akun WHERE pengguna_id=p_user_id;DELETE FROM perangkat_tepercaya WHERE pengguna_id=p_user_id;DELETE FROM token_pemulihan_sandi WHERE pengguna_id=p_user_id;DELETE FROM token_verifikasi_surel WHERE pengguna_id=p_user_id;DELETE FROM tautan_masuk WHERE pengguna_id=p_user_id;DELETE FROM identitas_eksternal WHERE pengguna_id=p_user_id;DELETE FROM notifikasi WHERE pengguna_id=p_user_id;
                INSERT INTO audit_log(pengguna_id,aksi,entitas,entitas_id,data_baru,terjadi_pada) VALUES(p_actor_id,'personal_data_anonymized','pengguna',p_user_id,JSON_OBJECT('reason','Permintaan hak penghapusan data'),NOW());
                SET p_ok=1;SET p_message='Data pribadi dianonimkan; catatan transaksi dipertahankan';
            END IF;
        END");
        $this->db->query("CREATE PROCEDURE sp_batch_audit_review(IN p_limit INT,OUT p_count INT)
        BEGIN
            DECLARE done INT DEFAULT 0;DECLARE v_user BIGINT UNSIGNED;DECLARE v_limit INT DEFAULT 100;
            DECLARE c CURSOR FOR SELECT id FROM pengguna WHERE aktif=1 ORDER BY id LIMIT v_limit;
            DECLARE CONTINUE HANDLER FOR NOT FOUND SET done=1;SET p_count=0;SET v_limit=LEAST(GREATEST(p_limit,1),500);OPEN c;
            review_loop: LOOP FETCH c INTO v_user;IF done=1 THEN LEAVE review_loop;END IF;
                IF NOT EXISTS(SELECT 1 FROM tinjauan_hak_akses WHERE pengguna_id=v_user AND ditinjau_pada>=DATE_SUB(NOW(),INTERVAL 90 DAY)) THEN
                    INSERT INTO tinjauan_hak_akses(pengguna_id,reviewer_id,hasil,catatan,ditinjau_pada,tinjau_berikutnya,created_at) VALUES(v_user,NULL,'perlu_perubahan','Review otomatis menandai akses untuk ditinjau Admin Utama',NOW(),NOW(),NOW());SET p_count=p_count+1;
                END IF;
            END LOOP;CLOSE c;
        END");

        $this->db->query("CREATE TRIGGER trg_product_guard_insert BEFORE INSERT ON produk FOR EACH ROW
        BEGIN IF NEW.harga<=0 OR (NEW.harga_diskon IS NOT NULL AND NEW.harga_diskon>NEW.harga) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Harga produk tidak valid';END IF;END");
        $this->db->query("CREATE TRIGGER trg_product_guard_update BEFORE UPDATE ON produk FOR EACH ROW
        BEGIN IF NEW.harga<=0 OR (NEW.harga_diskon IS NOT NULL AND NEW.harga_diskon>NEW.harga) OR NEW.stok<0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Harga atau stok produk tidak valid';END IF;END");
        $this->db->query("CREATE TRIGGER trg_stock_movement_validate BEFORE INSERT ON mutasi_stok FOR EACH ROW
        BEGIN IF NEW.stok_sesudah<>(NEW.stok_sebelum+NEW.jumlah) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Mutasi stok tidak seimbang';END IF;END");
        $this->db->query("CREATE TRIGGER trg_order_item_validate BEFORE INSERT ON pesanan_item FOR EACH ROW
        BEGIN IF NEW.subtotal<>(fn_total_item(NEW.harga_satuan,NEW.jumlah)) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Subtotal item tidak valid';END IF;END");
        $this->db->query("CREATE TRIGGER trg_order_item_validate_update BEFORE UPDATE ON pesanan_item FOR EACH ROW
        BEGIN IF NEW.pesanan_id<>OLD.pesanan_id THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Rincian tidak boleh dipindahkan antar pesanan';END IF;IF NEW.subtotal<>(fn_total_item(NEW.harga_satuan,NEW.jumlah)) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Subtotal item tidak valid';END IF;END");
        $this->db->query("CREATE TRIGGER trg_order_number_before_insert BEFORE INSERT ON pesanan FOR EACH ROW
        BEGIN IF NEW.nomor IS NULL OR NEW.nomor='' THEN SET NEW.nomor=CONCAT('ORD-',DATE_FORMAT(NOW(),'%Y%m%d'),'-',UPPER(REPLACE(UUID(),'-','')));END IF;IF NEW.token IS NULL OR NEW.token='' THEN SET NEW.token=SHA2(UUID(),256);END IF;END");
        $this->db->query("CREATE TRIGGER trg_order_item_total_after_insert AFTER INSERT ON pesanan_item FOR EACH ROW
        BEGIN UPDATE pesanan SET total=GREATEST(subtotal+NEW.subtotal-diskon,0),subtotal=subtotal+NEW.subtotal,updated_at=NOW() WHERE id=NEW.pesanan_id;END");
        $this->db->query("CREATE TRIGGER trg_order_item_total_after_update AFTER UPDATE ON pesanan_item FOR EACH ROW
        BEGIN UPDATE pesanan SET total=GREATEST(total-OLD.subtotal+NEW.subtotal,0),subtotal=GREATEST(subtotal-OLD.subtotal+NEW.subtotal,0),updated_at=NOW() WHERE id=NEW.pesanan_id;END");
        $this->db->query("CREATE TRIGGER trg_order_item_total_after_delete AFTER DELETE ON pesanan_item FOR EACH ROW
        BEGIN UPDATE pesanan SET total=GREATEST(total-OLD.subtotal,0),subtotal=GREATEST(subtotal-OLD.subtotal,0),updated_at=NOW() WHERE id=OLD.pesanan_id;END");

        $this->db->query("CREATE VIEW vw_produk_publik AS SELECT id,slug,nama_id,nama_en,deskripsi_id,deskripsi_en,kategori_id,harga,harga_diskon,stok,preorder,created_at FROM produk WHERE aktif=1 AND deleted_at IS NULL");
        $this->db->query("CREATE VIEW vw_pesanan_admin_summary AS SELECT p.id,p.nomor,p.pengguna_id,p.status,p.created_at,p.total,COUNT(pi.id) AS jumlah_baris,SUM(pi.jumlah) AS jumlah_item FROM pesanan p LEFT JOIN pesanan_item pi ON pi.pesanan_id=p.id GROUP BY p.id,p.nomor,p.pengguna_id,p.status,p.created_at,p.total");
        $this->db->query("CREATE EVENT ev_refresh_daily_sales ON SCHEDULE EVERY 1 DAY STARTS CURRENT_TIMESTAMP + INTERVAL 1 DAY DO CALL sp_refresh_rekap_penjualan()");
    }
    public function down()
    {
        $this->db->query('DROP EVENT IF EXISTS ev_refresh_daily_sales');
        foreach(['trg_order_item_total_after_delete','trg_order_item_total_after_update','trg_order_item_total_after_insert','trg_order_number_before_insert','trg_order_item_validate_update','trg_order_item_validate','trg_stock_movement_validate','trg_product_guard_update','trg_product_guard_insert'] as $t)$this->db->query('DROP TRIGGER IF EXISTS `'.$t.'`');
        foreach(['vw_pesanan_admin_summary','vw_produk_publik'] as $v)$this->db->query('DROP VIEW IF EXISTS `'.$v.'`');
        foreach(['sp_batch_audit_review','sp_anonimisasi_pengguna','sp_refresh_rekap_penjualan','sp_tutup_periode','sp_pesanan_member','sp_lepas_reservasi_pesanan','sp_reservasi_produk'] as $p)$this->db->query('DROP PROCEDURE IF EXISTS `'.$p.'`');
        foreach(['fn_harga_setelah_diskon','fn_total_item','fn_valid_email'] as $f)$this->db->query('DROP FUNCTION IF EXISTS `'.$f.'`');
    }
}
