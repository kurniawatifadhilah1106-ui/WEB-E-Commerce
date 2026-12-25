<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Tahap 2: permintaan hapus data bersatus dan berbatas waktu, izin melihat data pribadi penuh. */
class AddPrivacyAndSecurityTahap2 extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS permintaan_hapus_data (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            pengguna_id BIGINT UNSIGNED NOT NULL,
            status ENUM('menunggu','diproses','selesai','ditolak') NOT NULL DEFAULT 'menunggu',
            diajukan_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            batas_waktu DATETIME NOT NULL,
            selesai_pada DATETIME NULL,
            catatan VARCHAR(255) NULL,
            KEY idx_hapus_status (status,batas_waktu),
            CONSTRAINT fk_hapus_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT chk_hapus_batas CHECK (batas_waktu > diajukan_pada)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("INSERT IGNORE INTO izin(kode,nama) VALUES('member.pii.view','Melihat data pribadi pengguna secara penuh')");
        $this->db->query("INSERT IGNORE INTO peran_izin(peran_id,izin_id) SELECT r.id,i.id FROM peran r JOIN izin i ON i.kode='member.pii.view' WHERE r.kode='admin_utama'");
    }

    public function down()
    {
        $this->db->query("DELETE pi FROM peran_izin pi JOIN izin i ON i.id=pi.izin_id WHERE i.kode='member.pii.view'");
        $this->db->query("DELETE FROM izin WHERE kode='member.pii.view'");
        $this->db->query('DROP TABLE IF EXISTS permintaan_hapus_data');
    }
}
