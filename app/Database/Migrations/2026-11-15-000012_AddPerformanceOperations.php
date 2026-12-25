<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddPerformanceOperations extends Migration
{
    public function up()
    {
        $indexes=[
            ['pesanan','idx_orders_status_created','status,created_at'],['pesanan','idx_orders_user_created','pengguna_id,created_at'],
            ['produk','idx_products_active_created','aktif,deleted_at,created_at'],['produk','idx_products_category_active','kategori_id,aktif,deleted_at'],
            ['riwayat_login','idx_login_user_time','pengguna_id,terjadi_pada'],['audit_log','idx_audit_entity_time','entitas,entitas_id,terjadi_pada'],
            ['aktivitas_pengguna','idx_activity_time','created_at'],['reservasi_stok','idx_reservation_order_status','pesanan_id,status'],
            ['penggunaan_voucher','idx_voucher_user','voucher_id,pengguna_id'],['pesanan_item','idx_order_items_product','produk_id,pesanan_id'],
        ];
        foreach($indexes as [$table,$name,$columns]){$exists=$this->db->query('SELECT COUNT(*) AS n FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?',[$table,$name])->getRow()->n??0;if(!(int)$exists)$this->db->query("CREATE INDEX `{$name}` ON `{$table}` ({$columns})");}
        $this->db->query("CREATE TABLE IF NOT EXISTS backup_catalog (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nama_berkas VARCHAR(255) NOT NULL,
            lokasi VARCHAR(500) NOT NULL,
            sha256 CHAR(64) NOT NULL,
            ukuran BIGINT UNSIGNED NOT NULL,
            status ENUM('berhasil','gagal') NOT NULL,
            dibuat_pada DATETIME NOT NULL,
            INDEX idx_backup_created(dibuat_pada)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("CREATE TABLE IF NOT EXISTS query_slow_log (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            fingerprint CHAR(64) NOT NULL,
            durasi_ms DECIMAL(12,3) NOT NULL,
            path VARCHAR(255) NULL,
            terjadi_pada DATETIME NOT NULL,
            INDEX idx_slow_duration(durasi_ms,terjadi_pada)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $partitioned=$this->db->query("SELECT COUNT(*) AS n FROM information_schema.PARTITIONS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='rekap_penjualan_harian' AND PARTITION_NAME IS NOT NULL")->getRow()->n??0;
        if(!(int)$partitioned)$this->db->query("ALTER TABLE rekap_penjualan_harian PARTITION BY RANGE COLUMNS(tanggal) (PARTITION p_before_2026 VALUES LESS THAN ('2026-01-01'),PARTITION p2026 VALUES LESS THAN ('2027-01-01'),PARTITION p2027 VALUES LESS THAN ('2028-01-01'),PARTITION pmax VALUES LESS THAN (MAXVALUE))");
    }
    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS query_slow_log');$this->db->query('DROP TABLE IF EXISTS backup_catalog');
        // Partitioning is retained on rollback to avoid expensive table rebuilds and data movement.
    }
}
