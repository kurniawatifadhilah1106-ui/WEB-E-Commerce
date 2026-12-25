<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddMasterDataGovernance extends Migration
{
    public function up()
    {
        $hasDeleted=$this->db->query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kategori_produk' AND COLUMN_NAME='deleted_at'")->getRow()->n??0;
        if(!(int)$hasDeleted)$this->db->query('ALTER TABLE kategori_produk ADD deleted_at DATETIME NULL');
        $this->db->query("CREATE TABLE IF NOT EXISTS referensi_satuan (kode VARCHAR(20) PRIMARY KEY,nama VARCHAR(80) NOT NULL,aktif TINYINT(1) NOT NULL DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        foreach([['pcs','Pieces'],['ml','Mililiter'],['gr','Gram'],['kg','Kilogram'],['box','Kotak'],['botol','Botol']] as $unit)$this->db->query('INSERT IGNORE INTO referensi_satuan(kode,nama) VALUES(?,?)',[$unit[0],$unit[1]]);
        $hasUnit=$this->db->query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='produk' AND COLUMN_NAME='satuan_id'")->getRow()->n??0;
        if(!(int)$hasUnit)$this->db->query('ALTER TABLE produk ADD satuan_id VARCHAR(20) NULL, ADD CONSTRAINT fk_produk_satuan FOREIGN KEY(satuan_id) REFERENCES referensi_satuan(kode) ON DELETE SET NULL');
        $hasDiscountCheck=$this->db->query("SELECT COUNT(*) AS n FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='produk' AND CONSTRAINT_NAME='chk_produk_diskon'")->getRow()->n??0;
        if(!(int)$hasDiscountCheck)$this->db->query('ALTER TABLE produk ADD CONSTRAINT chk_produk_diskon CHECK (harga_diskon IS NULL OR harga_diskon <= harga)');
        $this->db->query("CREATE TABLE IF NOT EXISTS produk_versi (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            produk_id BIGINT UNSIGNED NOT NULL,
            data_lama JSON NOT NULL,
            alasan VARCHAR(255) NULL,
            diubah_oleh BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_product_versions(produk_id,created_at),
            FOREIGN KEY(produk_id) REFERENCES produk(id) ON DELETE CASCADE,
            FOREIGN KEY(diubah_oleh) REFERENCES pengguna(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("CREATE TABLE IF NOT EXISTS penggabungan_produk (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            produk_asal_id BIGINT UNSIGNED NOT NULL,
            produk_tujuan_id BIGINT UNSIGNED NOT NULL,
            digabung_oleh BIGINT UNSIGNED NULL,
            detail JSON NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CHECK(produk_asal_id <> produk_tujuan_id),
            FOREIGN KEY(produk_asal_id) REFERENCES produk(id),
            FOREIGN KEY(produk_tujuan_id) REFERENCES produk(id),
            FOREIGN KEY(digabung_oleh) REFERENCES pengguna(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("CREATE TABLE IF NOT EXISTS referensi_status_pesanan (kode VARCHAR(40) PRIMARY KEY,nama VARCHAR(100) NOT NULL,urutan SMALLINT NOT NULL,terminal TINYINT(1) NOT NULL DEFAULT 0)");
        foreach([['menunggu_pembayaran','Menunggu Pembayaran',1,0],['dibayar','Dibayar',2,0],['diproses','Diproses',3,0],['dikirim','Dikirim',4,0],['selesai','Selesai',5,1],['dibatalkan','Dibatalkan',6,1]] as $r)$this->db->query('INSERT IGNORE INTO referensi_status_pesanan(kode,nama,urutan,terminal) VALUES(?,?,?,?)',$r);
        $this->db->query("CREATE TABLE IF NOT EXISTS referensi_kurir (kode VARCHAR(40) PRIMARY KEY,nama VARCHAR(100) NOT NULL,aktif TINYINT(1) NOT NULL DEFAULT 1)");
        foreach([['jne','JNE',1],['jnt','J&T',1],['pos','Pos Indonesia',1],['sicepat','SiCepat',1],['lainnya','Kurir Lainnya',1]] as $r)$this->db->query('INSERT IGNORE INTO referensi_kurir(kode,nama,aktif) VALUES(?,?,?)',$r);
    }
    public function down()
    {
        $hasDiscountCheck=$this->db->query("SELECT COUNT(*) AS n FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='produk' AND CONSTRAINT_NAME='chk_produk_diskon'")->getRow()->n??0;
        if((int)$hasDiscountCheck)$this->db->query('ALTER TABLE produk DROP CHECK chk_produk_diskon');
        $hasUnit=$this->db->query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='produk' AND COLUMN_NAME='satuan_id'")->getRow()->n??0;
        if((int)$hasUnit)$this->db->query('ALTER TABLE produk DROP FOREIGN KEY fk_produk_satuan, DROP COLUMN satuan_id');
        $this->db->query('DROP TABLE IF EXISTS referensi_satuan');
        foreach(['referensi_kurir','referensi_status_pesanan','penggabungan_produk','produk_versi'] as $t)$this->db->query('DROP TABLE IF EXISTS `'.$t.'`');
        $hasDeleted=$this->db->query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kategori_produk' AND COLUMN_NAME='deleted_at'")->getRow()->n??0;
        if((int)$hasDeleted)$this->db->query('ALTER TABLE kategori_produk DROP COLUMN deleted_at');
    }
}
