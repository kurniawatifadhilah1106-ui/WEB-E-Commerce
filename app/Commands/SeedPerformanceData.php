<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class SeedPerformanceData extends BaseCommand
{
    protected $group = 'Toko Online';
    protected $name = 'toko:seed-performance';
    protected $description = 'Membuat 50.000 baris fixture untuk uji indeks dan kinerja (development/testing saja).';

    public function run(array $params)
    {
        if (!in_array(ENVIRONMENT, ['development','testing'], true)) {
            CLI::error('Fixture kinerja hanya boleh dibuat pada development/testing.');
            return;
        }
        $target = max(50000, min(200000, (int) ($params[0] ?? 50000)));
        $db = db_connect();
        $existing = (int) ($db->table('performance_fixture')->countAllResults());
        $inserted = 0;
        for ($start = 1; $start <= $target; $start += 500) {
            $batch = [];
            $end = min($target, $start + 499);
            for ($i = $start; $i <= $end; $i++) {
                $batch[] = ['kode'=>sprintf('PERF-%06d',$i),'payload'=>'Fixture data uji kinerja baris '.$i,'created_at'=>date('Y-m-d H:i:s', strtotime('-'.($i % 365).' days'))];
            }
            $placeholders=implode(',',array_fill(0,count($batch),'(?,?,?)'));$values=[];
            foreach($batch as $row){$values[]=$row['kode'];$values[]=$row['payload'];$values[]=$row['created_at'];}
            $db->query('INSERT IGNORE INTO performance_fixture (kode,payload,created_at) VALUES '.$placeholders,$values); // sql-safe: $placeholders hanya rangkaian tanda tanya, seluruh nilai dikirim sebagai parameter
            $inserted += count($batch);
        }
        $final = (int) $db->table('performance_fixture')->countAllResults();
        CLI::write("Baris awal: {$existing}; batch diproses: {$inserted}; total sekarang: {$final}.",'green');
        if ($final < 50000) CLI::error('Fixture belum mencapai 50.000 baris.');
    }
}
