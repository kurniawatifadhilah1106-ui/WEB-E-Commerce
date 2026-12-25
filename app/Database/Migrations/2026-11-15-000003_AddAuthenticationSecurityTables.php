<?php
declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAuthenticationSecurityTables extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS token_pemulihan_sandi (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pengguna_id BIGINT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            kedaluwarsa_pada DATETIME NOT NULL,
            digunakan_pada DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_reset_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS token_verifikasi_surel (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pengguna_id BIGINT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            kedaluwarsa_pada DATETIME NOT NULL,
            diverifikasi_pada DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_verify_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS kode_pemulihan_2fa (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pengguna_id BIGINT UNSIGNED NOT NULL,
            kode_hash CHAR(64) NOT NULL,
            digunakan_pada DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_recovery_user (pengguna_id),
            CONSTRAINT fk_recovery_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS riwayat_status_akun (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pengguna_id BIGINT UNSIGNED NOT NULL,
            diubah_oleh BIGINT UNSIGNED NULL,
            status_lama TINYINT(1) NOT NULL,
            status_baru TINYINT(1) NOT NULL,
            alasan TEXT NOT NULL,
            terjadi_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_status_user (pengguna_id, terjadi_pada),
            CONSTRAINT fk_status_akun_user FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE,
            CONSTRAINT fk_status_akun_actor FOREIGN KEY (diubah_oleh) REFERENCES pengguna(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down()
    {
        foreach ([
            'riwayat_status_akun',
            'kode_pemulihan_2fa',
            'token_verifikasi_surel',
            'token_pemulihan_sandi',
        ] as $table) {
            $this->db->query('DROP TABLE IF EXISTS `' . $table . '`');
        }
    }
}
