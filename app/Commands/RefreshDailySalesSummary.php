<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class RefreshDailySalesSummary extends BaseCommand
{
    protected $group='Toko Online';
    protected $name='toko:perbarui-rekap-harian';
    protected $description='Membangun ulang ringkasan penjualan harian 90 hari terakhir.';
    public function run(array $params)
    {
        $db=db_connect();$db->query('CALL sp_refresh_rekap_penjualan()');CLI::write('Rekap harian 90 hari berhasil diperbarui melalui stored procedure.','green');
    }
}
