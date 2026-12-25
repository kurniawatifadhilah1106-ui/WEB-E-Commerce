<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Tahap 2: log kesalahan aplikasi dan basis data yang terstruktur. */
class AddErrorLogTahap2 extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS log_kesalahan (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            kode CHAR(8) NOT NULL,
            kategori ENUM('aplikasi','basis_data') NOT NULL DEFAULT 'aplikasi',
            level ENUM('warning','error','critical') NOT NULL DEFAULT 'error',
            jenis VARCHAR(190) NOT NULL,
            pesan VARCHAR(1000) NOT NULL,
            berkas VARCHAR(255) NOT NULL,
            baris INT UNSIGNED NOT NULL,
            url VARCHAR(500) NULL,
            metode VARCHAR(10) NULL,
            pengguna_id BIGINT UNSIGNED NULL,
            jejak TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_log_kesalahan_kode (kode),
            KEY idx_log_kesalahan_waktu (created_at),
            CONSTRAINT fk_log_kesalahan_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS log_kesalahan');
    }
}
