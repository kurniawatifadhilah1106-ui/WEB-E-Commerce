<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

final class AddQualityAiAndPerformance extends Migration
{
    public function up()
    {
        $sql = [
            "CREATE TABLE IF NOT EXISTS data_pribadi_terenkripsi (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                field_key VARCHAR(60) NOT NULL,
                ciphertext MEDIUMTEXT NOT NULL,
                key_version VARCHAR(20) NOT NULL DEFAULT 'v1',
                updated_at DATETIME NOT NULL,
                UNIQUE KEY uq_private_field(pengguna_id,field_key),
                CONSTRAINT fk_private_data_user FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS ai_kuota_harian (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                tanggal DATE NOT NULL,
                jumlah INT UNSIGNED NOT NULL DEFAULT 0,
                batas INT UNSIGNED NOT NULL,
                diperbarui_pada DATETIME NOT NULL,
                UNIQUE KEY uq_ai_quota_user_day(pengguna_id,tanggal),
                CONSTRAINT fk_ai_quota_user FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS ai_ringkasan_dokumen (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                jenis_dokumen VARCHAR(60) NOT NULL,
                dokumen_id BIGINT UNSIGNED NOT NULL,
                hash_konten CHAR(64) NOT NULL,
                ringkasan MEDIUMTEXT NOT NULL,
                umpan_balik ENUM('tepat','kurang_tepat') NULL,
                dibuat_pada DATETIME NOT NULL,
                diperbarui_pada DATETIME NOT NULL,
                UNIQUE KEY uq_ai_summary_owner_doc(pengguna_id,jenis_dokumen,dokumen_id),
                CONSTRAINT fk_ai_summary_user FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS ai_label_usulan (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                jenis_entitas VARCHAR(60) NOT NULL,
                entitas_id BIGINT UNSIGNED NOT NULL,
                label_usulan VARCHAR(120) NOT NULL,
                label_final VARCHAR(120) NULL,
                status ENUM('menunggu','diterima','dikoreksi','ditolak') NOT NULL DEFAULT 'menunggu',
                pengoreksi_id BIGINT UNSIGNED NULL,
                alasan_koreksi VARCHAR(500) NULL,
                created_at DATETIME NOT NULL,
                corrected_at DATETIME NULL,
                INDEX idx_ai_label_entity(jenis_entitas,entitas_id,status),
                CONSTRAINT fk_ai_label_reviewer FOREIGN KEY(pengoreksi_id) REFERENCES pengguna(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS ai_embedding (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                jenis_dokumen VARCHAR(60) NOT NULL,
                dokumen_id BIGINT UNSIGNED NOT NULL,
                model VARCHAR(100) NOT NULL,
                hash_konten CHAR(64) NOT NULL,
                vektor JSON NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_ai_embedding_doc(pengguna_id,jenis_dokumen,dokumen_id,model),
                CONSTRAINT fk_ai_embedding_user FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS ai_function_call_log (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                pengguna_id BIGINT UNSIGNED NULL,
                nama_fungsi VARCHAR(80) NOT NULL,
                hash_parameter CHAR(64) NOT NULL,
                status ENUM('berhasil','ditolak','gagal') NOT NULL,
                created_at DATETIME NOT NULL,
                INDEX idx_ai_function_user_time(pengguna_id,created_at),
                CONSTRAINT fk_ai_function_user FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS ai_persetujuan_tindakan (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                tindakan VARCHAR(100) NOT NULL,
                hash_payload CHAR(64) NOT NULL,
                tingkat_risiko VARCHAR(20) NOT NULL,
                status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
                alasan TEXT NULL,
                diputuskan_oleh BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                diputuskan_pada DATETIME NULL,
                INDEX idx_ai_approval_status(status,created_at),
                CONSTRAINT fk_ai_approval_user FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE,
                CONSTRAINT fk_ai_approval_reviewer FOREIGN KEY(diputuskan_oleh) REFERENCES pengguna(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS performance_fixture (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                kode VARCHAR(40) NOT NULL UNIQUE,
                payload VARCHAR(255) NOT NULL,
                created_at DATETIME NOT NULL,
                INDEX idx_perf_created(created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS permintaan_ekspor_data (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                status ENUM('menunggu','diproses','selesai','gagal','kedaluwarsa') NOT NULL DEFAULT 'menunggu',
                berkas VARCHAR(255) NULL,
                kedaluwarsa_pada DATETIME NULL,
                created_at DATETIME NOT NULL,
                selesai_pada DATETIME NULL,
                INDEX idx_export_user_status(pengguna_id,status),
                CONSTRAINT fk_data_export_user FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS versi_berkas_pengguna (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                berkas_id BIGINT UNSIGNED NOT NULL,
                versi INT UNSIGNED NOT NULL,
                path_acak VARCHAR(255) NOT NULL,
                sha256 CHAR(64) NOT NULL,
                ukuran BIGINT UNSIGNED NOT NULL,
                dibuat_oleh BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_file_version(berkas_id,versi),
                CONSTRAINT fk_file_version_file FOREIGN KEY(berkas_id) REFERENCES berkas_pengguna(id) ON DELETE CASCADE,
                CONSTRAINT fk_file_version_user FOREIGN KEY(dibuat_oleh) REFERENCES pengguna(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS produk_sumber_eksternal (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                sumber VARCHAR(80) NOT NULL,
                external_id VARCHAR(190) NOT NULL,
                produk_id BIGINT UNSIGNED NOT NULL,
                payload_hash CHAR(64) NOT NULL,
                diimpor_pada DATETIME NOT NULL,
                UNIQUE KEY uq_external_product(sumber,external_id),
                CONSTRAINT fk_external_product FOREIGN KEY(produk_id) REFERENCES produk(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS email_outbox (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                dedupe_key VARCHAR(120) NOT NULL UNIQUE,
                recipient VARCHAR(190) NOT NULL,
                subject VARCHAR(190) NOT NULL,
                body_html MEDIUMTEXT NOT NULL,
                status ENUM('menunggu','diproses','terkirim','gagal') NOT NULL DEFAULT 'menunggu',
                attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                available_at DATETIME NOT NULL,
                sent_at DATETIME NULL,
                last_error TEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_email_outbox_ready(status,available_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
        foreach ($sql as $statement) $this->db->query($statement);
        $hasModelVersion = $this->db->query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ai_evaluasi' AND COLUMN_NAME='model_version'")->getRow()->n ?? 0;
        if (!(int) $hasModelVersion) $this->db->query("ALTER TABLE ai_evaluasi ADD COLUMN model_version VARCHAR(100) NOT NULL DEFAULT 'baseline' AFTER skor");
        $fullText = $this->db->query("SELECT COUNT(*) AS n FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='produk' AND INDEX_NAME='ft_produk_search'")->getRow()->n ?? 0;
        if (!(int) $fullText) $this->db->query('CREATE FULLTEXT INDEX ft_produk_search ON produk(nama_id,nama_en,deskripsi_id,deskripsi_en)');
    }

    public function down()
    {
        $hasIndex = $this->db->query("SELECT COUNT(*) AS n FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='produk' AND INDEX_NAME='ft_produk_search'")->getRow()->n ?? 0;
        if ((int) $hasIndex) $this->db->query('DROP INDEX ft_produk_search ON produk');
        $hasModelVersion = $this->db->query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ai_evaluasi' AND COLUMN_NAME='model_version'")->getRow()->n ?? 0;
        if ((int) $hasModelVersion) $this->db->query("ALTER TABLE ai_evaluasi DROP COLUMN model_version");
        foreach (['email_outbox','produk_sumber_eksternal','data_pribadi_terenkripsi','versi_berkas_pengguna','permintaan_ekspor_data','performance_fixture','ai_persetujuan_tindakan','ai_function_call_log','ai_embedding','ai_label_usulan','ai_ringkasan_dokumen','ai_kuota_harian'] as $table) $this->db->query('DROP TABLE IF EXISTS `' . $table . '`');
    }
}
