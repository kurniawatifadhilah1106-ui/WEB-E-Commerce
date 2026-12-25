<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddAccessGovernance extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS tinjauan_hak_akses (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pengguna_id BIGINT UNSIGNED NOT NULL,
            reviewer_id BIGINT UNSIGNED NULL,
            hasil ENUM('sesuai','perlu_perubahan') NOT NULL,
            catatan TEXT NULL,
            ditinjau_pada DATETIME NOT NULL,
            tinjau_berikutnya DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_access_review_due(tinjau_berikutnya),
            FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE,
            FOREIGN KEY(reviewer_id) REFERENCES pengguna(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("INSERT IGNORE INTO izin(kode,nama) VALUES('akses.request','Mengajukan perubahan hak akses')");
        $admin=$this->db->table('peran')->select('id')->where('kode','admin')->get()->getRowArray();
        $permission=$this->db->table('izin')->select('id')->where('kode','akses.request')->get()->getRowArray();
        if($admin&&$permission)$this->db->query('INSERT IGNORE INTO peran_izin(peran_id,izin_id) VALUES(?,?)',[(int)$admin['id'],(int)$permission['id']]);
    }
    public function down(){ $this->db->query('DROP TABLE IF EXISTS tinjauan_hak_akses'); }
}
