<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddDailySalesSummary extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS rekap_penjualan_harian (
            tanggal DATE NOT NULL,
            kategori_key BIGINT UNSIGNED NOT NULL DEFAULT 0,
            kategori_id BIGINT UNSIGNED NULL,
            kategori_nama VARCHAR(120) NOT NULL DEFAULT 'Tanpa kategori',
            jumlah_pesanan INT UNSIGNED NOT NULL DEFAULT 0,
            jumlah_item INT UNSIGNED NOT NULL DEFAULT 0,
            omzet BIGINT UNSIGNED NOT NULL DEFAULT 0,
            diperbarui_pada DATETIME NOT NULL,
            PRIMARY KEY(tanggal,kategori_key),
            INDEX idx_daily_summary_date(tanggal),
            INDEX idx_daily_summary_category(kategori_id,tanggal)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    public function down(){ $this->db->query('DROP TABLE IF EXISTS rekap_penjualan_harian'); }
}
