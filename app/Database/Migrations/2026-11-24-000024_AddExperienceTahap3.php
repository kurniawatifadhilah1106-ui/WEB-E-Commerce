<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Batch 3: jenis notifikasi dan jejak penghapusan komentar pesanan. */
class AddExperienceTahap3 extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE notifikasi ADD COLUMN jenis ENUM('keamanan','pesanan','promosi','sistem') NOT NULL DEFAULT 'sistem' AFTER pengguna_id");
        // komentar_pesanan sudah ada sejak migrasi 000004; tambahkan jejak penghapusan.
        $this->db->query('ALTER TABLE komentar_pesanan MODIFY isi VARCHAR(2000) NOT NULL, ADD COLUMN dihapus_pada DATETIME NULL, ADD COLUMN dihapus_oleh BIGINT UNSIGNED NULL, ADD COLUMN alasan_hapus VARCHAR(255) NULL, ADD CONSTRAINT fk_komentar_penghapus FOREIGN KEY (dihapus_oleh) REFERENCES pengguna(id) ON DELETE SET NULL ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE komentar_pesanan DROP FOREIGN KEY fk_komentar_penghapus');
        $this->db->query('ALTER TABLE komentar_pesanan DROP COLUMN alasan_hapus, DROP COLUMN dihapus_oleh, DROP COLUMN dihapus_pada');
        $this->db->query('ALTER TABLE notifikasi DROP COLUMN jenis');
    }
}
