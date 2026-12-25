<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class AnalyzePerformance extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:analisis-kinerja';
    protected $description='Menyimpan EXPLAIN dan durasi query fixture kinerja.';
    public function run(array $params)
    {
        $db=db_connect();$query='SELECT id,kode,payload,created_at FROM performance_fixture WHERE kode >= ? AND kode <= ? ORDER BY kode LIMIT 100';
        $start=microtime(true);$rows=$db->query($query,['PERF-010000','PERF-020000'])->getResultArray();$duration=round((microtime(true)-$start)*1000,3);
        $explain=$db->query('EXPLAIN '.$query,['PERF-010000','PERF-020000'])->getResultArray(); // sql-safe: $query berasal dari daftar kueri internal di perintah CLI ini, bukan masukan pengguna
        $dir=WRITEPATH.'reports';if(!is_dir($dir))mkdir($dir,0700,true);
        $path=$dir.DIRECTORY_SEPARATOR.'performance-'.date('Ymd-His').'.json';
        file_put_contents($path,json_encode(['created_at'=>date(DATE_ATOM),'duration_ms'=>$duration,'rows'=>count($rows),'explain'=>$explain],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
        CLI::write("EXPLAIN disimpan: {$path}; durasi: {$duration} ms; baris: ".count($rows),'green');
    }
}
