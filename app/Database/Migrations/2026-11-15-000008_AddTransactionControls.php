<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddTransactionControls extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS idempotensi_request (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pengguna_id BIGINT UNSIGNED NOT NULL,
            request_key CHAR(64) NOT NULL,
            operasi VARCHAR(80) NOT NULL,
            hasil JSON NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_idempotency_user_key(pengguna_id,request_key),
            FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("CREATE TABLE IF NOT EXISTS refund_ledger (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            retur_id BIGINT UNSIGNED NOT NULL,
            pesanan_id BIGINT UNSIGNED NOT NULL,
            nominal BIGINT UNSIGNED NOT NULL,
            alasan TEXT NOT NULL,
            disetujui_oleh BIGINT UNSIGNED NULL,
            status ENUM('disetujui','dibayar','dibatalkan') NOT NULL DEFAULT 'disetujui',
            bukti_transfer VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(retur_id) REFERENCES permintaan_retur(id) ON DELETE CASCADE,
            FOREIGN KEY(pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
            FOREIGN KEY(disetujui_oleh) REFERENCES pengguna(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("CREATE TABLE IF NOT EXISTS video_unboxing (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pesanan_id BIGINT UNSIGNED NOT NULL,
            pengguna_id BIGINT UNSIGNED NOT NULL,
            berkas VARCHAR(255) NOT NULL,
            mime VARCHAR(100) NOT NULL,
            ukuran BIGINT UNSIGNED NOT NULL,
            hapus_setelah DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_unboxing_retention(hapus_setelah),
            FOREIGN KEY(pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
            FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("CREATE TABLE IF NOT EXISTS pesanan_berulang (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pengguna_id BIGINT UNSIGNED NOT NULL,
            detail JSON NOT NULL,
            interval_hari SMALLINT UNSIGNED NOT NULL,
            berikutnya DATETIME NOT NULL,
            aktif TINYINT(1) NOT NULL DEFAULT 1,
            pesanan_terakhir_id BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            INDEX idx_recurring_due(aktif,berikutnya),
            FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE,
            FOREIGN KEY(pesanan_terakhir_id) REFERENCES pesanan(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    public function down(){foreach(['pesanan_berulang','video_unboxing','refund_ledger','idempotensi_request'] as $t)$this->db->query('DROP TABLE IF EXISTS `'.$t.'`');}
}
