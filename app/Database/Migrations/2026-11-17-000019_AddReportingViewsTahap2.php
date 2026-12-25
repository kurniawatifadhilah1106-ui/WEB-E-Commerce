<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Tahap 2: view dashboard dan izin laporan keuangan. */
class AddReportingViewsTahap2 extends Migration
{
    public function up()
    {
        $this->db->query('CREATE OR REPLACE VIEW vw_dashboard_pesanan AS SELECT status, COUNT(*) AS jumlah, COALESCE(SUM(total),0) AS nilai FROM pesanan GROUP BY status');
        $this->db->query('CREATE OR REPLACE VIEW vw_dashboard_stok_menipis AS SELECT id, nama_id, stok FROM produk WHERE deleted_at IS NULL AND aktif=1 AND stok<=5');
        $this->db->query("INSERT IGNORE INTO izin(kode,nama) VALUES('laporan.keuangan','Melihat nilai uang (omzet) pada laporan')");
        $this->db->query("INSERT IGNORE INTO peran_izin(peran_id,izin_id) SELECT r.id,i.id FROM peran r JOIN izin i ON i.kode='laporan.keuangan' WHERE r.kode='admin_utama'");
    }

    public function down()
    {
        $this->db->query("DELETE pi FROM peran_izin pi JOIN izin i ON i.id=pi.izin_id WHERE i.kode='laporan.keuangan'");
        $this->db->query("DELETE FROM izin WHERE kode='laporan.keuangan'");
        $this->db->query('DROP VIEW IF EXISTS vw_dashboard_stok_menipis');
        $this->db->query('DROP VIEW IF EXISTS vw_dashboard_pesanan');
    }
}
