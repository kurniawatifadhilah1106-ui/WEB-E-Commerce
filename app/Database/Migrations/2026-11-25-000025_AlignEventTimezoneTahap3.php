<?php
declare(strict_types=1);
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Batch 3: event terjadwal memakai zona waktu aplikasi agar NOW() sama dengan waktu yang ditulis PHP. */
class AlignEventTimezoneTahap3 extends Migration
{
    public function up()
    {
        $tz = date('P');
        $this->db->query("ALTER EVENT ev_refresh_daily_sales DO BEGIN SET time_zone='{$tz}'; CALL sp_refresh_rekap_penjualan(); END");
        $this->db->query("ALTER EVENT ev_lepas_reservasi_kedaluwarsa DO BEGIN SET time_zone='{$tz}'; CALL sp_lepas_reservasi_kedaluwarsa(@dibatalkan_event); END");
        $this->db->query("ALTER EVENT ev_hitung_denda_terlambat DO BEGIN SET time_zone='{$tz}'; CALL sp_hitung_denda_terlambat(0.5, 5, @denda_event); END");
    }

    public function down()
    {
        $this->db->query('ALTER EVENT ev_refresh_daily_sales DO CALL sp_refresh_rekap_penjualan()');
        $this->db->query('ALTER EVENT ev_lepas_reservasi_kedaluwarsa DO CALL sp_lepas_reservasi_kedaluwarsa(@dibatalkan_event)');
        $this->db->query('ALTER EVENT ev_hitung_denda_terlambat DO CALL sp_hitung_denda_terlambat(0.5, 5, @denda_event)');
    }
}
